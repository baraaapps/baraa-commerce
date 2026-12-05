<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $revenue = 0.0;
        $ordersCount = 0;
        $recentOrders = collect();
        $topProducts = collect();
        $lowStock = collect();

        if (class_exists(\App\Models\Order::class) && Schema::hasTable('orders')) {
            $ordersCount = \App\Models\Order::count();
            $revenue = (float) \App\Models\Order::query()
                ->whereNotIn('status', ['cancelled', 'returned'])
                ->sum('total');
            $recentOrders = \App\Models\Order::query()
                ->latest()->limit(10)->get();
        }

        if (class_exists(\App\Models\OrderItem::class) && Schema::hasTable('order_items')) {
            $topProducts = \App\Models\OrderItem::query()
                ->selectRaw('name, SUM(qty) as total_qty, SUM(line_total) as total_sales')
                ->groupBy('name')
                ->orderByDesc('total_qty')
                ->limit(5)
                ->get();
        }

        if (class_exists(\App\Models\Product::class) && Schema::hasTable('products')) {
            // Use availableStock() (sum of active variant stock, else base
            // stock) — products.stock is 0 for variant products even when
            // their variants hold stock.
            $lowStock = \App\Models\Product::query()->with('variants')->get()
                ->filter(fn ($p) => $p->availableStock() <= 5)
                ->sortBy(fn ($p) => $p->availableStock())
                ->take(10)->values();
        }

        return view('admin.dashboard.index', [
            'revenue' => $revenue,
            'ordersCount' => $ordersCount,
            'customersCount' => User::where('role', 'customer')->count(),
            'vendorsCount' => class_exists(Vendor::class) && Schema::hasTable('vendors')
                ? Vendor::count()
                : 0,
            'recentOrders' => $recentOrders,
            'topProducts' => $topProducts,
            'lowStock' => $lowStock,
        ]);
    }

    public function customers(): View
    {
        $customers = User::where('role', 'customer')
            ->latest()
            ->paginate(20);

        return view('admin.customers.index', compact('customers'));
    }

    public function vendors(): View
    {
        $vendors = collect();

        if (class_exists(Vendor::class) && Schema::hasTable('vendors')) {
            $vendors = Vendor::with('user')->latest()->paginate(20);
        }

        return view('admin.vendors.index', compact('vendors'));
    }

    public function approveVendor(Vendor $vendor): RedirectResponse
    {
        $vendor->update(['is_approved' => true, 'is_active' => true]);

        return back()->with('success', 'تم اعتماد البائع «'.$vendor->name.'».');
    }

    public function rejectVendor(Vendor $vendor): RedirectResponse
    {
        $vendor->update(['is_approved' => false, 'is_active' => false]);

        return back()->with('success', 'تم رفض البائع «'.$vendor->name.'».');
    }

    public function settings(): View
    {
        $settings = [
            'store.name' => Setting::get('store.name', config('commerce.store.name')),
            'store.vat_number' => Setting::get('store.vat_number', config('commerce.store.vat_number')),
            'store.city' => Setting::get('store.city', config('commerce.store.city')),
            'store.currency' => Setting::get('store.currency', config('commerce.store.currency')),
            'store.free_shipping_threshold' => Setting::get(
                'store.free_shipping_threshold',
                (string) config('commerce.free_shipping_threshold')
            ),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'store_vat_number' => ['required', 'string', 'max:50'],
            'store_city' => ['required', 'string', 'max:100'],
            'store_currency' => ['required', 'string', 'max:10'],
            'free_shipping_threshold' => ['required', 'numeric', 'min:0'],
        ]);

        Setting::set('store.name', $validated['store_name']);
        Setting::set('store.vat_number', $validated['store_vat_number']);
        Setting::set('store.city', $validated['store_city']);
        Setting::set('store.currency', $validated['store_currency']);
        Setting::set('store.free_shipping_threshold', $validated['free_shipping_threshold']);

        return back()->with('success', 'تم حفظ الإعدادات بنجاح.');
    }
}
