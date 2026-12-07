<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Admin — Peminjaman Ruangan FK Unsoed')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-unsoed.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,600;6..72,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fku-theme.css') }}?v={{ filemtime(public_path('css/fku-theme.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="admin-shell">
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <aside class="admin-sidebar p-3 p-lg-4 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom" style="border-color: rgba(207, 168, 91, 0.28) !important;">
            <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-3 text-decoration-none">
                <img src="{{ asset('images/logo-unsoed.png') }}" alt="Logo Universitas Jenderal Soedirman" class="fku-brand-logo" style="width: 44px; height: 44px; filter: drop-shadow(0 2px 6px rgba(0, 0, 0, 0.35));" width="44" height="44">
                <span>
                    <span class="d-block admin-brand-title">FK Unsoed</span>
                    <span class="d-block admin-brand-sub">Panel Pengelola</span>
                </span>
            </a>
            <button class="btn btn-outline-light btn-sm rounded-pill d-lg-none px-3" type="button" data-bs-toggle="collapse" data-bs-target="#adminMenu" aria-label="Toggle Menu Admin">
                <i class="bi bi-list fs-5"></i> Menu
            </button>
        </div>

        <div class="collapse d-lg-block" id="adminMenu">
            <nav class="d-flex flex-column gap-1">
                <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2"></i> Ringkasan
                </a>
                <a href="{{ route('admin.bookings.index') }}" class="admin-nav-link {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar2-check"></i> Data Peminjaman
                </a>
                <a href="{{ route('admin.calendar') }}" class="admin-nav-link {{ request()->routeIs('admin.calendar') ? 'active' : '' }}">
                    <i class="bi bi-calendar3"></i> Kalender Jadwal
                </a>
                <a href="{{ route('admin.rooms.index') }}" class="admin-nav-link {{ request()->routeIs('admin.rooms.*') ? 'active' : '' }}">
                    <i class="bi bi-door-open"></i> Master Ruangan
                </a>
                <a href="{{ route('admin.blocks.index') }}" class="admin-nav-link {{ request()->routeIs('admin.blocks.*') ? 'active' : '' }}">
                    <i class="bi bi-slash-circle"></i> Blokir Jadwal
                </a>
                <a href="{{ route('admin.holidays.index') }}" class="admin-nav-link {{ request()->routeIs('admin.holidays.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar-x"></i> Hari Libur
                </a>
                <a href="{{ route('admin.reports.index') }}" class="admin-nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart-line"></i> Laporan &amp; Ekspor
                </a>
                <a href="{{ route('admin.activity_logs.index') }}" class="admin-nav-link {{ request()->routeIs('admin.activity_logs.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i> Audit Log
                </a>
                <a href="{{ route('admin.settings.index') }}" class="admin-nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <i class="bi bi-gear"></i> Pengaturan
                </a>
                <hr class="my-3" style="border-color: rgba(207, 168, 91, 0.25);">
                <a href="{{ route('home') }}" target="_blank" class="admin-nav-link">
                    <i class="bi bi-box-arrow-up-right"></i> Buka Portal Publik
                </a>
            </nav>
        </div>
    </aside>

    <div class="flex-grow-1 d-flex flex-column" style="min-width: 0;">
        @php
            $currentAdmin = auth('admin')->user();
            $adminDisplay = $currentAdmin?->username ?: ($currentAdmin?->name ?? 'Admin');
            $adminInitial = strtoupper(substr((string) $adminDisplay, 0, 1));
        @endphp
        <header class="admin-topbar px-4 py-3 d-flex justify-content-between align-items-center gap-3">
            <div class="d-none d-md-block text-muted" style="font-size: 0.94rem;">
                @yield('header_title', 'Panel Pengelola Ruangan')
            </div>
            <div class="d-flex align-items-center gap-3 ms-auto">
                <div class="d-flex align-items-center gap-2">
                    <span class="admin-avatar" aria-hidden="true">{{ $adminInitial }}</span>
                    <span class="fw-semibold" style="font-size: 0.98rem; color: var(--fku-forest-deep);">{{ $adminDisplay }}</span>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger rounded-pill px-3 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="fku-page-main p-3 p-lg-4 flex-grow-1">
            @if(session('status'))
                <div class="alert alert-success shadow-sm rounded-4 p-3 mb-4 d-flex justify-content-between align-items-center" role="alert">
                    <div><i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger shadow-sm rounded-4 p-3 mb-4" role="alert">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Periksa kembali input berikut:</div>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/fku-ui.js') }}?v={{ filemtime(public_path('js/fku-ui.js')) }}"></script>
@stack('scripts')
</body>
</html>
