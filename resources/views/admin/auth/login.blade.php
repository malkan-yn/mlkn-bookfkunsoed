<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin — Peminjaman Ruangan FK Unsoed</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-unsoed.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,600;6..72,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fku-theme.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center min-vh-100 py-4" style="background: linear-gradient(155deg, var(--fku-ivory) 0%, var(--fku-botanical-surface) 100%);">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="fku-form-container p-4 p-md-5">
                <div class="text-center mb-4">
                    <img src="{{ asset('images/logo-unsoed.png') }}" alt="Logo Universitas Jenderal Soedirman" class="mb-3" style="width: 72px; height: 72px; object-fit: contain; filter: drop-shadow(0 4px 10px rgba(15, 38, 28, 0.16));" width="72" height="72">
                    <h1 class="h2 font-editorial mb-1">Portal Admin FK Unsoed</h1>
                    <p class="text-muted mb-0">Masuk untuk mengelola ruangan, jadwal peminjaman, reschedule, dan laporan.</p>
                </div>

                @if(session('status'))
                    <div class="alert alert-info rounded-4 py-2 px-3">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger rounded-4 py-2 px-3">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.login.submit') }}" class="fku-form-section">
                    @csrf
                    <div class="mb-3">
                        <label for="login" class="form-label">Username atau Email</label>
                        <input type="text" id="login" name="login" class="form-control" value="{{ old('login') }}" required autofocus placeholder="Masukkan username atau email">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required placeholder="Masukkan password">
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                        <label class="form-check-label" for="remember">Ingat sesi saya</label>
                    </div>
                    <button type="submit" class="btn btn-fku w-100">
                        <i class="bi bi-box-arrow-in-right" style="color: var(--fku-gold-soft);"></i> Masuk ke Panel Admin
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <a href="{{ route('home') }}" class="text-decoration-none fw-semibold" style="color: var(--fku-forest);">
                        &larr; Kembali ke Portal Publik
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
