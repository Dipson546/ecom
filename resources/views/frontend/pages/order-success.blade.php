@extends('frontend.layouts.master')

@section('title','Order Successful')

@section('main-content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-body text-center p-5">
                    <div class="mb-4">
                        <i class="fas fa-check-circle fa-5x text-success"></i>
                    </div>

                    <h2 class="text-success mb-3">Payment Successful!</h2>
                    <p class="lead mb-4">Thank you for your order. Your payment has been processed successfully.</p>

                    <div class="alert alert-info mb-4">
                        <h5>Order Details</h5>
                        <p class="mb-1"><strong>Order ID:</strong> {{ session('order_id') ?? 'N/A' }}</p>
                        <p class="mb-0"><strong>Payment Method:</strong> Khalti</p>
                    </div>

                    <p class="mb-4">You will receive an order confirmation email shortly.</p>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                        <a href="{{ route('home') }}" class="btn btn-primary me-md-2">
                            <i class="fas fa-home me-2"></i>Continue Shopping
                        </a>
                        <a href="{{ route('order.track') }}" class="btn btn-outline-primary">
                            <i class="fas fa-truck me-2"></i>Track Order
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .card {
        border: none;
        border-radius: 15px;
    }
    .fa-check-circle {
        animation: bounce 1s infinite alternate;
    }
    @keyframes bounce {
        from { transform: scale(1); }
        to { transform: scale(1.1); }
    }
</style>
@endpush
