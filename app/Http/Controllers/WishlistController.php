<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class WishlistController extends Controller
{
    public function index()
    {
        $this->requireAuth();

        $items = Wishlist::where('user_id', auth()->id())
            ->with('product')
            ->latest()
            ->get();

        return view('store.wishlist', compact('items'));
    }

    public function toggle(Request $request)
    {
        $this->requireAuth();

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $existing = Wishlist::where('user_id', auth()->id())
            ->where('product_id', $data['product_id'])
            ->first();

        if ($existing) {
            $existing->delete();
            $added = false;
        } else {
            Wishlist::create([
                'user_id' => auth()->id(),
                'product_id' => $data['product_id'],
            ]);
            $added = true;
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'added' => $added]);
        }

        return back()->with('success', $added ? 'تمت الإضافة إلى المفضلة.' : 'تمت الإزالة من المفضلة.');
    }

    /**
     * Auth is required, but the login route belongs to worker 5 (routes/auth.php).
     * Until it exists, guests are sent home with a message instead of crashing
     * on a missing `login` route name.
     */
    protected function requireAuth(): void
    {
        if (auth()->check()) {
            return;
        }

        abort(response()->redirectTo(
            Route::has('login') ? route('login') : url('/')
        ));
    }
}
