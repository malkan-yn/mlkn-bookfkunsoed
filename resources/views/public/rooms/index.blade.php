@extends('layouts.public')

@section('title', 'Ruangan & Jadwal — FK Unsoed')

@section('content')
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div>
        <h1 class="display-6 font-editorial mb-1">Ruangan &amp; Ketersediaan Jadwal</h1>
        <p class="text-muted mb-0">Temukan ruangan yang sesuai kapasitas dan periksa ketersediaan slot (WIB).</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('rooms.index') }}" class="btn btn-fku px-4">
            <i class="bi bi-grid"></i> Daftar Ruangan
        </a>
        <a href="{{ route('calendar') }}" class="btn btn-fku-outline px-4">
            <i class="bi bi-calendar3"></i> Kalender Jadwal
        </a>
    </div>
</div>

<div class="fku-form-container p-4 mb-4">
    <form method="GET" action="{{ route('rooms.index') }}" class="row g-3 align-items-end">
        <div class="col-12 col-md-6 col-lg-4">
            <label for="filter_category" class="form-label">Kategori Ruangan</label>
            <select id="filter_category" name="category_id" class="form-select">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6 col-lg-4">
            <label for="filter_building" class="form-label">Gedung</label>
            <select id="filter_building" name="building_id" class="form-select">
                <option value="">Semua Gedung</option>
                @foreach($buildings as $building)
                    <option value="{{ $building->id }}" @selected(($filters['building_id'] ?? '') == $building->id)>{{ $building->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-4 col-lg-4">
            <label for="filter_cap" class="form-label">Min. Kapasitas</label>
            <input type="number" id="filter_cap" name="capacity_min" min="1" class="form-control" value="{{ $filters['capacity_min'] ?? '' }}" placeholder="cth: 30">
        </div>
        <div class="col-12 col-md-4 col-lg-4">
            <label for="filter_date" class="form-label">Tanggal</label>
            <input type="date" id="filter_date" name="date" class="form-control" value="{{ $filters['date'] ?? '' }}">
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-lg-4">
            <label for="filter_start" class="form-label">Mulai (WIB)</label>
            @include('partials.time-select', ['id' => 'filter_start', 'name' => 'start_time', 'value' => $filters['start_time'] ?? '', 'placeholder' => '-- Pilih Jam --'])
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-lg-4">
            <label for="filter_end" class="form-label">Selesai (WIB)</label>
            @include('partials.time-select', ['id' => 'filter_end', 'name' => 'end_time', 'value' => $filters['end_time'] ?? '', 'placeholder' => '-- Pilih Jam --'])
        </div>

        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3 border-top">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="available_only" name="available_only" value="1" @checked(!empty($filters['available_only']))>
                <label class="form-check-label" for="available_only">Hanya tampilkan ruangan yang tersedia pada jam tersebut</label>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('rooms.index') }}" class="btn btn-fku-outline px-4">Reset Filter</a>
                <button type="submit" class="btn btn-fku px-4">
                    <i class="bi bi-funnel"></i> Terapkan Filter
                </button>
            </div>
        </div>
    </form>

    @if($errors->any())
        <div class="alert alert-danger rounded-4 mt-3 mb-0">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
    @endif
</div>

