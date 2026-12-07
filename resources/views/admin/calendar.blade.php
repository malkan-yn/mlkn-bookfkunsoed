@extends('layouts.admin')

@section('title', 'Kalender Jadwal — Admin FK Unsoed')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="h2 font-editorial mb-1">Kalender Peminjaman</h1>
        <p class="text-muted mb-0">Klik jadwal untuk melihat detail peminjaman atau melakukan reschedule.</p>
    </div>
    <a href="{{ route('admin.bookings.create') }}" class="btn btn-fku px-4">
        <i class="bi bi-plus-circle" style="color: var(--fku-gold-soft);"></i> Buat Booking
    </a>
</div>

<div class="fku-form-container p-4 mb-4">
    <div class="row g-3">
        <div class="col-md-6">
            <label for="adm_cal_cat" class="form-label">Filter Kategori</label>
            <select id="adm_cal_cat" class="form-select">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label for="adm_cal_room" class="form-label">Filter Ruangan</label>
            <select id="adm_cal_room" class="form-select">
                <option value="">Semua Ruangan</option>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}">{{ $room->room_code }} — {{ $room->room_name }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="admin-card fku-gold-accent-top p-4">
    <div id="adminCalendar"></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('adminCalendar');
    const catEl = document.getElementById('adm_cal_cat');
    const roomEl = document.getElementById('adm_cal_room');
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
                room_id: roomEl.value
            });
            fetch('{{ route("admin.calendar.events") }}?' + params.toString())
                .then(r => r.json())
                .then(data => successCallback(data))
                .catch(err => failureCallback(err));
        }
    });
    calendar.render();

    [catEl, roomEl].forEach(el => el.addEventListener('change', () => calendar.refetchEvents()));
});
</script>
@endpush
