@extends('layouts.admin')

@section('title', ($room->exists ? 'Edit' : 'Tambah').' Ruangan — Admin FK Unsoed')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h2 font-editorial mb-0">{{ $room->exists ? 'Edit Ruangan: '.$room->room_name : 'Tambah Ruangan Baru' }}</h1>
    </div>
    <a href="{{ route('admin.rooms.index') }}" class="btn btn-fku-outline px-4">&larr; Kembali</a>
</div>

<div class="fku-form-container p-4 p-md-5">
    <form method="POST" action="{{ $room->exists ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}" enctype="multipart/form-data" class="fku-form-section row g-3 m-0">
        @csrf
        @if($room->exists) @method('PUT') @endif

        <div class="col-md-4">
            <label class="form-label">Kode Ruangan *</label>
            <input type="text" name="room_code" class="form-control" value="{{ old('room_code', $room->room_code) }}" required maxlength="30" placeholder="KLS-101">
        </div>
        <div class="col-md-8">
            <label class="form-label">Nama Ruangan *</label>
            <input type="text" name="room_name" class="form-control" value="{{ old('room_name', $room->room_name) }}" required maxlength="150" placeholder="Contoh: Ruang Kuliah Anatomi">
        </div>

        <div class="col-md-4">
            <label class="form-label">Gedung *</label>
            <select name="building_id" class="form-select" required>
                @foreach($buildings as $building)
                    <option value="{{ $building->id }}" @selected(old('building_id', $room->building_id) == $building->id)>{{ $building->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Kategori *</label>
            <select name="category_id" class="form-select" required>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $room->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Lantai</label>
            <input type="text" name="floor" class="form-control" value="{{ old('floor', $room->floor) }}" maxlength="30" placeholder="1">
        </div>
        <div class="col-md-2">
            <label class="form-label">Kapasitas *</label>
            <input type="number" name="capacity" class="form-control" min="1" value="{{ old('capacity', $room->capacity ?? 30) }}" required>
        </div>

        <div class="col-12 col-sm-6 col-md-4">
            <label class="form-label">Jam Buka (WIB) *</label>
            @include('partials.time-select', ['name' => 'operational_start', 'value' => old('operational_start', $room->operationalStartShort() ?: '07:00'), 'required' => true])
        </div>
        <div class="col-12 col-sm-6 col-md-4">
            <label class="form-label">Jam Tutup (WIB) *</label>
            @include('partials.time-select', ['name' => 'operational_end', 'value' => old('operational_end', $room->operationalEndShort() ?: '21:00'), 'required' => true])
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Status *</label>
            <select name="status" class="form-select" required>
                <option value="active" @selected(old('status', $room->status) === 'active')>Aktif</option>
                <option value="maintenance" @selected(old('status', $room->status) === 'maintenance')>Maintenance</option>
                <option value="inactive" @selected(old('status', $room->status) === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="col-12 col-sm-6">
            <label class="form-label">Jeda Sebelum (menit)</label>
            <input type="number" name="buffer_before_minutes" class="form-control" min="0" value="{{ old('buffer_before_minutes', $room->buffer_before_minutes ?? 0) }}">
        </div>
        <div class="col-12 col-sm-6">
            <label class="form-label">Jeda Sesudah (menit)</label>
            <input type="number" name="buffer_after_minutes" class="form-control" min="0" value="{{ old('buffer_after_minutes', $room->buffer_after_minutes ?? 0) }}">
        </div>

        <div class="col-12">
            <label class="form-label">Deskripsi Ruangan</label>
            <textarea name="description" class="form-control" rows="2" placeholder="Keterangan singkat ruangan">{{ old('description', $room->description) }}</textarea>
        </div>

        <div class="col-12">
            <label class="form-label">Foto Ruangan (Opsional, maks. 2MB)</label>
            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
            @if($room->photoUrl())
                <div class="mt-2 d-flex align-items-center gap-3">
                    <img src="{{ $room->photoUrl() }}" alt="{{ $room->room_name }}" class="rounded-3 border" style="width: 110px; height: 72px; object-fit: cover;">
                    <small class="text-muted">Foto saat ini. Unggah file baru untuk mengganti.</small>
                </div>
            @endif
        </div>

        <div class="col-12">
            <label class="form-label">Fasilitas Ruangan</label>
            @php($selectedFacilities = old('facility_ids', $room->exists ? $room->facilities->pluck('id')->all() : []))
            <div class="fku-consent-box d-flex flex-wrap gap-3">
                @foreach($facilities as $facility)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="facility_ids[]" value="{{ $facility->id }}" id="fac_{{ $facility->id }}" @checked(in_array($facility->id, $selectedFacilities))>
                        <label class="form-check-label" for="fac_{{ $facility->id }}">{{ $facility->name }}</label>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-12 pt-2">
            <button type="submit" class="btn btn-fku px-5">
                <i class="bi bi-check-circle" style="color: var(--fku-gold-soft);"></i> Simpan Data Ruangan
            </button>
        </div>
    </form>
</div>
@endsection
