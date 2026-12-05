<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['category', 'variants'])
            ->latest()
            ->paginate(20);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::orderBy('sort_order')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $product = Product::create($data);
        $this->syncVariants($product, $request->input('variants', []));

        return redirect()->route('admin.products.index')
            ->with('success', 'تم إضافة المنتج بنجاح.');
    }

    public function edit(Product $product)
    {
        $product->load('variants');
        $categories = Category::orderBy('sort_order')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product->id);

        $product->update($data);
        $this->syncVariants($product, $request->input('variants', []));

        return redirect()->route('admin.products.index')
            ->with('success', 'تم تحديث المنتج بنجاح.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'تم حذف المنتج بنجاح.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'vendor_id' => ['nullable', 'integer'],
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:products,slug' . ($ignoreId ? ',' . $ignoreId : '')],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'compare_price' => ['nullable', 'numeric', 'min:0'],
            'sku' => ['required', 'string', 'max:255', 'unique:products,sku' . ($ignoreId ? ',' . $ignoreId : '')],
            'stock' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:255'],
        ], [], [
            'category_id' => 'التصنيف',
            'name' => 'الاسم',
            'slug' => 'الرابط',
            'price' => 'السعر',
            'sku' => 'رمز المنتج',
            'stock' => 'المخزون',
        ]);
    }

    /**
     * Sync variants from the edit form. Rows carry an optional `id` for
     * existing variants; rows without an id are created; variants absent
     * from the payload are deleted.
     */
    private function syncVariants(Product $product, array $rows): void
    {
        $kept = [];
        foreach ($rows as $row) {
            if (empty($row['name']) || empty($row['sku'])) {
                continue;
            }
            $variant = null;
            if (! empty($row['id'])) {
                $variant = $product->variants()->find($row['id']);
            }
            $data = [
                'name' => $row['name'],
                'sku' => $row['sku'],
                'price' => max(0, (float) ($row['price'] ?? $product->price)),
                'stock' => max(0, (int) ($row['stock'] ?? 0)),
                'is_active' => ! empty($row['is_active']),
            ];
            if ($variant) {
                $variant->update($data);
            } else {
                $variant = $product->variants()->create($data);
            }
            $kept[] = $variant->id;
        }
        $product->variants()->whereNotIn('id', $kept)->delete();
    }
}
