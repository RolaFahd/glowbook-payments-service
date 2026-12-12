<footer class="footer mt-auto">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="footer-brand">GlowBook</div>
                <p class="mt-2 mb-md-0">{{ app()->getLocale() === 'ar' ? 'جمالك، وقتك، GlowBook.' : 'Your beauty, your time, your GlowBook.' }}</p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-0">&copy; {{ date('Y') }} GlowBook. {{ app()->getLocale() === 'ar' ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}</p>
            </div>
        </div>
    </div>
</footer>
