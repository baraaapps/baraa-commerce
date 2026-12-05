<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class VendorDashboardController extends Controller
{
    /** The logged-in user's vendor record, or null. */
    protected function vendor(Request $request): ?Vendor
    {
        return Vendor::where('user_id', $request->user()->id)->first();
    }

    /** Require a vendor record; otherwise send the user to registration. */
    protected function requireVendor(Request $request): Vendor|RedirectResponse
    {
        $vendor = $this->vendor($request);

        if ($vendor === null) {
            return redirect()->route('vendor.register.show')
                ->with('info', 'سجّل كبائع أولاً للوصول إلى لوحة التحكم.');
        }

        return $vendor;
    }

    /** Dashboard KPIs: revenue, orders, commission owed, payouts. */
    public function dashboard(Request $request): View|RedirectResponse
    {
        $vendor = $this->requireVendor($request);

        if ($vendor instanceof RedirectResponse) {
            return $vendor;
        }

        $items = $this->vendorItems($vendor);

        $revenue = (float) $items->sum('line_total');
        $ordersCount = $items->pluck('order_id')->unique()->count();
        $commissionEarned = (float) $items->sum('commission_amount');
        $payoutsTotal = (float) $vendor->payouts()->sum('amount');
        $commissionOwed = round(max(0, $commissionEarned - $payoutsTotal), 2);

        return view('vendor.dashboard', [
            'vendor' => $vendor,
            'revenue' => $revenue,
            'ordersCount' => $ordersCount,
            'commissionEarned' => $commissionEarned,
            'commissionOwed' => $commissionOwed,
            'payoutsTotal' => $payoutsTotal,
        ]);
    }

    /** Vendor's products. */
    public function products(Request $request): View|RedirectResponse
    {
        $vendor = $this->requireVendor($request);

        if ($vendor instanceof RedirectResponse) {
            return $vendor;
        }

        $products = class_exists(Product::class)
            ? $vendor->products()->latest()->paginate(15)
            : new Collection;

        return view('vendor.products', [
            'vendor' => $vendor,
            'products' => $products,
        ]);
    }

    /** Orders containing this vendor's items. */
    public function orders(Request $request): View|RedirectResponse
    {
        $vendor = $this->requireVendor($request);

        if ($vendor instanceof RedirectResponse) {
            return $vendor;
        }

        $orders = new Collection;

        if (class_exists(OrderItem::class) && class_exists(\App\Models\Order::class)) {
            $orderIds = OrderItem::where('vendor_id', $vendor->id)
                ->distinct()->pluck('order_id');

            $orders = \App\Models\Order::whereIn('id', $orderIds)
                ->latest()->paginate(15);
        }

        return view('vendor.orders', [
            'vendor' => $vendor,
            'orders' => $orders,
        ]);
    }

    /** Vendor's payouts. */
    public function payouts(Request $request): View|RedirectResponse
    {
        $vendor = $this->requireVendor($request);

        if ($vendor instanceof RedirectResponse) {
            return $vendor;
        }

        return view('vendor.payouts', [
            'vendor' => $vendor,
            'payouts' => $vendor->payouts()->latest()->paginate(15),
        ]);
    }

    /**
     * This vendor's order items. Returns an empty collection until worker 3's
     * OrderItem model exists, so the dashboard stays usable meanwhile.
     */
    protected function vendorItems(Vendor $vendor): Collection
    {
        if (! class_exists(OrderItem::class)) {
            return new Collection;
        }

        return OrderItem::where('vendor_id', $vendor->id)->get();
    }
}
