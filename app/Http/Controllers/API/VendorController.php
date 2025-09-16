<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VendorController extends Controller
{
    public function stats()
    {
        $vendorId = Auth::id();

        $totalProducts = Product::where('vendor_id', $vendorId)->count();

        $salesToday = Order::whereHas('items.product', function ($q) use ($vendorId) {
            $q->where('vendor_id', $vendorId);
        })->whereDate('created_at', today())->sum('total');

        return response()->json([
            'sales_today' => $salesToday,
            'total_products' => $totalProducts,
        ]);
    }

    public function orders()
    {
        $orders = Order::whereHas('items.product', function ($q) {
            $q->where('vendor_id', Auth::id());
        })->with('items.product')->orderBy('created_at', 'desc')->get();

        return response()->json($orders);
    }

    public function profile()
    {
        return response()->json(Auth::user());
    }

    public function updateProfile(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user->fill($request->only([
            'payout_method',
            'payout_account',
            'payout_name',
            'bank_name',
            'bank_branch',
            'paynow_email',
            'paypal_email',
        ]));

        $user->save();

        return response()->json($user);
    }
}