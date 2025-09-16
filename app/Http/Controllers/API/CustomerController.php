<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    public function stats()
    {
        $orders = Order::where('user_id', Auth::id())->get();
        $totalSpent = $orders->sum('total');
        $totalOrders = $orders->count();

        return response()->json([
            'total_orders' => $totalOrders,
            'total_spent' => $totalSpent,
        ]);
    }

    public function orders()
    {
        $orders = Order::where('user_id', Auth::id())
            ->with('items.product')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }
}