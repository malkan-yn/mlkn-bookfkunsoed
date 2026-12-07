@extends('layouts.admin')

@section('title', 'Buat Peminjaman Admin — FK Unsoed')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h2 font-editorial mb-0">Buat Peminjaman atas Nama Peminjam</h1>
    </div>
    <a href="{{ route('admin.bookings.index') }}" class="btn btn-fku-outline px-4">&larr; Kembali</a>
</div>

<div class="fku-form-container p-4 p-md-5">
    <form method="POST" action="{{ route('admin.bookings.store') }}" class="d-flex flex-column gap-4">
        @csrf
        <div class="fku-form-section row g-3 m-0">
            <div class="col-12 pb-2 mb-2 border-bottom">
                <h2 class="h5 font-editorial mb-0">Ruangan &amp; Jadwal Penggunaan</h2>
            </div>
            <div class="col-12">
                <label class="form-label">Ruangan *</label>
                <select name="room_id" class="form-select" required>
                    <option value="">-- Pilih Ruangan --</option>
                    @foreach($rooms as $room)
                        <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>
                            [{{ $room->room_code }}] {{ $room->room_name }} (Kap. {{ $room->capacity }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Tanggal *</label>
                <input type="date" name="booking_date" class="form-control" min="{{ now('Asia/Jakarta')->format('Y-m-d') }}" value="{{ old('booking_date', now('Asia/Jakarta')->format('Y-m-d')) }}" required>
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label">Jam Mulai (WIB) *</label>
                @include('partials.time-select', ['name' => 'start_time', 'value' => old('start_time', '08:00'), 'required' => true])
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label">Jam Selesai (WIB) *</label>
                @include('partials.time-select', ['name' => 'end_time', 'value' => old('end_time', '10:00'), 'required' => true])
            </div>
        </div>

        <div class="fku-form-section row g-3 m-0">
            <div class="col-12 pb-2 mb-2 border-bottom">
                <h2 class="h5 font-editorial mb-0">Identitas Peminjam &amp; Kegiatan</h2>
            </div>
            <div class="col-md-4">
                <label class="form-label">Nama Peminjam *</label>
                <input type="text" name="borrower_name" class="form-control" value="{{ old('borrower_name') }}" required placeholder="Nama lengkap peminjam">
            </div>
            <div class="col-md-4">
                <label class="form-label">Jenis Peminjam *</label>
                <select name="borrower_type" class="form-select" required>
                    <option value="lecturer" @selected(old('borrower_type') === 'lecturer')>Dosen</option>
                    <option value="employee" @selected(old('borrower_type') === 'employee')>Pegawai</option>
                    <option value="student" @selected(old('borrower_type') === 'student')>Mahasiswa</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">NIP / NIM *</label>
                <input type="text" name="identity_number" class="form-control" value="{{ old('identity_number') }}" required placeholder="Nomor identitas">
            </div>

            <div class="col-md-4">
                <label class="form-label">Unit / Prodi *</label>
                <input type="text" name="unit_name" class="form-control" value="{{ old('unit_name') }}" required placeholder="Unit / Program studi">
            </div>
            <div class="col-md-4">
                <label class="form-label">No. Telepon / WA *</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx">
            </div>
            <div class="col-md-4">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="opsional@unsoed.ac.id">
            </div>

            <div class="col-md-5">
                <label class="form-label">Nama Kegiatan *</label>
                <input type="text" name="activity_name" class="form-control" value="{{ old('activity_name') }}" required placeholder="Nama kegiatan">
            </div>
            <div class="col-md-3">
                <label class="form-label">Jumlah Peserta *</label>
                <input type="number" name="participant_count" class="form-control" min="1" value="{{ old('participant_count', 10) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Penanggung Jawab *</label>
                <input type="text" name="responsible_person" class="form-control" value="{{ old('responsible_person') }}" required placeholder="Nama PJ">
            </div>

            <div class="col-12">
                <label class="form-label">Catatan Admin</label>
                <textarea name="admin_notes" class="form-control" rows="2" placeholder="Catatan internal pengelola">{{ old('admin_notes') }}</textarea>
            </div>
            <div class="col-12">
                <div class="fku-consent-box">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="override_capacity" name="override_capacity" value="1" @checked(old('override_capacity'))>
                        <label class="form-check-label" for="override_capacity">Override batas kapasitas ruangan (khusus kebijakan admin)</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-fku px-5">
                <i class="bi bi-check-circle" style="color: var(--fku-gold-soft);"></i> Simpan Peminjaman
            </button>
        </div>
    </form>
</div>
@endsection
