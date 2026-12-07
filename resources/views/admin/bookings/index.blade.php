@extends('layouts.admin')

@section('title', 'Data Peminjaman — Admin FK Unsoed')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="h2 font-editorial mb-1">Data Peminjaman Ruangan</h1>
        <p class="text-muted mb-0">Kelola seluruh peminjaman, lakukan reschedule jadwal, atau pembatalan.</p>
    </div>
    <a href="{{ route('admin.bookings.create') }}" class="btn btn-fku px-4">
        <i class="bi bi-plus-circle" style="color: var(--fku-gold-soft);"></i> Buat Booking (Admin)
    </a>
</div>

<div class="fku-form-container p-4 mb-4">
    <form method="GET" action="{{ route('admin.bookings.index') }}" class="row g-3 align-items-end">
        <div class="col-12 col-md-6 col-lg-4">
            <label class="form-label">Cari Kode / Nama / Kegiatan</label>
            <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="FKU-... / Nama">
        </div>
        <div class="col-12 col-sm-6 col-md-3 col-lg-4">
            <label class="form-label">Dari Tanggal</label>
            <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
        </div>
        <div class="col-12 col-sm-6 col-md-3 col-lg-4">
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
        </div>
        <div class="col-12 col-md-7 col-lg-6">
            <label class="form-label">Ruangan</label>
            <select name="room_id" class="form-select">
                <option value="">Semua Ruangan</option>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}" @selected(($filters['room_id'] ?? '') == $room->id)>{{ $room->room_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-5 col-lg-6">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="confirmed" @selected(($filters['status'] ?? '') === 'confirmed')>Aktif</option>
                <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Batal</option>
            </select>
        </div>
        <div class="col-12 d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
            <a href="{{ route('admin.bookings.index') }}" class="btn btn-fku-outline px-4">Reset</a>
            <button type="submit" class="btn btn-fku px-4">
                <i class="bi bi-funnel"></i> Filter
            </button>
        </div>
    </form>
</div>

<div class="admin-card fku-gold-accent-top p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal &amp; Jam</th>
                    <th>Ruangan</th>
                    <th>Kegiatan</th>
                    <th>Peminjam</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookings as $booking)
                    <tr>
                        <td class="fw-bold">{{ $booking->booking_code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $booking->booking_date?->format('d/m/Y') }}</div>
                            <span class="text-muted" style="font-size:0.92rem;">{{ $booking->startTimeShort() }}–{{ $booking->endTimeShort() }} WIB</span>
                        </td>
                        <td>{{ $booking->room?->room_name }}</td>
                        <td>{{ $booking->activity_name }}</td>
                        <td>
                            <div>{{ $booking->borrower_name }}</div>
                            <span class="text-muted" style="font-size:0.9rem;">{{ $booking->borrowerTypeLabel() }} &middot; {{ $booking->unit_name }}</span>
                        </td>
                        <td>
                            <span class="fku-pill {{ $booking->status === 'confirmed' ? 'fku-pill-green' : 'fku-pill-red' }}">
                                {{ $booking->statusLabel() }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-fku-outline px-3" style="min-height:40px;font-size:0.92rem;">
                                Detail &amp; Reschedule
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data peminjaman yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        {{ $bookings->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
