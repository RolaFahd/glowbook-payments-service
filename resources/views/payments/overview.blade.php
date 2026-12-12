@extends('layouts.app')

@section('title', 'GlowBook | Payments')

@section('content')
<div class="container py-4">
    <section class="hero-section">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="hero-label">GLOWBOOK · PAYMENTS SERVICE</div>
                @if(app()->getLocale() === 'ar')
                    <h1 class="mt-3">مدفوعاتك، بكل وضوح.</h1>
                    <p class="mt-3">خدمة المدفوعات في GlowBook تسجّل مدفوعات الحجوزات وتتتبّع حالتها وسجل العمليات، مع التحقق من بيانات الحجز عبر خدمة Bookings.</p>
                    <span class="badge text-bg-success">الخدمة جاهزة للعرض التجريبي</span>
                @else
                    <h1 class="mt-3">Payments, made clear.</h1>
                    <p class="mt-3">GlowBook Payments records booking payments, tracks payment status and transactions, and verifies booking details through the Bookings service.</p>
                    <span class="badge text-bg-success">Demo service</span>
                @endif
            </div>
            <div class="col-lg-5">
                <div class="hero-visual">
                    <h2>GlowBook</h2>
                    <p class="mb-0">{{ app()->getLocale() === 'ar' ? 'خدمة المدفوعات' : 'Payments Service' }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="mt-5">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <div class="service-number">01</div>
                    <h3 class="h4 mt-2">{{ app()->getLocale() === 'ar' ? 'تسجيل الدفع' : 'Record payments' }}</h3>
                    <p class="mb-0">{{ app()->getLocale() === 'ar' ? 'إنشاء سجل دفع مرتبط برقم الحجز.' : 'Create a payment record linked to a booking reference.' }}</p>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <div class="service-number">02</div>
                    <h3 class="h4 mt-2">{{ app()->getLocale() === 'ar' ? 'تتبّع الحالة' : 'Track status' }}</h3>
                    <p class="mb-0">{{ app()->getLocale() === 'ar' ? 'متابعة حالات pending وpaid وcancelled وrefunded.' : 'Track pending, paid, cancelled and refunded payments.' }}</p>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <div class="service-number">03</div>
                    <h3 class="h4 mt-2">{{ app()->getLocale() === 'ar' ? 'سجل العمليات' : 'Transaction history' }}</h3>
                    <p class="mb-0">{{ app()->getLocale() === 'ar' ? 'حفظ مرجع لكل عملية مرتبطة بسجل الدفع.' : 'Keep transaction references associated with each payment.' }}</p>
                </div></div>
            </div>
        </div>
    </section>
    <div class="alert alert-light border mt-4" role="note">
        {{ app()->getLocale() === 'ar' ? 'هذه واجهة تعريفية للخدمة. بيانات المدفوعات الفعلية تُعرض من خلال REST API بعد تسجيل الدخول والتحقق من الصلاحيات.' : 'This is an informational service page. Actual payment data is provided by the protected REST API after authentication and authorization.' }}
    </div>
</div>
@endsection
