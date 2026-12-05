<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    public function home()
    {
        $featured = Product::where('is_active', true)
            ->where('is_featured', true)
            ->with(['category', 'variants'])
            ->latest()
            ->take(8)
            ->get();

        $latest = Product::where('is_active', true)
            ->with(['category', 'variants'])
            ->latest()
            ->take(8)
            ->get();

        $categories = Category::where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->take(8)
            ->get();

        return view('store.home', compact('featured', 'latest', 'categories'));
    }

    public function product(string $slug)
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['variants' => fn ($q) => $q->where('is_active', true), 'category'])
            ->firstOrFail();

        $related = Product::where('is_active', true)
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->with(['category', 'variants'])
            ->take(4)
            ->get();

        return view('store.product', compact('product', 'related'));
    }

    public function category(string $slug)
    {
        $category = Category::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $products = Product::where('is_active', true)
            ->where('category_id', $category->id)
            ->with(['category', 'variants'])
            ->latest()
            ->paginate(12);

        return view('store.category', compact('category', 'products'));
    }

    public function search(Request $request)
    {
        $query = Product::where('is_active', true)->with(['category', 'variants']);

        if ($request->filled('q')) {
            $term = $request->input('q');
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', '%'.$term.'%')
                    ->orWhere('description', 'like', '%'.$term.'%')
                    ->orWhere('sku', 'like', '%'.$term.'%');
            });
        }

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->input('category')));
        }

        // Price filters are on the VAT-exclusive price stored in the DB.
        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->input('max_price'));
        }

        $products = $query->latest()->paginate(12)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return view('store.search', compact('products', 'categories'));
    }
}
