@extends('layouts.app')

@section('title', 'GlowBook | Checkout')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">

                    <div class="hero-label">
                        GLOWBOOK · SECURE CHECKOUT
                    </div>

                    <h1 class="mt-3 mb-2">
                        {{ app()->getLocale() === 'ar' ? 'إتمام الدفع' : 'Complete Payment' }}
                    </h1>

                    <p class="text-muted mb-4">
                        {{ app()->getLocale() === 'ar'
                            ? 'أدخلي رقم الحجز واختاري طريقة الدفع المناسبة.'
                            : 'Enter your booking ID and choose a payment method.' }}
                    </p>

                    <form id="paymentForm">

                        <div class="mb-3">
                            <label for="booking_id" class="form-label">
                                {{ app()->getLocale() === 'ar' ? 'رقم الحجز' : 'Booking ID' }}
                            </label>

                            <input
                                type="number"
                                min="1"
                                class="form-control"
                                id="booking_id"
                                value="{{ request('booking_id') }}"
                                readonly
                                required
                            >
                        </div>

                        <div class="mb-4">
                            <label for="method" class="form-label">
                                {{ app()->getLocale() === 'ar' ? 'طريقة الدفع' : 'Payment Method' }}
                            </label>

                            <select class="form-select" id="method" required>
                                <option value="mock_card">
                                    {{ app()->getLocale() === 'ar' ? 'بطاقة تجريبية' : 'Demo Card' }}
                                </option>

                                <option value="cash">
                                    {{ app()->getLocale() === 'ar' ? 'نقدًا' : 'Cash' }}
                                </option>
                            </select>
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                            id="payButton"
                        >
                            {{ app()->getLocale() === 'ar' ? 'متابعة الدفع' : 'Continue to Payment' }}
                        </button>

                    </form>

                    <div
                        id="paymentMessage"
                        class="mt-4"
                        role="status"
                    ></div>

                    <p class="small text-muted mt-4 mb-0">
                        {{ app()->getLocale() === 'ar'
                            ? 'الدفع بالبطاقة هنا تجريبي، ولا تتم معالجة بيانات بطاقات حقيقية.'
                            : 'Card payment is simulated. No real card details are processed.' }}
                    </p>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection