<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Peminjaman Ruangan FK Unsoed')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-unsoed.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,600;6..72,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fku-theme.css') }}?v={{ filemtime(public_path('css/fku-theme.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<nav class="navbar navbar-expand-lg fku-navbar sticky-top py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-3 text-decoration-none" href="{{ route('home') }}">
            <img src="{{ asset('images/logo-unsoed.png') }}" alt="Logo Universitas Jenderal Soedirman" class="fku-brand-logo" width="46" height="46">
            <span>
                <span class="d-block fku-brand-title">FK Unsoed</span>
                <span class="d-block text-muted" style="font-size: 0.84rem;">Peminjaman Ruangan</span>
            </span>
        </a>

        <button class="navbar-toggler border-0 p-2" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Buka menu navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav mx-auto mb-3 mb-lg-0 gap-1 align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link fku-nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                        Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fku-nav-link {{ request()->routeIs('rooms.*', 'calendar') ? 'active' : '' }}" href="{{ route('rooms.index') }}">
                        Ruangan & Jadwal
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fku-nav-link {{ request()->routeIs('bookings.check') ? 'active' : '' }}" href="{{ route('bookings.check') }}">
                        Cek Booking
                    </a>
                </li>
            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('bookings.create') }}" class="btn btn-fku px-4">
                    <i class="bi bi-calendar-plus text-warning-emphasis" style="color: var(--fku-gold-soft) !important;"></i> Pinjam Ruangan
                </a>
                <a href="{{ auth('admin')->check() ? route('admin.dashboard') : route('admin.login') }}" class="btn btn-fku-outline px-3" title="Portal Pengelola / Admin">
                    <i class="bi bi-shield-lock"></i> Admin
                </a>
            </div>
        </div>
    </div>
</nav>

<main class="fku-page-main py-4 py-lg-5 flex-grow-1">
    <div class="container">
        @if(session('status'))
            <div class="alert alert-success shadow-sm rounded-4 p-3 mb-4 d-flex justify-content-between align-items-center" role="alert">
                <div><i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
        @if(session('info'))
            <div class="alert alert-info shadow-sm rounded-4 p-3 mb-4 d-flex justify-content-between align-items-center" role="alert">
                <div><i class="bi bi-info-circle-fill me-2"></i>{{ session('info') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
        @yield('content')
    </div>
</main>

<footer class="fku-footer py-4 mt-5">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <div style="font-size: 0.95rem;">
            &copy; {{ date('Y') }} <strong>Fakultas Kedokteran Universitas Jenderal Soedirman</strong>
        </div>
        <div class="d-flex flex-wrap gap-4" style="font-size: 0.95rem;">
            <a href="{{ route('calendar') }}" class="text-decoration-none">Kalender Ruangan</a>
            <a href="{{ route('guide') }}" class="text-decoration-none">Panduan &amp; Ketentuan</a>
            <a href="{{ route('bookings.check') }}" class="text-decoration-none">Cek Bukti Booking</a>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/fku-ui.js') }}?v={{ filemtime(public_path('js/fku-ui.js')) }}"></script>
@stack('scripts')
</body>
</html>
