<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Storefront cart tests.
 *
 * NOTE: Catalog models/migrations belong to worker 1 and may not exist yet
 * when this test runs. The test therefore self-provisions the minimal
 * catalog schema + spec-shaped stub models ONLY if they are missing, so it
 * passes standalone now and uses worker 1's real models once they land.
 */
class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureCatalogStubs();
    }

    // ---------- CartService ----------

    public function test_add_to_cart_and_subtotal_net_math(): void
    {
        $variant = $this->makeVariant(price: 100.00, stock: 10);

        $cart = new CartService();
        $cart->add($variant->id, 2);

        $this->assertSame(2, $cart->count());
        $this->assertSame(200.00, $cart->subtotalNet());

        $items = $cart->items();
        $this->assertCount(1, $items);
        $this->assertSame($variant->id, $items->first()['variant']->id);
        $this->assertSame(2, $items->first()['qty']);
        $this->assertSame(200.00, $items->first()['line_net']);
    }

    public function test_update_qty(): void
    {
        $variant = $this->makeVariant(price: 50.00, stock: 10);

        $cart = new CartService();
        $cart->add($variant->id, 1);
        $cart->update($variant->id, 4);

        $this->assertSame(4, $cart->count());
        $this->assertSame(200.00, $cart->subtotalNet());
    }

    public function test_update_qty_to_zero_removes_line(): void
    {
        $variant = $this->makeVariant(price: 50.00, stock: 10);

        $cart = new CartService();
        $cart->add($variant->id, 2);
        $cart->update($variant->id, 0);

        $this->assertSame(0, $cart->count());
        $this->assertTrue($cart->items()->isEmpty());
    }

    public function test_over_stock_rejected_by_service(): void
    {
        $variant = $this->makeVariant(price: 10.00, stock: 3);

        $cart = new CartService();

        $this->expectException(\InvalidArgumentException::class);
        $cart->add($variant->id, 4);
    }

    public function test_over_stock_on_update_rejected(): void
    {
        $variant = $this->makeVariant(price: 10.00, stock: 3);

        $cart = new CartService();
        $cart->add($variant->id, 2);

        $this->expectException(\InvalidArgumentException::class);
        $cart->update($variant->id, 5);
    }

    public function test_inactive_variant_rejected(): void
    {
        $variant = $this->makeVariant(price: 10.00, stock: 5, isActive: false);

        $cart = new CartService();

        $this->expectException(\InvalidArgumentException::class);
        $cart->add($variant->id, 1);
    }

    public function test_remove_and_clear(): void
    {
        $a = $this->makeVariant(price: 20.00, stock: 5);
        $b = $this->makeVariant(price: 30.00, stock: 5);

        $cart = new CartService();
        $cart->add($a->id, 1);
        $cart->add($b->id, 2);
        $this->assertSame(80.00, $cart->subtotalNet());

        $cart->remove($a->id);
        $this->assertSame(60.00, $cart->subtotalNet());

        $cart->clear();
        $this->assertSame(0, $cart->count());
        $this->assertSame(0.00, $cart->subtotalNet());
    }

    // ---------- HTTP cart flow ----------

    public function test_add_to_cart_via_http_and_cart_persists_in_session(): void
    {
        $variant = $this->makeVariant(price: 249.00, stock: 5);

        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'qty' => 2])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame([$variant->id => 2], session('cart'));

        // Cart persists across a second request and shows the line (net) + VAT.
        $response = $this->get(route('store.cart'));
        $response->assertOk();
        $response->assertSee($variant->product->name);
        $response->assertSee('498.00'); // 249 × 2 net
        $response->assertSee('74.70');  // VAT 15%
        $response->assertSee('572.70'); // gross
    }

    public function test_add_over_stock_via_http_is_rejected(): void
    {
        $variant = $this->makeVariant(price: 100.00, stock: 2);

        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'qty' => 5])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull(session('cart'));
    }

    public function test_update_and_remove_via_http(): void
    {
        $variant = $this->makeVariant(price: 100.00, stock: 10);

        $this->post(route('cart.add'), ['variant_id' => $variant->id, 'qty' => 1]);

        $this->post(route('cart.update'), ['variant_id' => $variant->id, 'qty' => 3])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame([$variant->id => 3], session('cart'));

        $this->post(route('cart.remove'), ['variant_id' => $variant->id])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame([], session('cart', []));
    }

    // ---------- Storefront pages ----------

    public function test_storefront_pages_render(): void
    {
        $variant = $this->makeVariant(price: 129.00, stock: 4);
        $product = $variant->product;

        $this->get(route('store.home'))->assertOk()->assertSee($product->name);
        $this->get(route('store.product', $product->slug))->assertOk()->assertSee($product->name);
        $this->get(route('store.category', $product->category->slug))->assertOk()->assertSee($product->name);
        $this->get(route('store.search', ['q' => mb_substr($product->name, 0, 4)]))->assertOk()->assertSee($product->name);
        $this->get(route('store.search', ['min_price' => 100, 'max_price' => 150]))->assertOk()->assertSee($product->name);
        $this->get(route('store.search', ['min_price' => 1000]))->assertOk()->assertDontSee($product->name);
    }

    public function test_product_page_404_for_unknown_slug(): void
    {
        $this->get(route('store.product', 'no-such-product'))->assertNotFound();
    }

    // ---------- Wishlist ----------

    public function test_wishlist_requires_auth(): void
    {
        $product = $this->makeVariant()->product;

        $this->get(route('store.wishlist'))->assertRedirect();
        $this->post(route('wishlist.toggle'), ['product_id' => $product->id])->assertRedirect();
        $this->assertSame(0, Wishlist::count());
    }

    public function test_wishlist_toggle_add_and_remove(): void
    {
        $user = User::factory()->create();
        $product = $this->makeVariant()->product;

        $this->actingAs($user)
            ->post(route('wishlist.toggle'), ['product_id' => $product->id])
            ->assertRedirect();
        $this->assertDatabaseHas('wishlists', ['user_id' => $user->id, 'product_id' => $product->id]);

        $this->actingAs($user)
            ->get(route('store.wishlist'))
            ->assertOk()
            ->assertSee($product->name);

        $this->actingAs($user)
            ->post(route('wishlist.toggle'), ['product_id' => $product->id])
            ->assertRedirect();
        $this->assertDatabaseMissing('wishlists', ['user_id' => $user->id, 'product_id' => $product->id]);
    }

    // ---------- Helpers ----------

    protected function makeVariant(float $price = 100.00, int $stock = 10, bool $isActive = true): ProductVariant
    {
        $category = \App\Models\Category::create([
            'name' => 'إلكترونيات',
            'slug' => 'electronics-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'سماعات بلوتوث',
            'slug' => 'bluetooth-headphones-'.uniqid(),
            'description' => 'سماعات لاسلكية عالية الجودة.',
            'price' => $price,
            'sku' => 'SKU-'.uniqid(),
            'stock' => $stock,
            'is_active' => true,
            'is_featured' => true,
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $product->sku.'-V1',
            'name' => 'أسود',
            'price' => $price,
            'stock' => $stock,
            'is_active' => $isActive,
        ]);
    }

    /**
     * Create the catalog tables + stub models only when worker 1's
     * files have not landed yet. Real models/migrations win when present.
     */
    protected function ensureCatalogStubs(): void
    {
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->foreignId('parent_id')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function ($table) {
                $table->id();
                $table->foreignId('vendor_id')->nullable();
                $table->foreignId('category_id');
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->decimal('price', 12, 2);
                $table->decimal('compare_price', 12, 2)->nullable();
                $table->string('sku')->unique();
                $table->integer('stock')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_featured')->default(false);
                $table->string('meta_title')->nullable();
                $table->string('meta_description')->nullable();
                $table->string('image')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function ($table) {
                $table->id();
                $table->foreignId('product_id');
                $table->string('sku')->unique();
                $table->string('name');
                $table->decimal('price', 12, 2);
                $table->integer('stock')->default(0);
                $table->json('attributes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! class_exists(\App\Models\Category::class)) {
            eval(<<<'PHP'
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Category extends Model {
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];
    public function products() { return $this->hasMany(Product::class); }
    public function children() { return $this->hasMany(Category::class, 'parent_id'); }
}
PHP);
        }

        if (! class_exists(\App\Models\Product::class)) {
            eval(<<<'PHP'
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model {
    protected $guarded = [];
    protected $casts = ['price' => 'float', 'compare_price' => 'float', 'is_active' => 'boolean', 'is_featured' => 'boolean'];
    public function variants() { return $this->hasMany(ProductVariant::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function vendor() { return $this->belongsTo(Vendor::class); }
    public function effectivePrice(): float {
        $min = $this->variants()->where('is_active', true)->min('price');
        return (float) ($min ?? $this->price);
    }
    public function availableStock(): int {
        if ($this->variants()->exists()) {
            return (int) $this->variants()->where('is_active', true)->sum('stock');
        }
        return (int) $this->stock;
    }
}
PHP);
        }

        if (! class_exists(\App\Models\ProductVariant::class)) {
            eval(<<<'PHP'
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProductVariant extends Model {
    protected $guarded = [];
    protected $casts = ['price' => 'float', 'is_active' => 'boolean', 'attributes' => 'array'];
    public function product() { return $this->belongsTo(Product::class); }
}
PHP);
        }
    }
}
