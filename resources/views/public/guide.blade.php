@extends('layouts.public')

@section('title', 'Panduan & Ketentuan Peminjaman — FK Unsoed')

@section('content')
<div class="fku-card fku-gold-accent-top p-4 p-md-5">
    <h1 class="display-6 font-editorial mb-2">Panduan &amp; Ketentuan Peminjaman Ruangan</h1>
    <p class="text-muted mb-4">Fakultas Kedokteran Universitas Jenderal Soedirman &middot; Zona Waktu: {{ $settings['timezone'] ?? 'Asia/Jakarta' }} (WIB).</p>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="fku-card-botanical p-4 h-100">
                <h2 class="h4 font-editorial mb-3">Aturan Umum Peminjaman</h2>
                <ul class="mb-0 ps-3" style="line-height: 1.8;">
                    <li>Layanan terbuka bagi <strong>Dosen, Pegawai, dan Mahasiswa</strong> FK Unsoed tanpa perlu login.</li>
                    <li>Peminjaman hanya berlaku untuk ruangan berstatus <strong>Aktif</strong>, pada tanggal berjalan atau mendatang, sesuai jam operasional ruangan.</li>
                    <li>Jumlah peserta tidak boleh melebihi kapasitas maksimal ruangan.</li>
                    <li>Durasi peminjaman minimal <strong>{{ $settings['minimum_booking_minutes'] ?? 30 }} menit</strong> dan maksimal <strong>{{ $settings['maximum_booking_minutes'] ?? 480 }} menit</strong> per sesi.</li>
                    <li>Jadwal yang memenuhi ketentuan langsung berstatus <strong>Terkonfirmasi</strong>.</li>
                </ul>
            </div>
        </div>
        <div class="col-md-6">
            <div class="fku-card-cream p-4 h-100">
                <h2 class="h4 font-editorial mb-3">Bukti Booking &amp; Penyesuaian Jadwal</h2>
                <ul class="mb-0 ps-3" style="line-height: 1.8;">
                    <li>Setelah peminjaman berhasil, simpan <strong>Kode Booking</strong> dan <strong>Token Verifikasi</strong> (hanya tampil satu kali).</li>
                    <li>Gunakan menu <a href="{{ route('bookings.check') }}" class="fw-semibold">Cek Booking</a> untuk melihat status terbaru atau mengunduh bukti PDF.</li>
                    <li>Pengelola (Admin) dapat melakukan <em>reschedule</em> apabila terdapat kegiatan prioritas fakultas atau pemeliharaan ruangan.</li>
                    <li>Seluruh perubahan jadwal tercatat di riwayat peminjaman dan dikirimkan melalui notifikasi bila email dicantumkan.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
