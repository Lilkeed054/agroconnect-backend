<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Order;

class StatsController extends Controller
{
    public function index()
    {
        $totalVendors = User::where('role', 'vendor')->count();
        $totalCustomers = User::where('role', 'customer')->count();
        $totalOrders = Order::count();
        $deliveredOrders = Order::where('status', 'delivered')->count();
        $deliveryRate = $totalOrders > 0 ? round(($deliveredOrders / $totalOrders) * 100) : 0;

        return response()->json([
            'vendors' => $totalVendors,
            'customers' => $totalCustomers,
            'orders' => $totalOrders,
            'delivery_rate' => $deliveryRate,
        ]);
    }
}