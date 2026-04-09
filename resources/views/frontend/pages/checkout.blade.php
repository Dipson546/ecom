@extends('frontend.layouts.master')

@section('title','Checkout page')

@section('main-content')

<!-- Breadcrumbs -->
<div class="breadcrumbs">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="bread-inner">
                    <ul class="bread-list">
                        <li><a href="{{route('home')}}">Home<i class="ti-arrow-right"></i></a></li>
                        <li class="active"><a href="javascript:void(0)">Checkout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Breadcrumbs -->

<!-- Start Checkout -->
<section class="shop checkout section">
    <div class="container">
        <!-- Order Form -->
        <form class="form" method="POST" action="{{route('khalti.initiate')}}" id="order-form">
            @csrf
            <div class="row">

                <!-- Left Column with Form Fields -->
                <div class="col-lg-8 col-12">
                    <div class="checkout-form">
                        <h2>Make Your Checkout Here</h2>
                        <p>Please register in order to checkout more quickly</p>

                        <!-- Form -->
                        <div class="row">
                            <div class="col-lg-6 col-md-6 col-12">
                                <div class="form-group">
                                    <label>First Name<span>*</span></label>
                                    <input type="text" name="first_name" id="first_name" value="{{old('first_name')}}" required>
                                    @error('first_name')
                                    <span class='text-danger'>{{$message}}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-12">
                                <div class="form-group">
                                    <label>Last Name<span>*</span></label>
                                    <input type="text" name="last_name" id="last_name" value="{{old('last_name')}}" required>
                                    @error('last_name')
                                    <span class='text-danger'>{{$message}}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-12">
                                <div class="form-group">
                                    <label>Email Address<span>*</span></label>
                                    <input type="email" name="email" id="email" value="{{old('email')}}" required>
                                    @error('email')
                                    <span class='text-danger'>{{$message}}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-12">
                                <div class="form-group">
                                    <label>Phone Number<span>*</span></label>
                                    <input type="number" name="phone" id="phone" required value="{{old('phone')}}">
                                    @error('phone')
                                    <span class='text-danger'>{{$message}}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-lg-6 col-md-6 col-12">
                                <div class="form-group">
                                    <label>Country<span>*</span></label>
                                    <select name="country" id="country">
                                        <option value="NP" selected>Nepal</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-lg-6 col-md-6 col-12">
                                <div class="form-group">
                                    <label>Address Line 1<span>*</span></label>
                                    <input type="text" name="address1" id="address1" value="{{old('address1')}}" required>
                                    @error('address1')
                                    <span class='text-danger'>{{$message}}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-lg-6 col-md-6 col-12">
                                <div class="form-group">
                                    <label>Address Line 2</label>
                                    <input type="text" name="address2" id="address2" value="{{old('address2')}}">
                                </div>
                            </div>

                            <div class="col-lg-6 col-md-6 col-12">
                                <div class="form-group">
                                    <label>Postal Code</label>
                                    <input type="text" name="post_code" id="post_code" value="{{old('post_code')}}">
                                </div>
                            </div>
                        </div>
                        <!--/ End Form -->
                    </div>
                </div>

                <!-- Right Column with Order Summary -->
                <div class="col-lg-4 col-12">
                    <div class="order-details">
                        <!-- Order Widget -->
                        <div class="single-widget">
                            <h2>CART TOTALS</h2>
                            <div class="content">
                                <ul>
                                    <li class="order_subtotal" data-price="{{Helper::totalCartPrice()}}">
                                        Cart Subtotal
                                        <span>NRS {{number_format(Helper::totalCartPrice(),2)}}</span>
                                    </li>

                                   <!-- In your checkout.blade.php -->
<li class="shipping">
    Shipping Cost
    @php
        $shippingOptions = Helper::shipping();
        $hasShipping = count($shippingOptions) > 0 && Helper::cartCount() > 0;
    @endphp

    @if($hasShipping)
        <select name="shipping" class="nice-select" id="shipping_select" required>
            <option value="" disabled selected>-- Select shipping method --</option>
            @foreach($shippingOptions as $shipping)
                <option value="{{$shipping->id}}" data-price="{{$shipping->price}}"
                    {{ old('shipping') == $shipping->id ? 'selected' : '' }}>
                    {{$shipping->type}}: NRS {{number_format($shipping->price, 2)}}
                </option>
            @endforeach
        </select>
        @error('shipping')
            <span class="text-danger">{{ $message }}</span>
        @enderror
    @else
        <!-- Fallback if no shipping options -->
        <input type="hidden" name="shipping" value="1">
        <span>No shipping options available</span>
    @endif
