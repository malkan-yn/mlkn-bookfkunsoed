@extends('layouts.public')

@section('title', 'Cek Status Booking — FK Unsoed')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="fku-form-container p-4 p-md-5 mb-4">
            <h1 class="display-6 font-editorial mb-1">Cek Status &amp; Bukti Booking</h1>
            <p class="text-muted mb-4">Masukkan Kode Booking dan Token Verifikasi yang diperoleh setelah peminjaman berhasil.</p>

            <form method="POST" action="{{ route('bookings.check') }}" class="fku-form-section row g-3 m-0">
                @csrf
                <div class="col-md-5">
                    <label for="booking_code" class="form-label">Kode Booking *</label>
                    <input type="text" id="booking_code" name="booking_code" class="form-control" value="{{ old('booking_code', $code) }}" placeholder="FKU-26-..." required>
                </div>
                <div class="col-md-7">
                    <label for="verification_token" class="form-label">Token Verifikasi atau NIP / NIM *</label>
                    <input type="text" id="verification_token" name="verification_token" class="form-control" value="{{ old('verification_token', $token) }}" placeholder="Tempel token verifikasi atau masukkan NIP / NIM Anda" required>
                </div>
                @if($errors->any())
                    <div class="col-12">
                        <div class="alert alert-danger rounded-4 mb-0">{{ $errors->first() }}</div>
                    </div>
                @endif
                <div class="col-12 pt-2">
                    <button type="submit" class="btn btn-fku px-5">
                        <i class="bi bi-search"></i> Verifikasi Booking
                    </button>
                </div>
            </form>
        </div>

        @if($notFound)
            <div class="alert alert-warning shadow-sm rounded-4 p-4">
                <i class="bi bi-info-circle-fill me-2"></i>Data booking tidak dapat diverifikasi. Pastikan Kode Booking dan Token Verifikasi sudah sesuai.
            </div>
        @endif

        @if($booking)
            <div class="fku-card fku-gold-accent-top p-4 p-md-5">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom pb-3 mb-4">
                    <div>
                        <span class="text-muted d-block" style="font-size:0.92rem;">Kode Booking</span>
                        <strong class="fs-3 font-editorial">{{ $booking->booking_code }}</strong>
                    </div>
                    <span class="fku-pill {{ $booking->status === 'confirmed' ? 'fku-pill-green' : 'fku-pill-red' }}">
                        {{ $booking->statusLabel() }}
                    </span>
                </div>

                <div class="row g-3 mb-4 p-4 rounded-4" style="background: var(--fku-cream);">
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Ruangan</span><strong>{{ $booking->room?->room_code }} — {{ $booking->room?->room_name }}</strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Gedung</span><strong>{{ $booking->room?->building?->name }}</strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Tanggal</span><strong>{{ $booking->booking_date?->format('d F Y') }}</strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Waktu</span><strong>{{ $booking->startTimeShort() }} – {{ $booking->endTimeShort() }} WIB</strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Kegiatan</span><strong>{{ $booking->activity_name }}</strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Jumlah Peserta</span><strong>{{ $booking->participant_count }} orang</strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Peminjam</span><strong>{{ $booking->borrower_name }} ({{ $booking->borrowerTypeLabel() }})</strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Unit / Prodi</span><strong>{{ $booking->unit_name }}</strong></div>
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Identitas</span><span>{{ $booking->maskedIdentity() }}</span></div>
                    <div class="col-sm-6"><span class="text-muted d-block" style="font-size:0.9rem;">Kontak</span><span>{{ $booking->maskedPhone() }}</span></div>
                </div>

                @if($booking->cancellation_reason)
                    <div class="alert alert-danger rounded-4 mb-4">
                        <strong>Alasan Pembatalan:</strong> {{ $booking->cancellation_reason }}
                    </div>
                @endif

                @if($booking->histories->isNotEmpty())
                    <h2 class="h5 font-editorial mb-3">Riwayat Perubahan Jadwal</h2>
                    <ul class="list-group list-group-flush mb-4">
                        @foreach($booking->histories as $history)
                            <li class="list-group-item px-0 py-3">
                                <span class="fku-pill fku-pill-gold me-2">{{ $history->actionLabel() }}</span>
                                <span class="text-muted">{{ $history->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
                                @if($history->reason)
                                    <div class="mt-1">Keterangan: {{ $history->reason }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('bookings.receipt', ['publicId' => $booking->public_id, 'token' => $token]) }}" target="_blank" class="btn btn-fku-outline px-4">
                        <i class="bi bi-printer"></i> Cetak Bukti
                    </a>
                    <a href="{{ route('bookings.receipt', ['publicId' => $booking->public_id, 'token' => $token, 'format' => 'pdf']) }}" class="btn btn-fku px-4">
                        <i class="bi bi-file-earmark-pdf"></i> Unduh Bukti PDF
                    </a>
                </div>

                @if($booking->status === 'confirmed')
                    <div class="mt-4 pt-4 border-top">
                        <h3 class="h5 font-editorial text-danger mb-2">Batalkan Peminjaman</h3>
                        <p class="text-muted mb-3" style="font-size: 0.94rem;">Jika agenda batal, Anda dapat membatalkan peminjaman ini agar slot ruangan kembali tersedia untuk pengguna lain.</p>
                        <form method="POST" action="{{ route('bookings.cancel_self', $booking->public_id) }}" class="row g-2 align-items-end" onsubmit="return confirm('Yakin membatalkan peminjaman ini?');">
                            @csrf
                            <div class="col-md-8">
                                <label for="cancel_reason" class="form-label">Alasan Pembatalan *</label>
                                <input type="text" id="cancel_reason" name="reason" class="form-control" required minlength="5" maxlength="500" placeholder="Contoh: Kegiatan dijadwalkan ulang">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-outline-danger rounded-pill w-100" style="min-height: 48px; font-weight: 600;">
                                    <i class="bi bi-x-circle"></i> Batalkan Peminjaman
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
