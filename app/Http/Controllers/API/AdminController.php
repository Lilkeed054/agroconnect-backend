<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function vendors()
    {
        $vendors = User::where('role', 'vendor')->get();
        return response()->json($vendors);
    }

    public function verifyVendor($id)
    {
        $vendor = User::where('role', 'vendor')->findOrFail($id);
        $vendor->verified = true;
        $vendor->verified_at = now();
        $vendor->save();

        return response()->json(['message' => 'Vendor verified']);
    }

    public function orders()
    {
        $orders = Order::with('items.product')->orderBy('created_at', 'desc')->get();
        return response()->json($orders);
    }
}