@if($items->isEmpty())
    <div class="fku-card-botanical p-5 text-center">
        <i class="bi bi-calendar-x display-5 text-muted"></i>
        <h2 class="h4 font-editorial mt-3">Tidak Ada Ruangan yang Memenuhi Filter</h2>
        <p class="text-muted mb-4">Coba kurangi batas kapasitas, pilih kategori lain, atau ubah rentang waktu peminjaman.</p>

        @if(!empty($alternatives))
            <div class="mx-auto text-start" style="max-width: 640px;">
                <h3 class="h6 fw-bold mb-3">Rekomendasi Slot Alternatif yang Tersedia:</h3>
                <div class="d-grid gap-2">
                    @foreach($alternatives as $alt)
                        <a href="{{ route('bookings.create', ['room_id' => $alt['room_id'], 'date' => $alt['date'], 'start_time' => $alt['start_time'], 'end_time' => $alt['end_time']]) }}"
                           class="fku-card fku-card-hover p-3 text-decoration-none text-dark d-flex justify-content-between align-items-center">
                            <span>
                                <strong>{{ $alt['room_name'] }}</strong>
                                <span class="text-muted d-block" style="font-size: 0.94rem;">{{ $alt['date'] }} &middot; {{ $alt['start_time'] }}–{{ $alt['end_time'] }} WIB</span>
                            </span>
                            <span class="fku-pill fku-pill-green">Pinjam Slot Ini &rarr;</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@else
    <div class="row g-4">
        @foreach($items as $item)
            @php($room = $item['room'])
            <div class="col-md-6 col-lg-4">
                <div class="fku-card fku-card-hover fku-gold-accent-top overflow-hidden h-100 d-flex flex-column">
                    @if($room->photoUrl())
                        <div class="fku-room-thumb-wrap">
                            <img src="{{ $room->photoUrl() }}" alt="{{ $room->room_name }}" class="fku-room-thumb" loading="lazy">
                        </div>
                    @endif
                    <div class="p-4 d-flex flex-column flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
                        <span class="fku-pill fku-pill-gold">{{ $room->room_code }}</span>
                        @if($hasWindow)
                            @if($item['available'])
                                <span class="fku-pill fku-pill-green"><i class="bi bi-check-circle"></i> Tersedia</span>
                            @else
                                <span class="fku-pill fku-pill-red"><i class="bi bi-x-circle"></i> Tidak Tersedia</span>
                            @endif
                        @else
                            <span class="fku-pill fku-pill-green">Aktif</span>
                        @endif
                    </div>

                    <h2 class="h4 font-editorial mb-2" style="line-height: 1.3;">{{ $room->room_name }}</h2>
                    <p class="text-muted mb-3" style="font-size: 1rem; line-height: 1.5;">
                        {{ $room->category?->name }} &middot; {{ $room->building?->name }}@if($room->floor) (Lt. {{ $room->floor }})@endif
                    </p>

                    <div class="fku-meta-box mb-3">
                        <div class="fku-meta-row">
                            <span class="fku-meta-label"><i class="bi bi-people"></i>Kapasitas</span>
                            <span class="fku-meta-value">{{ $room->capacity }} orang</span>
                        </div>
                        <div class="fku-meta-row">
                            <span class="fku-meta-label"><i class="bi bi-clock"></i>Operasional</span>
                            <span class="fku-meta-value">{{ $room->operationalStartShort() }} – {{ $room->operationalEndShort() }} WIB</span>
                        </div>
                        @if($room->buffer_before_minutes > 0 || $room->buffer_after_minutes > 0)
                            <div class="fku-meta-row">
                                <span class="fku-meta-label"><i class="bi bi-hourglass-split"></i>Jeda Persiapan</span>
                                <span class="fku-meta-value fw-semibold">{{ $room->buffer_before_minutes }}m / {{ $room->buffer_after_minutes }}m</span>
                            </div>
                        @endif
                    </div>

                    @if($room->facilities->isNotEmpty())
                        <p class="fku-facility-line mb-3">
                            <i class="bi bi-check2-circle"></i>
                            <span>{{ $room->facilities->take(4)->pluck('name')->implode(' · ') }}@if($room->facilities->count() > 4) &middot; +{{ $room->facilities->count() - 4 }} lainnya @endif</span>
                        </p>
                    @endif

                    @if($hasWindow && !$item['available'] && $item['unavailable_reason'])
                        <div class="alert alert-warning rounded-4 py-2 px-3 mb-3" style="font-size: 0.96rem;">
                            {{ $item['unavailable_reason'] }}
                        </div>
                    @endif

                    <div class="mt-auto pt-1 d-grid gap-2">
                        @if(!$hasWindow || $item['available'])
                            <a href="{{ route('bookings.create', array_filter(['room_id' => $room->id, 'date' => $filters['date'] ?? null, 'start_time' => $filters['start_time'] ?? null, 'end_time' => $filters['end_time'] ?? null])) }}"
                               class="btn btn-fku">
                                <i class="bi bi-calendar-plus"></i> Pinjam Ruangan Ini
                            </a>
                        @endif
                        <a href="{{ route('rooms.show', array_filter(['room' => $room, 'date' => $filters['date'] ?? null])) }}" class="btn btn-fku-outline">
                            Lihat Jadwal &amp; Detail
                        </a>
                    </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
