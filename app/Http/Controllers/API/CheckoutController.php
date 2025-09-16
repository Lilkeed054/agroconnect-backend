<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckoutController extends Controller
{
    public function vendorDetails(Request $request)
    {
        $cartItems = CartItem::with('product')->where('user_id', Auth::id())->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $vendorIds = $cartItems->pluck('product.vendor_id')->unique();
        $vendors = User::whereIn('id', $vendorIds)->get();

        $details = $vendors->map(function ($vendor) {
            return [
                'name' => $vendor->store_name ?? $vendor->name,
                'payout_method' => $vendor->payout_method,
                'payout_account' => $vendor->payout_account,
                'payout_name' => $vendor->payout_name,
                'bank_name' => $vendor->bank_name,
                'bank_branch' => $vendor->bank_branch,
            ];
        });

        return response()->json($details);
    }
}