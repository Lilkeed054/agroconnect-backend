<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function initiate(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'gateway'  => 'required|string',
        ]);

        $order = Order::with(['items.product', 'user'])->findOrFail($request->order_id);

        switch ($request->gateway) {
            case 'cash_on_delivery':
                return $this->cashOnDelivery($order);
            case 'ecocash':
            case 'bank_transfer':
                return $this->manualPayment($order, $request->gateway);
            case 'paypal':
                return $this->paypalPayment($order);
            case 'paynow':
                return $this->paynowPayment($order);
            default:
                return response()->json(['message' => 'Gateway not supported'], 400);
        }
    }

    private function cashOnDelivery($order)
    {
        $order->payment_gateway = 'cash_on_delivery';
        $order->payment_status = 'pending';
        $order->save();
        return response()->json([
            'message' => 'Order placed. Pay on delivery.',
            'order_id' => $order->id,
            'redirect_url' => null,
        ]);
    }

    private function manualPayment($order, $gateway)
    {
        $order->payment_gateway = $gateway;
        $order->payment_status = 'pending';
        $order->save();
        $vendorDetails = $this->getVendorPaymentDetails($order);
        return response()->json([
            'message' => 'Order placed. Please transfer the amount to the vendor.',
            'order_id' => $order->id,
            'redirect_url' => null,
            'vendor_details' => $vendorDetails,
        ]);
    }

    private function paynowPayment($order)
    {
        if (!class_exists(\Paynow\Payments\Paynow::class)) {
            Log::error('Paynow SDK not installed.');
            return response()->json(['message' => 'Payment gateway not available'], 500);
        }

        $integrationId = env('PAYNOW_INTEGRATION_ID');
        $integrationKey = env('PAYNOW_INTEGRATION_KEY');
        if (!$integrationId || !$integrationKey) {
            Log::error('Paynow credentials missing');
            return response()->json(['message' => 'Payment gateway not configured'], 500);
        }

        $paynow = new \Paynow\Payments\Paynow(
            $integrationId,
            $integrationKey,
            env('PAYNOW_RETURN_URL', url('/')),
            env('PAYNOW_RESULT_URL', url('/api/v1/payments/paynow-callback'))
        );

        $payment = $paynow->createPayment($order->id, $order->user->email ?? 'customer@example.com');
        foreach ($order->items as $item) {
            $payment->add($item->product->name, $item->price, $item->quantity);
        }

        try {
            $response = $paynow->send($payment);
            if ($response->success()) {
                $order->payment_gateway = 'paynow';
                $order->payment_status = 'pending';
                $order->save();
                return response()->json([
                    'message' => 'Redirect to Paynow',
                    'redirect_url' => $response->redirectUrl(),
                    'poll_url' => $response->pollUrl(),
                    'order_id' => $order->id,
                ]);
            }
            return response()->json(['message' => 'Paynow initiation failed'], 400);
        } catch (\Exception $e) {
            Log::error('Paynow error: ' . $e->getMessage());
            return response()->json(['message' => 'Payment gateway error: ' . $e->getMessage()], 500);
        }
    }

    private function paypalPayment($order)
    {
        if (!class_exists(\PayPalCheckoutSdk\Core\SandboxEnvironment::class)) {
            Log::error('PayPal SDK not installed.');
            return response()->json(['message' => 'Payment gateway not available'], 500);
        }

        $clientId = env('PAYPAL_CLIENT_ID');
        $clientSecret = env('PAYPAL_CLIENT_SECRET');
        if (!$clientId || !$clientSecret) {
            Log::error('PayPal credentials missing');
            return response()->json(['message' => 'Payment gateway not configured'], 500);
        }

        $environment = new \PayPalCheckoutSdk\Core\SandboxEnvironment($clientId, $clientSecret);
        $client = new \PayPalCheckoutSdk\Core\PayPalHttpClient($environment);

        $request = new \PayPalCheckoutSdk\Orders\OrdersCreateRequest();
        $request->prefer('return=representation');
        $request->body = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => (string) $order->id,
                'amount' => [
                    'currency_code' => 'USD',
                    'value' => number_format($order->total, 2, '.', '')
                ],
                'description' => "Order #{$order->id} from AgroConnect"
            ]],
            'application_context' => [
                'cancel_url' => env('PAYPAL_CANCEL_URL', url('/')),
                'return_url' => env('PAYPAL_RETURN_URL', url('/')),
            ]
        ];

        try {
            $response = $client->execute($request);
            $approvalLink = collect($response->result->links)->firstWhere('rel', 'approve')->href;
            if (!$approvalLink) {
                return response()->json(['message' => 'PayPal approval link not found'], 500);
            }
            $order->payment_gateway = 'paypal';
            $order->payment_status = 'pending';
            $order->save();
            return response()->json([
                'message' => 'Redirect to PayPal',
                'redirect_url' => $approvalLink,
                'order_id' => $order->id,
            ]);
        } catch (\Exception $e) {
            Log::error('PayPal error: ' . $e->getMessage());
            return response()->json(['message' => 'PayPal gateway error: ' . $e->getMessage()], 500);
        }
    }

    public function capturePayPal(Request $request)
    {
        $orderId = $request->query('orderId');
        $paypalOrderId = $request->query('token');
        if (!$paypalOrderId || !$orderId) {
            return redirect()->away(env('PAYPAL_CANCEL_URL', url('/')));
        }

        if (!class_exists(\PayPalCheckoutSdk\Core\SandboxEnvironment::class)) {
            Log::error('PayPal SDK not installed');
            return redirect()->away(env('PAYPAL_CANCEL_URL', url('/')));
        }

        $clientId = env('PAYPAL_CLIENT_ID');
        $clientSecret = env('PAYPAL_CLIENT_SECRET');
        if (!$clientId || !$clientSecret) {
            return redirect()->away(env('PAYPAL_CANCEL_URL', url('/')));
        }

        $environment = new \PayPalCheckoutSdk\Core\SandboxEnvironment($clientId, $clientSecret);
        $client = new \PayPalCheckoutSdk\Core\PayPalHttpClient($environment);

        $captureRequest = new \PayPalCheckoutSdk\Orders\OrdersCaptureRequest($paypalOrderId);
        $captureRequest->prefer('return=representation');

        try {
            $response = $client->execute($captureRequest);
            if ($response->result->status === 'COMPLETED') {
                $order = Order::find($orderId);
                if ($order) {
                    $order->payment_status = 'paid';
                    $order->save();
                    $successUrl = env('PAYPAL_SUCCESS_URL', url('/order-confirmation')) . '?order=' . $order->id;
                    return redirect()->away($successUrl);
                }
            }
            return redirect()->away(env('PAYPAL_CANCEL_URL', url('/')));
        } catch (\Exception $e) {
            Log::error('PayPal capture error: ' . $e->getMessage());
            return redirect()->away(env('PAYPAL_CANCEL_URL', url('/')));
        }
    }

    // -------------------- PAYNOW CALLBACK (webhook) --------------------
    public function paynowCallback(Request $request)
    {
        Log::info('Paynow callback received', $request->all());

        // Get raw payload and parse
        $payload = $request->getContent();
        $data = json_decode($payload, true);
        if (!$data) {
            $data = $request->all();
        }

        $reference = $data['reference'] ?? $data['order_id'] ?? null;
        $status = $data['status'] ?? $data['payment_status'] ?? '';

        if (!$reference) {
            Log::error('Paynow callback: missing reference', ['data' => $data]);
            return response()->json(['status' => 'error', 'message' => 'Missing reference'], 400);
        }

        if (strtolower($status) === 'paid' || strtolower($status) === 'completed') {
            $order = Order::find($reference);
            if ($order) {
                $order->payment_status = 'paid';
                $order->save();
                Log::info("Order {$reference} paid via Paynow.");
            } else {
                Log::error("Order {$reference} not found in Paynow callback.");
            }
        } else {
            Log::info("Paynow callback: status is {$status} for order {$reference}, no update.");
        }

        return response()->json(['status' => 'ok']);
    }

    // -------------------- HELPER: Get vendor details for manual payments --------------------
    private function getVendorPaymentDetails($order)
    {
        $vendorIds = $order->items->pluck('product.vendor_id')->unique();
        $vendors = User::whereIn('id', $vendorIds)->get();

        return $vendors->map(function ($vendor) {
            return [
                'name' => $vendor->store_name ?? $vendor->name,
                'payout_method' => $vendor->payout_method,
                'payout_account' => $vendor->payout_account,
                'payout_name' => $vendor->payout_name,
                'bank_name' => $vendor->bank_name,
                'bank_branch' => $vendor->bank_branch,
            ];
        });
    }
}