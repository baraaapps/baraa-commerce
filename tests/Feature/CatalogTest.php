<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private ?string $stubLayoutPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        // layouts.admin is owned by worker 5 and does not exist yet. Create a
        // minimal stub so admin pages render in this test only, and remove it
        // afterwards so no foreign file is left behind.
        $path = resource_path('views/layouts/admin.blade.php');
        if (! file_exists($path)) {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            file_put_contents($path, "<html><body>@yield('content')</body></html>");
            $this->stubLayoutPath = $path;
        }
    }

    protected function tearDown(): void
    {
        if ($this->stubLayoutPath !== null && file_exists($this->stubLayoutPath)) {
            unlink($this->stubLayoutPath);
        }

        parent::tearDown();
    }

    private function makeCategory(array $overrides = []): Category
    {
        return Category::create(array_merge([
            'name' => 'إلكترونيات',
            'slug' => 'electronics',
        ], $overrides));
    }

    private function makeProduct(array $overrides = []): Product
    {
        $category = $overrides['category_id'] ?? $this->makeCategory()->id;
        unset($overrides['category_id']);

        return Product::create(array_merge([
            'category_id' => $category,
            'name' => 'سماعات بلوتوث',
            'slug' => 'bluetooth-headphones',
            'price' => 249,
            'sku' => 'ELC-001',
            'stock' => 10,
        ], $overrides));
    }

    public function test_effective_price_is_min_variant_price(): void
    {
        $product = $this->makeProduct(['price' => 300]);
        $product->variants()->createMany([
            ['sku' => 'V-1', 'name' => 'أسود', 'price' => 249, 'stock' => 5],
            ['sku' => 'V-2', 'name' => 'أبيض', 'price' => 269, 'stock' => 3],
        ]);

        $this->assertSame(249.0, $product->fresh()->effectivePrice());
    }

    public function test_effective_price_is_base_price_without_variants(): void
    {
        $product = $this->makeProduct(['price' => 249]);

        $this->assertSame(249.0, $product->effectivePrice());
    }

    public function test_available_stock_sums_variant_stock(): void
    {
        $product = $this->makeProduct(['stock' => 99]);
        $product->variants()->createMany([
            ['sku' => 'V-1', 'name' => 'أسود', 'price' => 249, 'stock' => 25],
            ['sku' => 'V-2', 'name' => 'أبيض', 'price' => 249, 'stock' => 18],
        ]);

        $this->assertSame(43, $product->fresh()->availableStock());
    }

    public function test_available_stock_is_base_stock_without_variants(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        $this->assertSame(10, $product->availableStock());
    }

    public function test_product_slug_must_be_unique(): void
    {
        $this->makeProduct(['slug' => 'same-slug']);

        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->makeProduct(['slug' => 'same-slug', 'sku' => 'ELC-002']);
    }

    public function test_category_slug_must_be_unique(): void
    {
        $this->makeCategory(['slug' => 'same-slug']);

        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->makeCategory(['slug' => 'same-slug', 'name' => 'أزياء']);
    }

    public function test_category_hierarchy(): void
    {
        $parent = $this->makeCategory();
        $child = $this->makeCategory(['name' => 'هواتف ذكية', 'slug' => 'smartphones', 'parent_id' => $parent->id]);

        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($parent->fresh()->children->contains($child));
        $this->assertNull($parent->parent_id);
    }

    public function test_stock_never_negative_on_direct_model_use(): void
    {
        $product = $this->makeProduct(['stock' => -5]);
        $this->assertSame(0, $product->stock);
        $this->assertSame(0, $product->fresh()->stock);

        $product->stock = -100;
        $product->save();
        $this->assertSame(0, $product->fresh()->stock);

        $variant = $product->variants()->create([
            'sku' => 'V-1', 'name' => 'أسود', 'price' => 249, 'stock' => -7,
        ]);
        $this->assertSame(0, $variant->stock);
        $this->assertSame(0, $variant->fresh()->stock);
        $this->assertSame(0, $product->fresh()->availableStock());
    }

    public function test_admin_products_index_returns_200(): void
    {
        $this->makeProduct();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('سماعات بلوتوث');
    }

    public function test_admin_can_create_product(): void
    {
        $category = $this->makeCategory();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'ساعة ذكية',
                'slug' => 'smart-watch',
                'price' => 399,
                'sku' => 'ELC-002',
                'stock' => 5,
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', ['slug' => 'smart-watch', 'price' => 399]);
    }

    public function test_admin_categories_index_returns_200(): void
    {
        $this->makeCategory();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('إلكترونيات');
    }

    public function test_admin_can_create_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.categories.store'), [
                'name' => 'أزياء',
                'slug' => 'fashion',
                'sort_order' => 2,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['slug' => 'fashion']);
    }

    public function test_catalog_seeder_creates_expected_data(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertSame(4, Category::whereNull('parent_id')->count());
        $this->assertSame(16, Product::count());
        $this->assertSame(6, Product::has('variants')->count());
        $this->assertSame(55, Product::where('slug', 'bluetooth-headphones')->first()->availableStock());
        $this->assertSame(249.0, Product::where('slug', 'bluetooth-headphones')->first()->effectivePrice());
        // Vendors do not exist yet (worker 4): vendor_id stays null for now.
        $this->assertSame(0, Product::whereNotNull('vendor_id')->count());
    }
}
