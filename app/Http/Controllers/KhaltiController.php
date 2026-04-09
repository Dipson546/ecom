<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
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

class KhaltiController extends Controller
{
    public function verifyPayment(Request $request)
    {
        $token = $request->input('token');
        $amount = $request->input('amount');

        $args = http_build_query(array(
            'token' => $token,
            'amount'  => $amount
        ));

        $url = "https://khalti.com/api/v2/payment/verify/";

        # Make the call using API.
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS,$args);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

        $headers = [
            'Authorization: Key ' . env('KHALTI_SECRET_KEY')
        ];

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        // Response
        $response = curl_exec($ch);
        $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $response = json_decode($response);

        if($status_code == 200 && $response->state->name == 'Completed'){
            // Store order in database
            $order = $this->storeOrder($request, 'khalti', $response->idx);

            return response()->json([
                'status' => true,
                'message' => 'Payment successful!',
                'order_id' => $order->id
            ]);
        }

        return response()->json([
            'status' => false,
            'message' => 'Payment verification failed!'
        ], 400);
    }

    private function storeOrder($request, $payment_method, $payment_id = null)
    {
        // This is a simplified version - adapt it to your existing order creation logic
        $order_data = $request->all();
        $order_data['order_number'] = 'ORD-'.strtoupper(Str::random(10));
        $order_data['user_id'] = auth()->user() ? auth()->user()->id : null;
        $order_data['shipping_id'] = $request->shipping;
        $order_data['sub_total'] = Helper::totalCartPrice();
        $order_data['quantity'] = Helper::cartCount();
        $order_data['payment_method'] = $payment_method;
        $order_data['payment_status'] = 'paid';
        $order_data['payment_id'] = $payment_id;

        if(session('coupon')){
            $order_data['coupon'] = session('coupon')['value'];
        }

        $shipping = Shipping::where('id', $order_data['shipping_id'])->pluck('price');
        $order_data['total_amount'] = Helper::totalCartPrice() + $shipping[0];

        if(session('coupon')){
            $order_data['total_amount'] = $order_data['total_amount'] - session('coupon')['value'];
        }

        $order_data['status'] = "new";

        $order = Order::create($order_data);

        // Store order products
        foreach(Helper::getAllProductFromCart() as $cart){
            $product = Product::find($cart->product_id);

            $order_product = new Order;
            $order_product->order_id = $order->id;
            $order_product->product_id = $cart->product_id;
            $order_product->quantity = $cart->quantity;
            $order_product->price = $cart->price;
            $order_product->save();

            // Reduce product quantity
            $product->stock -= $cart->quantity;
            $product->save();
        }

        // Clear cart
        Cart::where('user_id', auth()->user() ? auth()->user()->id : null)->delete();

        // Send notification
        if($order){
            $details = [
                'title' => 'New order created',
                'actionURL' => route('order.show', $order->id),
                'fas' => 'fa-file-alt'
            ];

            $admin = User::where('role', 'admin')->first();
            Notification::send($admin, new StatusNotification($details));
        }

        return $order;
    }

    public function success()
    {
        return view('frontend.pages.order-success');
    }
}
