@extends('layouts.admin')

@section('title', 'Ringkasan Admin — FK Unsoed')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="h2 font-editorial mb-1">Dashboard Pengelola Ruangan</h1>
        <p class="text-muted mb-0">Pemantauan jadwal, peminjaman aktif, dan ketersediaan ruangan FK Unsoed.</p>
    </div>
    <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap gap-2">
        <select name="category_id" class="form-select" style="width:auto;" onchange="this.form.submit()" aria-label="Filter Kategori">
            <option value="">Semua Kategori</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected($selectedCategoryId == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="period" class="form-select" style="width:auto;" onchange="this.form.submit()" aria-label="Filter Periode">
            <option value="today" @selected($selectedPeriod === 'today')>Semua Mendatang</option>
            <option value="week" @selected($selectedPeriod === 'week')>7 Hari ke Depan</option>
            <option value="month" @selected($selectedPeriod === 'month')>Bulan Ini</option>
        </select>
    </form>
</div>

<div class="row g-3 g-lg-4 mb-4 fku-stagger">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="admin-card fku-gold-accent-top p-4 h-100 d-flex align-items-center gap-3">
            <span class="admin-stat-icon"><i class="bi bi-door-open"></i></span>
            <div>
                <div class="text-muted" style="font-size:0.92rem;">Ruangan Aktif</div>
                <div class="h2 fw-bold mb-0 font-editorial">{{ $activeRoomsCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="fku-card-botanical fku-gold-accent-top p-4 h-100 d-flex align-items-center gap-3">
            <span class="admin-stat-icon admin-stat-icon-gold"><i class="bi bi-calendar-check"></i></span>
            <div>
                <div class="text-muted" style="font-size:0.92rem;">Booking Hari Ini</div>
                <div class="h2 fw-bold mb-0 font-editorial">{{ $todayBookingsCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="admin-card fku-gold-accent-top p-4 h-100 d-flex align-items-center gap-3">
            <span class="admin-stat-icon admin-stat-icon-gold"><i class="bi bi-clock-history"></i></span>
            <div>
                <div class="text-muted" style="font-size:0.92rem;">Sedang Digunakan</div>
                <div class="h2 fw-bold mb-0 font-editorial">{{ $inUseNowCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="fku-card-botanical fku-gold-accent-top p-4 h-100 d-flex align-items-center gap-3">
            <span class="admin-stat-icon"><i class="bi bi-check2-all"></i></span>
            <div>
                <div class="text-muted" style="font-size:0.92rem;">Tersedia / Bulan Ini</div>
                <div class="h2 fw-bold mb-0 font-editorial">{{ $availableNowCount }} <span class="fs-6 fw-normal text-muted">/ {{ $monthBookingsCount }}</span></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h4 font-editorial mb-0">Jadwal Peminjaman Mendatang</h2>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.calendar') }}" class="btn btn-fku-outline px-3">
                        <i class="bi bi-calendar3"></i> Kalender
                    </a>
                    <a href="{{ route('admin.bookings.create') }}" class="btn btn-fku px-4">
                        <i class="bi bi-plus-circle"></i> Buat Booking
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal &amp; Jam</th>
                            <th>Ruangan</th>
                            <th>Kegiatan</th>
                            <th>Peminjam</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($upcomingBookings as $booking)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $booking->booking_date?->format('d/m/Y') }}</div>
                                    <span class="text-muted" style="font-size:0.92rem;">{{ $booking->startTimeShort() }}–{{ $booking->endTimeShort() }} WIB</span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $booking->room?->room_name }}</div>
                                    <span class="text-muted" style="font-size:0.9rem;">{{ $booking->room?->room_code }}</span>
                                </td>
                                <td>{{ $booking->activity_name }}</td>
                                <td>
                                    <div>{{ $booking->borrower_name }}</div>
                                    <span class="fku-pill fku-pill-neutral py-0 px-2" style="font-size:0.82rem;">{{ $booking->borrowerTypeLabel() }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-fku-outline px-3" style="min-height:40px;font-size:0.92rem;">
                                        Kelola
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada peminjaman mendatang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="fku-card-cream p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h4 font-editorial mb-0">Aktivitas Terbaru</h2>
                <a href="{{ route('admin.activity_logs.index') }}" class="text-decoration-none fw-semibold" style="color: var(--fku-forest);">Semua &rarr;</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse($recentLogs as $log)
                    <li class="list-group-item px-0 py-3">
                        <div class="fw-semibold">{{ $log->action }}</div>
                        <div class="text-muted" style="font-size:0.9rem;">
                            {{ $log->admin?->username ?? 'Sistem' }} &middot; {{ $log->created_at?->setTimezone('Asia/Jakarta')->format('d/m H:i') }} WIB
                        </div>
                    </li>
                @empty
                    <li class="list-group-item px-0 text-muted">Belum ada log aktivitas.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
