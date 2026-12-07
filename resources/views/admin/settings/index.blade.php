@extends('layouts.admin')

@section('title', 'Pengaturan Sistem — Admin FK Unsoed')

@section('content')
<div class="mb-4">
    <h1 class="h2 font-editorial mb-1">Pengaturan Sistem</h1>
    <p class="text-muted mb-0">Konfigurasi aturan peminjaman, batas durasi, jeda persiapan, dan kanal notifikasi.</p>
</div>

<div class="fku-form-container p-4 p-md-5" style="max-width: 860px;">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="fku-form-section row g-3 m-0">
        @csrf
        <div class="col-md-8">
            <label class="form-label">Nama Aplikasi *</label>
            <input type="text" name="app_name" class="form-control" value="{{ old('app_name', $settings['app_name']) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Versi Ketentuan *</label>
            <input type="text" name="booking_terms_version" class="form-control" value="{{ old('booking_terms_version', $settings['booking_terms_version']) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Lead Time Minimum (menit)</label>
            <input type="number" name="minimum_lead_minutes" class="form-control" min="0" value="{{ old('minimum_lead_minutes', $settings['minimum_lead_minutes']) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Durasi Booking Min (menit)</label>
            <input type="number" name="minimum_booking_minutes" class="form-control" min="15" value="{{ old('minimum_booking_minutes', $settings['minimum_booking_minutes']) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Durasi Booking Maks (menit)</label>
            <input type="number" name="maximum_booking_minutes" class="form-control" min="30" value="{{ old('maximum_booking_minutes', $settings['maximum_booking_minutes']) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Jeda Sebelum Default (menit)</label>
            <input type="number" name="default_buffer_before_minutes" class="form-control" min="0" value="{{ old('default_buffer_before_minutes', $settings['default_buffer_before_minutes']) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Jeda Sesudah Default (menit)</label>
            <input type="number" name="default_buffer_after_minutes" class="form-control" min="0" value="{{ old('default_buffer_after_minutes', $settings['default_buffer_after_minutes']) }}" required>
        </div>

        <div class="col-12 pt-2">
            <div class="fku-consent-box d-flex flex-column gap-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="public_calendar_show_activity" name="public_calendar_show_activity" value="1" @checked(old('public_calendar_show_activity', $settings['public_calendar_show_activity']))>
                    <label class="form-check-label" for="public_calendar_show_activity">
                        Tampilkan nama kegiatan pada kalender publik (data peminjam tetap disembunyikan)
                    </label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="mail_notifications_enabled" name="mail_notifications_enabled" value="1" @checked(old('mail_notifications_enabled', $settings['mail_notifications_enabled']))>
                    <label class="form-check-label" for="mail_notifications_enabled">Aktifkan notifikasi Email</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="whatsapp_notifications_enabled" name="whatsapp_notifications_enabled" value="1" @checked(old('whatsapp_notifications_enabled', $settings['whatsapp_notifications_enabled']))>
                    <label class="form-check-label" for="whatsapp_notifications_enabled">Aktifkan gateway WhatsApp (bila terkonfigurasi)</label>
                </div>
            </div>
        </div>

        <div class="col-12 pt-2">
            <button type="submit" class="btn btn-fku px-5">
                <i class="bi bi-check-circle" style="color: var(--fku-gold-soft);"></i> Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
