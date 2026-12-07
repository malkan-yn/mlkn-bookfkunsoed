@extends('layouts.admin')

@section('title', 'Detail Booking '.$booking->booking_code.' — Admin FK Unsoed')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="h2 font-editorial mb-1">Detail Peminjaman: {{ $booking->booking_code }}</h1>
        <p class="text-muted mb-0">
            Sumber: {{ $booking->source === 'admin' ? 'Admin' : 'Publik' }} &middot; Dibuat {{ $booking->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('bookings.receipt', ['publicId' => $booking->public_id]) }}" target="_blank" class="btn btn-fku-outline px-4">
            <i class="bi bi-printer"></i> Cetak Bukti
        </a>
        <a href="{{ route('admin.bookings.index') }}" class="btn btn-fku-outline px-4">&larr; Kembali</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7 d-flex flex-column gap-4">
        <div class="admin-card fku-gold-accent-top p-4">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                <h2 class="h4 font-editorial mb-0">Informasi Peminjaman</h2>
                <span class="fku-pill {{ $booking->status === 'confirmed' ? 'fku-pill-green' : 'fku-pill-red' }}">
                    {{ $booking->statusLabel() }}
                </span>
            </div>
            <div class="table-responsive">
            <table class="table table-borderless mb-0">
                <tr><th class="text-muted w-35">Ruangan</th><td class="fw-bold">{{ $booking->room?->room_code }} — {{ $booking->room?->room_name }}</td></tr>
                <tr><th class="text-muted">Gedung / Kategori</th><td>{{ $booking->room?->building?->name }} / {{ $booking->room?->category?->name }}</td></tr>
                <tr><th class="text-muted">Tanggal</th><td class="fw-bold">{{ $booking->booking_date?->format('d F Y') }}</td></tr>
                <tr><th class="text-muted">Waktu</th><td class="fw-bold">{{ $booking->startTimeShort() }} – {{ $booking->endTimeShort() }} WIB</td></tr>
                <tr><th class="text-muted">Kegiatan</th><td>{{ $booking->activity_name }}</td></tr>
                <tr><th class="text-muted">Deskripsi</th><td>{{ $booking->activity_description ?: '-' }}</td></tr>
                <tr><th class="text-muted">Peserta</th><td>{{ $booking->participant_count }} orang</td></tr>
                <tr><th class="text-muted">Peminjam</th><td>{{ $booking->borrower_name }} ({{ $booking->borrowerTypeLabel() }})</td></tr>
                <tr><th class="text-muted">NIP / NIM</th><td>{{ $booking->identity_number }}</td></tr>
                <tr><th class="text-muted">Unit / Prodi</th><td>{{ $booking->unit_name }}</td></tr>
                <tr><th class="text-muted">Kontak</th><td>{{ $booking->phone }} @if($booking->email) / {{ $booking->email }} @endif</td></tr>
                <tr><th class="text-muted">Penanggung Jawab</th><td>{{ $booking->responsible_person }}</td></tr>
                @if($booking->cancellation_reason)
                    <tr><th class="text-danger">Alasan Pembatalan</th><td class="text-danger fw-semibold">{{ $booking->cancellation_reason }}</td></tr>
                @endif
            </table>
            </div>
        </div>

        <div class="fku-card-botanical p-4">
            <h2 class="h4 font-editorial mb-3">Riwayat Perubahan (Histori)</h2>
            @forelse($booking->histories as $history)
                <div class="border-start border-3 ps-3 mb-3" style="border-color: var(--fku-gold) !important;">
                    <div class="fw-bold">
                        {{ $history->actionLabel() }}
                        <span class="fw-normal text-muted">&middot; {{ $history->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
                        @if($history->admin) <span class="fku-pill fku-pill-gold py-0 px-2 ms-1" style="font-size:0.82rem;">{{ $history->admin->name }}</span> @endif
                    </div>
                    @if($history->reason)
                        <div class="mt-1">Catatan/Alasan: {{ $history->reason }}</div>
                    @endif
                    @if($history->old_values || $history->new_values)
                        <div class="text-muted mt-1" style="font-size:0.9rem;">
                            @if($history->old_values)
                                Lama: {{ $history->old_values['room_name'] ?? ($history->old_values['room_id'] ?? '') }} {{ $history->old_values['booking_date'] ?? '' }} {{ $history->old_values['start_time'] ?? '' }}–{{ $history->old_values['end_time'] ?? '' }} &rarr;
                            @endif
                            @if($history->new_values)
                                Baru: {{ $history->new_values['room_name'] ?? ($history->new_values['room_id'] ?? '') }} {{ $history->new_values['booking_date'] ?? '' }} {{ $history->new_values['start_time'] ?? '' }}–{{ $history->new_values['end_time'] ?? '' }} {{ $history->new_values['status'] ?? '' }}
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-muted mb-0">Belum ada riwayat perubahan.</p>
            @endforelse
        </div>

        <div class="admin-card p-4">
            <h2 class="h4 font-editorial mb-3">Log Notifikasi</h2>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Kanal</th><th>Penerima</th><th>Event</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse($booking->notificationLogs as $nlog)
                            <tr>
                                <td>{{ strtoupper($nlog->channel) }}</td>
                                <td>{{ $nlog->recipient_masked }}</td>
                                <td>{{ $nlog->event }}</td>
                                <td>
                                    <span class="fku-pill {{ $nlog->status === 'sent' ? 'fku-pill-green' : ($nlog->status === 'failed' ? 'fku-pill-red' : 'fku-pill-neutral') }}">
                                        {{ $nlog->status }}
                                    </span>
                                    @if($nlog->error_message) <div class="text-danger mt-1" style="font-size:0.85rem;">{{ $nlog->error_message }}</div> @endif
                                </td>
                                <td>
                                    @if($nlog->status === 'failed')
                                        <form method="POST" action="{{ route('admin.notifications.retry', $nlog) }}">
                                            @csrf
                                            <button class="btn btn-fku-gold btn-sm px-3" style="min-height:38px;">Coba Ulang</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center py-3">Belum ada log notifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-4">
        @if($booking->status === 'confirmed')
            <div class="fku-form-container p-4">
                <h2 class="h4 font-editorial mb-3"><i class="bi bi-calendar-event me-2 text-gold"></i>Reschedule Jadwal</h2>
                <form method="POST" action="{{ route('admin.bookings.reschedule', $booking) }}" class="fku-form-section">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Ruangan Baru *</label>
                        <select name="room_id" class="form-select" required>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}" @selected(old('room_id', $booking->room_id) == $room->id)>
                                    [{{ $room->room_code }}] {{ $room->room_name }} (Kap. {{ $room->capacity }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Baru *</label>
                        <input type="date" name="booking_date" class="form-control" min="{{ now('Asia/Jakarta')->format('Y-m-d') }}" value="{{ old('booking_date', $booking->booking_date?->format('Y-m-d')) }}" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Jam Mulai (WIB) *</label>
                            @include('partials.time-select', ['name' => 'start_time', 'value' => old('start_time', $booking->startTimeShort()), 'required' => true])
                        </div>
                        <div class="col-6">
                            <label class="form-label">Jam Selesai (WIB) *</label>
                            @include('partials.time-select', ['name' => 'end_time', 'value' => old('end_time', $booking->endTimeShort()), 'required' => true])
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Alasan Reschedule *</label>
                        <textarea name="reason" class="form-control" rows="3" required placeholder="Contoh: Penyesuaian agenda prioritas fakultas">{{ old('reason') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-fku w-100">Simpan Perubahan Jadwal</button>
                </form>
            </div>

            <div class="fku-card-cream p-4" style="border: 1.5px solid var(--fku-danger-border);">
                <h2 class="h4 font-editorial text-danger mb-3"><i class="bi bi-x-circle me-2"></i>Batalkan Peminjaman</h2>
                <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" onsubmit="return confirm('Yakin membatalkan peminjaman ini? Slot ruangan akan dibebaskan kembali.');">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Alasan Pembatalan *</label>
                        <textarea name="reason" class="form-control" rows="2" required placeholder="Alasan pembatalan wajib diisi"></textarea>
                    </div>
                    <button type="submit" class="btn btn-outline-danger rounded-pill w-100 fw-semibold" style="min-height:48px;">
                        Batalkan Peminjaman
                    </button>
                </form>
            </div>
        @else
            <div class="fku-card-cream p-4">
                <p class="text-muted mb-0">Peminjaman berstatus <strong>{{ $booking->statusLabel() }}</strong> dan tidak dapat diubah lagi.</p>
            </div>
        @endif
    </div>
</div>
@endsection
