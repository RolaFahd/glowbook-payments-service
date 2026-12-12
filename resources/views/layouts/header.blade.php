<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="{{ url('/') }}">GlowBook</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto gap-lg-3">
                <li class="nav-item"><a class="nav-link" href="{{ url('/') }}">{{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Home' }}</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ url('/up') }}">{{ app()->getLocale() === 'ar' ? 'حالة الخدمة' : 'Service status' }}</a></li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('language.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                        {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
