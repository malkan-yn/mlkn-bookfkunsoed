<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Peminjaman {{ $booking->booking_code }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/fku-theme.css') }}" rel="stylesheet">
    <style>
        body { background: #f2eee5; padding: 0 12px; }
        .receipt-box { max-width: 780px; margin: 24px auto; background: #f8f4eb; border: 1px solid #d8d0c0; border-top: 4px solid #b68d40; border-radius: 20px; padding: 36px; }
        .receipt-box th { background: #e9e2d3 !important; color: #0f261c; }
        @media (max-width: 575.98px) {
            .receipt-box { margin: 16px auto; padding: 20px; border-radius: 16px; }
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .receipt-box { border: 0; margin: 0; padding: 0; background: #fff; }
        }
    </style>
</head>
<body>
<div class="receipt-box">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 border-bottom pb-3 mb-4">
        <div>
            <h1 class="h3 font-editorial mb-1">BUKTI PEMINJAMAN RUANGAN</h1>
            <div class="text-muted">Fakultas Kedokteran Universitas Jenderal Soedirman</div>
        </div>
        <div class="text-sm-end">
            <span class="fku-pill {{ $booking->status === 'confirmed' ? 'fku-pill-green' : 'fku-pill-red' }}">
                {{ strtoupper($booking->statusLabel()) }}
            </span>
            <div class="fw-bold mt-2">{{ $booking->booking_code }}</div>
        </div>
    </div>

    <div class="table-responsive mb-4">
    <table class="table table-bordered mb-0">
        <tr><th class="w-35">Kode Booking</th><td class="fw-bold">{{ $booking->booking_code }}</td></tr>
        @if(!empty($token))
            <tr><th>Token Verifikasi</th><td class="text-break" style="font-family: monospace; font-size: 0.92rem;">{{ $token }}</td></tr>
        @endif
        <tr><th>Ruangan</th><td>{{ $booking->room?->room_code }} — {{ $booking->room?->room_name }}</td></tr>
        <tr><th>Kategori / Gedung</th><td>{{ $booking->room?->category?->name }} / {{ $booking->room?->building?->name }}</td></tr>
        <tr><th>Tanggal Penggunaan</th><td class="fw-bold">{{ $booking->booking_date?->format('d F Y') }}</td></tr>
        <tr><th>Waktu Penggunaan</th><td class="fw-bold">{{ $booking->startTimeShort() }} – {{ $booking->endTimeShort() }} WIB</td></tr>
        <tr><th>Nama Kegiatan</th><td>{{ $booking->activity_name }}</td></tr>
        <tr><th>Jumlah Peserta</th><td>{{ $booking->participant_count }} orang</td></tr>
        <tr><th>Nama Peminjam</th><td>{{ $booking->borrower_name }} ({{ $booking->borrowerTypeLabel() }})</td></tr>
        <tr><th>Unit / Prodi</th><td>{{ $booking->unit_name }}</td></tr>
        <tr><th>Penanggung Jawab</th><td>{{ $booking->responsible_person }}</td></tr>
        @if($booking->cancellation_reason)
            <tr><th class="text-danger">Alasan Pembatalan</th><td class="text-danger">{{ $booking->cancellation_reason }}</td></tr>
        @endif
    </table>
    </div>

    <div class="text-muted mb-4" style="font-size: 0.94rem;">
        Dicetak pada {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB. Dokumen ini diterbitkan secara elektronik oleh Sistem Peminjaman Ruangan FK Unsoed.
    </div>

    <div class="no-print d-flex flex-wrap gap-3">
        <button onclick="window.print()" class="btn btn-fku px-4">Cetak / Print</button>
        @if($token)
            <a href="{{ route('bookings.receipt', ['publicId' => $booking->public_id, 'token' => $token, 'format' => 'pdf']) }}" class="btn btn-fku-outline px-4">Unduh PDF</a>
        @endif
    </div>
</div>
</body>
</html>