</li>

                                    @if(session('coupon'))
                                    <li class="coupon_price" data-price="{{session('coupon')['value']}}">
                                        You Save
                                        <span>NRS {{number_format(session('coupon')['value'],2)}}</span>
                                    </li>
                                    @endif

                                    @php
                                        $total_amount = Helper::totalCartPrice();
                                        if(session('coupon')){
                                            $total_amount = $total_amount - session('coupon')['value'];
                                        }
                                    @endphp

                                    <li class="last" id="order_total_price">
                                        Total
                                        <span id="total_amount">NRS {{number_format($total_amount,2)}}</span>
                                        <input type="hidden" name="amount" id="amount_input" value="{{$total_amount}}">
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Payment Section -->
                        <div class="single-widget">
                            <h2>Payments</h2>
                            <div class="content">
                                <div class="checkbox">
                                    <input name="payment_method" type="radio" value="cod" id="cod_radio">
                                    <label for="cod_radio"> Cash On Delivery</label><br>

                                    <input name="payment_method" type="radio" value="khalti" id="khalti_radio" checked>
                                    <label for="khalti_radio"> Khalti</label><br>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="single-widget get-button">
                            <div class="content">
                                <div class="button">
                                    <button type="submit" id="place-order" class="btn">Proceed to Payment</button>
                                </div>
                                <div id="loading" style="display:none; text-align:center; margin-top:10px;">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p>Processing payment...</p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

@push('styles')
<style>
li.shipping{
    display: inline-flex;
    width: 100%;
    font-size: 14px;
}
#loading {
    padding: 15px;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function(){
    console.log('Checkout page loaded');

    // Update amount when shipping changes
    $('#shipping_select').change(function(){
        updateTotalAmount();
    });

    function updateTotalAmount() {
        let subtotal = parseFloat($('.order_subtotal').data('price')) || 0;
        let coupon = parseFloat($('.coupon_price').data('price')) || 0;
        let shipping = parseFloat($('#shipping_select option:selected').data('price')) || 0;

        let total = subtotal + shipping - coupon;

        $('#total_amount').text('NRS ' + total.toFixed(2));
        $('#amount_input').val(total);
        return total;
    }

    // Initialize total amount
    updateTotalAmount();

    // Handle form submission
    $('#order-form').submit(function(e){
        // Only intercept for Khalti payments
        if($('#khalti_radio').is(':checked')) {
            e.preventDefault(); // Prevent normal form submission

            // Validate form
            if(!validateForm()) {
                return false;
            }

            // Show loading
            $('#loading').show();
            $('#place-order').prop('disabled', true);

            // Submit form via AJAX
            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    $('#loading').hide();
                    if(response.success && response.payment_url) {
                        // Redirect to Khalti payment page
                        window.location.href = response.payment_url;
                    } else {
                        alert(response.message || 'Payment initiation failed');
                        $('#place-order').prop('disabled', false);
                    }
                },
                error: function(xhr) {
                    $('#loading').hide();
                    $('#place-order').prop('disabled', false);
                    let error = xhr.responseJSON?.message || 'An error occurred. Please try again.';
                    alert(error);
                }
            });
        }
        // For COD, let the form submit normally
    });

    function validateForm() {
        let isValid = true;
        let errors = [];

        // Basic validation
        if(!$('#first_name').val().trim()) errors.push('First Name is required');
        if(!$('#last_name').val().trim()) errors.push('Last Name is required');
        if(!$('#email').val().trim()) errors.push('Email is required');
        if(!$('#phone').val().trim()) errors.push('Phone is required');
        if(!$('#address1').val().trim()) errors.push('Address Line 1 is required');
        if($('#shipping_select').length && !$('#shipping_select').val())
            errors.push('Please select shipping method');

        if(errors.length > 0) {
            alert(errors.join('\n'));
            isValid = false;
        }

        return isValid;
    }
});
</script>
@endpush
