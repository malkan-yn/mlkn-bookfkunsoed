@extends('layouts.public')

@section('title', $room->room_name.' — FK Unsoed')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Beranda</a></li>
        <li class="breadcrumb-item"><a href="{{ route('rooms.index') }}" class="text-decoration-none">Ruangan &amp; Jadwal</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $room->room_name }}</li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="fku-card-botanical fku-gold-accent-top p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fku-pill fku-pill-gold">{{ $room->room_code }}</span>
                @if($room->status === 'active')
                    <span class="fku-pill fku-pill-green"><i class="bi bi-check-circle"></i> Aktif</span>
                @else
                    <span class="fku-pill fku-pill-amber">{{ ucfirst($room->status) }}</span>
                @endif
            </div>

            <h1 class="h2 font-editorial mb-1">{{ $room->room_name }}</h1>
            <p class="text-muted mb-3">{{ $room->category?->name }} &middot; {{ $room->building?->name }}</p>

            @if($room->photoUrl())
                <div class="fku-room-thumb-wrap rounded-4 mb-3">
                    <img src="{{ $room->photoUrl() }}" alt="{{ $room->room_name }}" class="fku-room-thumb">
                </div>
            @endif

            @if($room->description)
                <p class="mb-4" style="font-size: 1rem;">{{ $room->description }}</p>
            @endif

            <div class="fku-meta-box mb-4" style="background: var(--fku-parchment);">
                <div class="fku-meta-row">
                    <span class="fku-meta-label">Lantai</span>
                    <span class="fku-meta-value">{{ $room->floor ?: '-' }}</span>
                </div>
                <div class="fku-meta-row">
                    <span class="fku-meta-label">Kapasitas Maksimal</span>
                    <span class="fku-meta-value">{{ $room->capacity }} orang</span>
                </div>
                <div class="fku-meta-row">
                    <span class="fku-meta-label">Jam Operasional</span>
                    <span class="fku-meta-value">{{ $room->operationalStartShort() }} – {{ $room->operationalEndShort() }} WIB</span>
                </div>
                <div class="fku-meta-row">
                    <span class="fku-meta-label">Jeda Persiapan</span>
                    <span class="fku-meta-value">{{ $room->buffer_before_minutes }}m / {{ $room->buffer_after_minutes }}m</span>
                </div>
            </div>

            <div class="mb-4">
                <div class="fw-bold mb-2" style="color: var(--fku-forest);">Fasilitas Tersedia:</div>
                <div class="d-flex flex-wrap gap-2">
                    @forelse($room->facilities as $facility)
                        <span class="fku-pill fku-pill-neutral">{{ $facility->name }}</span>
                    @empty
                        <span class="text-muted">Tidak ada catatan fasilitas</span>
                    @endforelse
                </div>
            </div>

            @if($room->status === 'active')
                <a href="{{ route('bookings.create', ['room_id' => $room->id, 'date' => $slotDate]) }}" class="btn btn-fku w-100">
                    <i class="bi bi-calendar-plus"></i> Pinjam Ruangan Ini
                </a>
            @else
                <button class="btn btn-secondary w-100 rounded-pill" style="min-height:48px;" disabled>
                    Ruangan Sedang Maintenance / Nonaktif
                </button>
            @endif
        </div>
    </div>

    <div class="col-lg-8 d-flex flex-column gap-4">
        <div class="fku-form-container p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h2 class="h4 font-editorial mb-1">Ringkasan Slot Tanggal {{ \Carbon\Carbon::parse($slotDate)->format('d/m/Y') }}</h2>
                    <p class="text-muted mb-0" style="font-size: 0.95rem;">Klik slot hijau yang tersedia untuk langsung mengisi formulir peminjaman.</p>
                </div>
                <form method="GET" action="{{ route('rooms.show', $room) }}" class="d-flex gap-2 align-items-center">
                    <label for="slot_date_picker" class="visually-hidden">Pilih Tanggal</label>
                    <input type="date" id="slot_date_picker" name="date" class="form-control" style="min-height: 44px;" value="{{ $slotDate }}" onchange="this.form.submit()">
                </form>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3" style="font-size: 0.85rem;">
                <span class="fku-pill fku-pill-green"><i class="bi bi-check-circle"></i> Tersedia</span>
                <span class="fku-pill fku-pill-gold"><i class="bi bi-patch-check-fill"></i> Terpakai (Disetujui)</span>
                <span class="fku-pill fku-pill-amber"><i class="bi bi-hourglass-split"></i> Jeda Persiapan</span>
                <span class="fku-pill fku-pill-neutral"><i class="bi bi-lock"></i> Tidak Tersedia / Diblokir</span>
            </div>

            <div class="row g-2">
                @foreach($dailySlots as $slot)
                    <div class="col-6 col-sm-4 col-md-3">
                        @if($slot['status'] === 'available' && $room->status === 'active')
                            <a href="{{ route('bookings.create', ['room_id' => $room->id, 'date' => $slotDate, 'start_time' => $slot['start'], 'end_time' => $slot['end']]) }}"
                               class="slot-card slot-card-available">
                                <span>{{ $slot['start'] }}–{{ $slot['end'] }}</span>
                                <small><i class="bi bi-check-circle me-1"></i>Tersedia</small>
                            </a>
                        @elseif($slot['status'] === 'approved')
                            <div class="slot-card slot-card-approved">
                                <span>{{ $slot['start'] }}–{{ $slot['end'] }}</span>
                                <small><i class="bi bi-patch-check-fill me-1"></i>Terpakai</small>
                            </div>
                        @elseif($slot['status'] === 'pending')
                            <div class="slot-card slot-card-pending">
                                <span>{{ $slot['start'] }}–{{ $slot['end'] }}</span>
                                <small><i class="bi bi-hourglass-split me-1"></i>Jeda Buffer</small>
                            </div>
                        @else
                            <div class="slot-card slot-card-unavailable">
                                <span>{{ $slot['start'] }}–{{ $slot['end'] }}</span>
                                <small><i class="bi bi-lock me-1"></i>Tidak Tersedia</small>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="fku-card p-4">
            <div class="mb-3">
                <h2 class="h4 font-editorial mb-1">Kalender Ketersediaan Ruangan</h2>
                <p class="text-muted mb-0" style="font-size: 0.95rem;">Format waktu 24 jam WIB. Data pribadi peminjam disembunyikan demi privasi.</p>
            </div>
            <div id="roomCalendar"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('roomCalendar');
    const isMobile = window.innerWidth < 768;
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: isMobile ? 'timeGridDay' : 'timeGridWeek',
        initialDate: '{{ $slotDate }}',
        locale: 'id',
        firstDay: 1,
        buttonText: { today: 'Hari Ini', month: 'Bulan', week: 'Minggu', day: 'Hari' },
        slotMinTime: '{{ $room->operationalStartShort() }}:00',
        slotMaxTime: '{{ $room->operationalEndShort() }}:00',
        slotLabelFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
        eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
        allDaySlot: true,
        height: 'auto',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: '{{ url("/api/v1/public/calendar") }}?room_id={{ $room->id }}'
    });
    calendar.render();
});
</script>
@endpush
