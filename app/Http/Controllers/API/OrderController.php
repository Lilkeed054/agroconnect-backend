<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Check if the current user is a vendor who owns products in this order.
     */
    private function vendorOwnsOrder($order): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        return $order->items->contains(function ($item) use ($user) {
            return $item->product->vendor_id === $user->id;
        });
    }

    public function index(Request $request)
    {
        $query = Order::with(['items.product', 'user']);

        if ($request->has('role') && $request->role === 'vendor') {
            $query->whereHas('items.product', function ($q) {
                $q->where('vendor_id', Auth::id());
            });
        } else {
            $query->where('user_id', Auth::id());
        }

        $orders = $query->orderBy('created_at', 'desc')->get();
        return response()->json($orders);
    }

    public function store(Request $request)
    {
        $request->validate([
            'address' => 'required|string',
            'country' => 'required|string',
            'city' => 'required|string',
            'payment_gateway' => 'required|string',
        ]);

        $cartItems = CartItem::with('product')
            ->where('user_id', Auth::id())
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $total = $cartItems->sum(function ($item) {
            return $item->product->price * $item->quantity;
        });

        DB::beginTransaction();

        try {
            $order = Order::create([
                'user_id' => Auth::id(),
                'total' => $total,
                'address' => $request->address,
                'country' => $request->country,
                'city' => $request->city,
                'payment_gateway' => $request->payment_gateway,
                'status' => 'pending',
                'payment_status' => 'pending',
            ]);

            foreach ($cartItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->product->price,
                ]);
            }

            CartItem::where('user_id', Auth::id())->delete();

            DB::commit();

            return response()->json($order->load(['items.product', 'user']), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function show($id)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // ✅ Eager load items
        $order = Order::with(['items.product', 'user'])->findOrFail($id);

        if ($order->user_id !== $user->id && !$this->vendorOwnsOrder($order)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($order);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,processing,shipped,delivered,cancelled',
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // ✅ Eager load items
        $order = Order::with('items.product')->findOrFail($id);

        if ($user->role !== 'admin') {
            if (!$this->vendorOwnsOrder($order) && $order->user_id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $order->status = $request->status;
        $order->save();

        return response()->json($order);
    }

    public function markPaid($id)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // ✅ Eager load items
        $order = Order::with('items.product')->findOrFail($id);

        if ($user->role !== 'admin') {
            if (!$this->vendorOwnsOrder($order)) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $order->payment_status = 'paid';
        $order->save();

        return response()->json(['message' => 'Order marked as paid', 'order' => $order]);
    }
}