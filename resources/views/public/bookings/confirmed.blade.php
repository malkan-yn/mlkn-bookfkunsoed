@extends('layouts.public')

@section('title', 'Peminjaman Terkonfirmasi — FK Unsoed')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="fku-card fku-gold-accent-top p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="admin-stat-icon mx-auto mb-3" style="width:72px;height:72px;font-size:2.1rem;border-radius:20px;">
                    <i class="bi bi-check-circle-fill"></i>
                </span>
                <h1 class="display-6 font-editorial mb-1">Peminjaman Berhasil Dikonfirmasi</h1>
                <p class="text-muted mb-0">Jadwal ruangan telah dikunci secara otomatis untuk kegiatan Anda.</p>
            </div>

            <div class="alert alert-warning rounded-4 p-4 mb-4">
                <div class="fw-bold mb-2"><i class="bi bi-key-fill me-1"></i> Simpan Kode Booking &amp; Token Verifikasi Anda!</div>
                <p class="mb-3" style="font-size: 0.98rem;">Token verifikasi hanya ditampilkan <strong>satu kali</strong> pada halaman ini. Simpan atau unduh bukti PDF sebelum meninggalkan halaman.</p>
                <div class="fku-token-box p-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 text-dark">
                    <div>
                        <div class="text-muted" style="font-size:0.9rem;">Kode Booking</div>
                        <code class="fs-4 fw-bold" id="copyBookingCode" style="color: var(--fku-forest-deep);">{{ $booking->booking_code }}</code>
                    </div>
                    <div>
                        <div class="text-muted" style="font-size:0.9rem;">Token Verifikasi</div>
                        <code class="fs-6 fw-bold text-break" id="copyVerificationToken" style="color: var(--fku-botanical);">{{ $verificationToken }}</code>
                    </div>
                    <div class="flex-shrink-0">
                        <button type="button" id="copyCredentialsBtn" class="btn btn-fku-outline px-3" style="min-height: 42px; font-size: 0.92rem;">
                            <i class="bi bi-clipboard"></i> Salin Kode &amp; Token
                        </button>
                    </div>
                </div>
            </div>

            <div class="row g-4 align-items-center mb-4">
                <div class="col-md-8">
                    <div class="fku-card-cream p-3 table-responsive">
                        <table class="table table-borderless mb-0">
                            <tr><th class="text-muted w-40">Ruangan</th><td class="fw-bold">{{ $booking->room?->room_code }} — {{ $booking->room?->room_name }}</td></tr>
                            <tr><th class="text-muted">Gedung</th><td>{{ $booking->room?->building?->name }}</td></tr>
                            <tr><th class="text-muted">Tanggal</th><td class="fw-bold">{{ $booking->booking_date?->format('d F Y') }}</td></tr>
                            <tr><th class="text-muted">Waktu</th><td class="fw-bold">{{ $booking->startTimeShort() }} – {{ $booking->endTimeShort() }} WIB</td></tr>
                            <tr><th class="text-muted">Kegiatan</th><td>{{ $booking->activity_name }} ({{ $booking->participant_count }} peserta)</td></tr>
                            <tr><th class="text-muted">Peminjam</th><td>{{ $booking->borrower_name }} ({{ $booking->borrowerTypeLabel() }})</td></tr>
                            <tr><th class="text-muted">Status</th><td><span class="fku-pill fku-pill-green">{{ $booking->statusLabel() }}</span></td></tr>
                        </table>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div id="qrcode" class="d-inline-block p-3 rounded-4 shadow-sm" style="background: var(--fku-linen); border: 1.5px solid var(--fku-gold-border);"></div>
                    <div class="text-muted mt-2" style="font-size:0.92rem;">Pindai QR untuk Cek Bukti</div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-center gap-3 pt-3 border-top">
                <a href="{{ route('bookings.receipt', ['publicId' => $booking->public_id, 'token' => $verificationToken]) }}" target="_blank" class="btn btn-fku-outline px-4">
                    <i class="bi bi-printer"></i> Cetak Bukti
                </a>
                <a href="{{ route('bookings.receipt', ['publicId' => $booking->public_id, 'token' => $verificationToken, 'format' => 'pdf']) }}" class="btn btn-fku px-4">
                    <i class="bi bi-file-earmark-pdf"></i> Unduh Bukti PDF
                </a>
                <a href="{{ $checkUrl }}" class="btn btn-fku-outline px-4">
                    <i class="bi bi-search"></i> Halaman Cek Booking
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    new QRCode(document.getElementById('qrcode'), {
        text: @json($checkUrl),
        width: 148,
        height: 148
    });

    const copyBtn = document.getElementById('copyCredentialsBtn');
    if (copyBtn && navigator.clipboard) {
        copyBtn.addEventListener('click', () => {
            const code = document.getElementById('copyBookingCode')?.textContent?.trim() || '';
            const token = document.getElementById('copyVerificationToken')?.textContent?.trim() || '';
            navigator.clipboard.writeText(`Kode Booking: ${code}\nToken Verifikasi: ${token}`).then(() => {
                copyBtn.innerHTML = '<i class="bi bi-check2"></i> Tersalin!';
                setTimeout(() => {
                    copyBtn.innerHTML = '<i class="bi bi-clipboard"></i> Salin Kode &amp; Token';
                }, 2200);
            });
        });
    }
});
</script>
@endpush
