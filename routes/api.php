<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\CartController;
use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\API\PaymentController;
use App\Http\Controllers\API\VendorController;
use App\Http\Controllers\API\CustomerController;
use App\Http\Controllers\API\AdminController;
use App\Http\Controllers\API\StatsController;
use App\Http\Controllers\API\ChatController;
use App\Http\Controllers\API\CheckoutController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ============================================================
// PUBLIC ROUTES (no authentication required)
// ============================================================
Route::post('/v1/auth/register', [AuthController::class, 'register']);
Route::post('/v1/auth/login', [AuthController::class, 'login']);
Route::get('/v1/products', [ProductController::class, 'index']);
Route::get('/v1/products/{id}', [ProductController::class, 'show']);
Route::get('/v1/stats', [StatsController::class, 'index']);

// Paynow webhook (public)
Route::post('/v1/payments/paynow-callback', [PaymentController::class, 'paynowCallback']);

// PayPal capture (public)
Route::get('/v1/payments/paypal-capture', [PaymentController::class, 'capturePayPal']);

// ============================================================
// PROTECTED ROUTES (require authentication)
// ============================================================
Route::middleware('auth:sanctum')->prefix('v1')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Products
    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);

    // Cart
    Route::get('/cart', [CartController::class, 'index']);
    Route::post('/cart', [CartController::class, 'store']);
    Route::put('/cart/{id}', [CartController::class, 'update']);
    Route::delete('/cart/{id}', [CartController::class, 'destroy']);
    Route::post('/cart/sync', [CartController::class, 'sync']);

    // Orders
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);
    Route::patch('/orders/{id}/mark-paid', [OrderController::class, 'markPaid']);

    // Payments (initiate)
    Route::post('/payments/initiate', [PaymentController::class, 'initiate']);

    // Vendor
    Route::get('/vendor/stats', [VendorController::class, 'stats']);
    Route::get('/vendor/orders', [VendorController::class, 'orders']);
    Route::get('/vendor/profile', [VendorController::class, 'profile']);
    Route::put('/vendor/profile', [VendorController::class, 'updateProfile']);

    // Customer
    Route::get('/customer/stats', [CustomerController::class, 'stats']);
    Route::get('/customer/orders', [CustomerController::class, 'orders']);

    // Admin (role:admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/vendors', [AdminController::class, 'vendors']);
        Route::post('/admin/vendors/{id}/verify', [AdminController::class, 'verifyVendor']);
        Route::get('/admin/orders', [AdminController::class, 'orders']);
    });

    // Chat
    Route::get('/messages/{userId}', [ChatController::class, 'index']);
    Route::post('/messages', [ChatController::class, 'store']);

    // ✅ Checkout – vendor details for manual payments
    Route::get('/checkout/vendor-details', [CheckoutController::class, 'vendorDetails']);
});