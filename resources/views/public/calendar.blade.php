@extends('layouts.public')

@section('title', 'Kalender Jadwal Ruangan — FK Unsoed')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div>
        <h1 class="display-6 font-editorial mb-1">Kalender Jadwal Ruangan</h1>
        <p class="text-muted mb-0">Pantau jadwal terpakai, blokir perawatan, dan hari libur (WIB) tanpa menampilkan data pribadi peminjam.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('rooms.index') }}" class="btn btn-fku-outline px-4">
            <i class="bi bi-grid"></i> Daftar Ruangan
        </a>
        <a href="{{ route('bookings.create') }}" class="btn btn-fku px-4">
            <i class="bi bi-calendar-plus"></i> Pinjam Ruangan
        </a>
    </div>
</div>

<div class="fku-form-container p-4 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-4">
            <label for="cal_category" class="form-label">Filter Kategori</label>
            <select id="cal_category" class="form-select">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="cal_building" class="form-label">Filter Gedung</label>
            <select id="cal_building" class="form-select">
                <option value="">Semua Gedung</option>
                @foreach($buildings as $building)
                    <option value="{{ $building->id }}">{{ $building->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="cal_room" class="form-label">Filter Ruangan</label>
            <select id="cal_room" class="form-select">
                <option value="">Semua Ruangan</option>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}">{{ $room->room_code }} — {{ $room->room_name }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="fku-card p-4">
    <div class="d-flex flex-wrap gap-3 mb-4">
        <span class="fku-pill fku-pill-amber"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#b45309;"></span> Terpakai (Terkonfirmasi)</span>
        <span class="fku-pill fku-pill-red"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#b91c1c;"></span> Diblokir / Maintenance</span>
        <span class="fku-pill fku-pill-neutral"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#4a5750;"></span> Hari Libur</span>
    </div>
    <div id="publicCalendar"></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('publicCalendar');
    const catEl = document.getElementById('cal_category');
    const bldEl = document.getElementById('cal_building');
    const roomEl = document.getElementById('cal_room');
    const isMobile = window.innerWidth < 768;

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: isMobile ? 'timeGridDay' : 'timeGridWeek',
        locale: 'id',
        firstDay: 1,
        buttonText: { today: 'Hari Ini', month: 'Bulan', week: 'Minggu', day: 'Hari' },
        slotMinTime: '06:00:00',
        slotMaxTime: '22:00:00',
        slotLabelFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
        eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
        height: 'auto',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: function (info, successCallback, failureCallback) {
            const params = new URLSearchParams({
                start: info.startStr,
                end: info.endStr,
                category_id: catEl.value,
                building_id: bldEl.value,
                room_id: roomEl.value
            });
            fetch('{{ url("/api/v1/public/calendar") }}?' + params.toString())
                .then(r => r.json())
                .then(data => successCallback(data))
                .catch(err => failureCallback(err));
        }
    });
    calendar.render();

    [catEl, bldEl, roomEl].forEach(el => {
        el.addEventListener('change', () => calendar.refetchEvents());
    });
});
</script>
@endpush
