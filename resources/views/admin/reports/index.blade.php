@extends('layouts.admin')

@section('title', 'Laporan Peminjaman — Admin FK Unsoed')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="h2 font-editorial mb-1">Laporan Peminjaman Ruangan</h1>
        <p class="text-muted mb-0">Rekap penggunaan ruangan per periode dan ekspor ke format XLSX atau PDF.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.reports.xlsx', request()->query()) }}" class="btn btn-fku px-4">
            <i class="bi bi-file-earmark-spreadsheet" style="color: var(--fku-gold-soft);"></i> Ekspor XLSX
        </a>
        <a href="{{ route('admin.reports.pdf', request()->query()) }}" class="btn btn-fku-outline px-4">
            <i class="bi bi-file-earmark-pdf"></i> Ekspor PDF
        </a>
    </div>
</div>

<div class="fku-form-container p-4 mb-4">
    <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3 align-items-end">
        <div class="col-12 col-sm-6 col-lg-4">
            <label class="form-label">Dari Tanggal</label>
            <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
        </div>
        <div class="col-12 col-sm-6 col-lg-4">
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
        </div>
        <div class="col-12 col-lg-4">
            <label class="form-label">Jenis Peminjam</label>
            <select name="borrower_type" class="form-select">
                <option value="">Semua Peminjam</option>
                <option value="lecturer" @selected(($filters['borrower_type'] ?? '') === 'lecturer')>Dosen</option>
                <option value="employee" @selected(($filters['borrower_type'] ?? '') === 'employee')>Pegawai</option>
                <option value="student" @selected(($filters['borrower_type'] ?? '') === 'student')>Mahasiswa</option>
            </select>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label">Kategori</label>
            <select name="category_id" class="form-select">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label">Ruangan</label>
            <select name="room_id" class="form-select">
                <option value="">Semua Ruangan</option>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}" @selected(($filters['room_id'] ?? '') == $room->id)>{{ $room->room_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
            <a href="{{ route('admin.reports.index') }}" class="btn btn-fku-outline px-4">Reset</a>
            <button type="submit" class="btn btn-fku px-4">
                <i class="bi bi-funnel"></i> Tampilkan
            </button>
        </div>
    </form>
</div>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-6 col-md-3"><div class="admin-card fku-gold-accent-top p-4"><div class="text-muted" style="font-size:0.92rem;">Total Booking</div><div class="h2 font-editorial fw-bold mb-0">{{ $summary['total_bookings'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="fku-card-botanical fku-gold-accent-top p-4"><div class="text-muted" style="font-size:0.92rem;">Terkonfirmasi</div><div class="h2 font-editorial fw-bold mb-0 text-success">{{ $summary['confirmed_count'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="admin-card fku-gold-accent-top p-4"><div class="text-muted" style="font-size:0.92rem;">Dibatalkan</div><div class="h2 font-editorial fw-bold mb-0 text-danger">{{ $summary['cancelled_count'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="fku-card-botanical fku-gold-accent-top p-4"><div class="text-muted" style="font-size:0.92rem;">Total Jam Pakai</div><div class="h2 font-editorial fw-bold mb-0">{{ $summary['total_hours'] }} jam</div></div></div>
</div>

<div class="admin-card p-4 mb-4">
    <h2 class="h4 font-editorial mb-3">Rekap Per Ruangan</h2>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr><th>Kode</th><th>Ruangan</th><th>Kategori</th><th>Terkonfirmasi</th><th>Dibatalkan</th><th>Total Jam</th></tr>
            </thead>
            <tbody>
                @forelse($summary['by_room'] as $row)
                    <tr>
                        <td><span class="fku-pill fku-pill-gold">{{ $row['room_code'] }}</span></td>
                        <td class="fw-bold">{{ $row['room_name'] }}</td>
                        <td>{{ $row['category'] }}</td>
                        <td>{{ $row['confirmed_bookings'] }}</td>
                        <td>{{ $row['cancelled_bookings'] }}</td>
                        <td>{{ $row['total_hours'] }} jam</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data rekap.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card p-4">
    <h2 class="h4 font-editorial mb-3">Rincian Peminjaman</h2>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr><th>Kode</th><th>Tanggal</th><th>Jam (WIB)</th><th>Ruangan</th><th>Kegiatan</th><th>Peminjam</th><th>Unit</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($summary['bookings'] as $b)
                    <tr>
                        <td class="fw-semibold">{{ $b->booking_code }}</td>
                        <td>{{ $b->booking_date?->format('d/m/Y') }}</td>
                        <td>{{ $b->startTimeShort() }}–{{ $b->endTimeShort() }}</td>
                        <td>{{ $b->room?->room_name }}</td>
                        <td>{{ $b->activity_name }}</td>
                        <td>{{ $b->borrower_name }} ({{ $b->borrowerTypeLabel() }})</td>
                        <td>{{ $b->unit_name }}</td>
                        <td><span class="fku-pill {{ $b->status === 'confirmed' ? 'fku-pill-green' : 'fku-pill-red' }}">{{ $b->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data peminjaman pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
