<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorController extends Controller
{
    /** Show the vendor registration form. */
    public function showRegisterForm(): View
    {
        return view('vendor.register');
    }

    /**
     * Create a vendor request for the logged-in user.
     * is_approved stays false until an admin approves it.
     */
    public function register(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:vendors,slug'],
            'description' => ['nullable', 'string'],
        ]);

        $existing = Vendor::where('user_id', $request->user()->id)->first();

        if ($existing !== null) {
            return redirect()->route('vendor.dashboard')
                ->with('info', 'لديك طلب بائع مسجل بالفعل.');
        }

        Vendor::create([
            'user_id' => $request->user()->id,
            'name' => $request->input('name'),
            'slug' => $request->input('slug'),
            'description' => $request->input('description'),
            'commission_rate' => 0.10,
            'is_active' => true,
            'is_approved' => false,
        ]);

        return redirect()->route('vendor.dashboard')
            ->with('success', 'تم استلام طلب التسجيل كبائع، وسيتم مراجعته من الإدارة.');
    }
}
