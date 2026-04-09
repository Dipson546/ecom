<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\Cart;
use App\Models\Product;
use App\Models\OrderProduct;
use App\Models\Shipping;
use App\User;
use Helper;
use Illuminate\Support\Str;
use App\Notifications\StatusNotification;
use Illuminate\Support\Facades\Notification;

class KhaltiPaymentController extends Controller
{
    /**
     * Initiate Khalti Payment
     */
    public function initiatePayment(Request $request)
    {
        // Validate request
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'required|string',
            'address1' => 'required|string',
            'country' => 'string',
            'address2' => 'nullable|string',
            'post_code' => 'nullable|string',
            'shipping' => 'required|exists:shippings,id',
            'amount' => 'required|numeric|min:1',
        ]);

        try {
            // Calculate totals
            $subTotal = Helper::totalCartPrice();
            $shipping = Shipping::find($request->shipping);
            $shippingPrice = $shipping ? $shipping->price : 0;

            $totalAmount = $subTotal + $shippingPrice;

            if(session('coupon')) {
                $totalAmount -= session('coupon')['value'];
            }

            // Generate unique purchase order ID
            $purchaseOrderId = 'ORD-' . strtoupper(Str::random(10)) . '-' . time();

            // Prepare payment data
            $paymentData = [
                'return_url' => route('khalti.verify'),
                'website_url' => url('/'),
                'amount' => (int)($totalAmount * 100), // Convert to paisa
                'purchase_order_id' => $purchaseOrderId,
                'purchase_order_name' => "Order #{$purchaseOrderId}",
                'customer_info' => [
                    'name' => "{$request->first_name} {$request->last_name}",
                    'email' => $request->email,
                    'phone' => $request->phone,
                ]
            ];

            Log::info('Initiating Khalti Payment', $paymentData);

            // Determine API endpoint based on environment
            $baseUrl = env('KHALTI_MODE', 'test') === 'test'
                ? 'https://a.khalti.com/api/v2/epayment/initiate/'
                : 'https://khalti.com/api/v2/epayment/initiate/';

            // Make request to Khalti API
            $response = Http::withHeaders([
                'Authorization' => 'Key ' . env('KHALTI_SECRET_KEY'),
                'Content-Type' => 'application/json',
            ])->timeout(30)->post($baseUrl, $paymentData);

            $responseData = $response->json();

            Log::info('Khalti API Response', ['response' => $responseData]);

            if ($response->successful() && isset($responseData['payment_url'])) {
                // Save order as pending in database
                $order = $this->savePendingOrder($request, $purchaseOrderId, $totalAmount, $responseData['pidx']);

                // Store order ID in session for verification
                session(['pending_order_id' => $order->id, 'khalti_pidx' => $responseData['pidx']]);

                return response()->json([
                    'success' => true,
                    'payment_url' => $responseData['payment_url'],
                    'message' => 'Payment initiated successfully'
                ]);
            } else {
                Log::error('Khalti Payment Initiation Failed', [
                    'status' => $response->status(),
                    'response' => $responseData
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Payment initiation failed: ' . ($responseData['detail'] ?? 'Unknown error')
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('Khalti Payment Exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment processing error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save pending order to database - FIXED VERSION
     */
    private function savePendingOrder($request, $orderNumber, $totalAmount, $pidx)
    {
        try {
            // Log the values for debugging
            Log::info('Creating order with:', [
                'order_number' => $orderNumber,
                'total_amount' => $totalAmount,
                'pidx' => $pidx,
                'user_id' => auth()->check() ? auth()->id() : null,
                'sub_total' => Helper::totalCartPrice(),
                'shipping_id' => $request->shipping,
                'coupon' => session('coupon')['value'] ?? 0,
                'quantity' => Helper::cartCount()
            ]);

            $order = new Order();
            $order->order_number = $orderNumber;
            $order->user_id = auth()->check() ? auth()->id() : null;
            $order->sub_total = Helper::totalCartPrice() ?: 0;
            $order->shipping_id = $request->shipping;
            $order->coupon = session('coupon')['value'] ?? 0;
            $order->total_amount = $totalAmount ?: 0; // Ensure it's not null
            $order->quantity = Helper::cartCount() ?: 0;

            // Customer details
            $order->first_name = $request->first_name;
            $order->last_name = $request->last_name;
            $order->email = $request->email;
            $order->phone = $request->phone;
            $order->country = $request->country ?? 'NP';
            $order->address1 = $request->address1;
            $order->address2 = $request->address2 ?? '';
            $order->post_code = $request->post_code ?? '';

            // Payment details (pending)
            $order->payment_method = 'khalti';
            $order->payment_status = 'pending';
            $order->payment_id = $pidx;
            $order->status = 'pending';

            // Validate required fields
            if (empty($order->total_amount)) {
                throw new \Exception('Total amount cannot be null');
            }

            $order->save();
            Log::info('Order created successfully with ID: ' . $order->id);

            // Save order products - CORRECTED: Using OrderProduct model
            $carts = Helper::getAllProductFromCart();
            Log::info('Processing cart items:', ['count' => count($carts)]);

            foreach($carts as $cart) {
                $product = Product::find($cart->product_id);

                // Use OrderProduct model, not Order!
                $orderProduct = new OrderProduct();
                $orderProduct->order_id = $order->id;
                $orderProduct->product_id = $cart->product_id;
                $orderProduct->quantity = $cart->quantity;
                $orderProduct->price = $cart->price;
                $orderProduct->save();

                Log::info('Order product saved:', [
                    'order_id' => $order->id,
                    'product_id' => $cart->product_id,
                    'quantity' => $cart->quantity
                ]);

                // Reduce product stock if needed
                if($product && $product->stock >= $cart->quantity) {
                    $product->stock -= $cart->quantity;
                    $product->save();
                }
            }

            return $order;

        } catch (\Exception $e) {
            Log::error('Error in savePendingOrder:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Verify Khalti Payment (Callback from Khalti)
     */
    public function verifyPayment(Request $request)
    {
        try {
            $pidx = $request->input('pidx');
            $transactionId = $request->input('transaction_id');

            if (!$pidx) {
                Log::error('Khalti Verification Failed: No pidx provided');
                return redirect()->route('checkout')->with('error', 'Invalid payment verification');
            }

            Log::info('Verifying Khalti Payment', ['pidx' => $pidx]);

            // Lookup payment from Khalti
            $baseUrl = env('KHALTI_MODE', 'test') === 'test'
                ? 'https://a.khalti.com/api/v2/epayment/lookup/'
                : 'https://khalti.com/api/v2/epayment/lookup/';

            $response = Http::withHeaders([
                'Authorization' => 'Key ' . env('KHALTI_SECRET_KEY'),
            ])->post($baseUrl, ['pidx' => $pidx]);

            $data = $response->json();

            Log::info('Khalti Lookup Response', ['response' => $data]);

            if ($response->successful() && isset($data['status']) && $data['status'] == 'Completed') {
                // Find and update order
                $order = Order::where('payment_id', $pidx)->first();

                if ($order) {
                    // Update order status
                    $order->payment_status = 'paid';
                    $order->status = 'processing';
                    $order->transaction_id = $transactionId;
                    $order->save();

                    // Clear cart
                    if(auth()->check()) {
                        Cart::where('user_id', auth()->id())->delete();
                    }

                    // Clear coupon session
                    session()->forget('coupon');

                    // Send notification
                    $admin = User::where('role', 'admin')->first();
                    if($admin) {
                        $details = [
                            'title' => 'New Khalti Payment Received',
                            'actionURL' => route('order.show', $order->id),
                            'fas' => 'fa-file-alt',
                            'order_id' => $order->id
                        ];
                        Notification::send($admin, new StatusNotification($details));
                    }

                    // Redirect to success page
                    return redirect()->route('order.success')->with([
                        'success' => 'Payment successful! Your order #' . $order->order_number . ' has been confirmed.',
                        'order_id' => $order->id,
                        'transaction_id' => $transactionId
                    ]);
                } else {
                    Log::error('Order not found for pidx', ['pidx' => $pidx]);
                    return redirect()->route('checkout')->with('error', 'Order not found');
                }
            } else {
                Log::error('Khalti Payment Verification Failed', ['response' => $data]);
                return redirect()->route('checkout')->with('error',
                    'Payment verification failed: ' . ($data['detail'] ?? 'Payment not completed')
                );
            }

        } catch (\Exception $e) {
            Log::error('Khalti Verification Exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('checkout')->with('error',
                'Payment verification error: ' . $e->getMessage()
            );
        }
    }

    /**
     * Display success page
     */
    public function success()
    {
        return view('frontend.pages.order-success');
    }
}
