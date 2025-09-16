<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('vendor');

        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->has('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->has('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }

        if ($request->has('price_range')) {
            if ($request->price_range === 'low') {
                $query->where('price', '<', 10);
            } elseif ($request->price_range === 'mid') {
                $query->whereBetween('price', [10, 30]);
            } elseif ($request->price_range === 'high') {
                $query->where('price', '>', 30);
            }
        }

        $products = $query->paginate(12);
        return response()->json($products);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|url',
            'category' => 'required|string',
        ]);

        $product = Product::create([
            'vendor_id' => Auth::id(),
            'name' => $request->name,
            'price' => $request->price,
            'description' => $request->description,
            'image' => $request->image,
            'category' => $request->category,
        ]);

        return response()->json($product, 201);
    }

    public function show($id)
    {
        $product = Product::with('vendor')->findOrFail($id);
        return response()->json($product);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $user = Auth::user();

        // Only the vendor who owns the product or an admin can update
        if (!$user || ($product->vendor_id !== $user->id && $user->role !== 'admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $product->update($request->all());
        return response()->json($product);
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $user = Auth::user();

        // Only the vendor who owns the product or an admin can delete
        if (!$user || ($product->vendor_id !== $user->id && $user->role !== 'admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $product->delete();
        return response()->json(['message' => 'Product deleted']);
    }
}