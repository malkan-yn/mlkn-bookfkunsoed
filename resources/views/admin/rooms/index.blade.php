@extends('layouts.admin')

@section('title', 'Master Ruangan & Gedung — Admin FK Unsoed')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="h2 font-editorial mb-1">Master Ruangan, Gedung, Kategori &amp; Fasilitas</h1>
        <p class="text-muted mb-0">Kelola inventaris ruangan, kapasitas, jam operasional (WIB), dan status ketersediaan.</p>
    </div>
    <a href="{{ route('admin.rooms.create') }}" class="btn btn-fku px-4">
        <i class="bi bi-plus-circle" style="color: var(--fku-gold-soft);"></i> Tambah Ruangan
    </a>
</div>

<div class="admin-card fku-gold-accent-top p-4 mb-4">
    <h2 class="h4 font-editorial mb-3">Daftar Ruangan</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Ruangan</th>
                    <th>Kategori / Gedung</th>
                    <th>Kapasitas</th>
                    <th>Operasional &amp; Jeda</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rooms as $room)
                    <tr>
                        <td><span class="fku-pill fku-pill-gold">{{ $room->room_code }}</span></td>
                        <td>
                            <div class="fw-semibold">{{ $room->room_name }}</div>
                            <div class="text-muted" style="font-size:0.9rem;">
                                {{ $room->facilities->pluck('name')->implode(', ') }}
                            </div>
                        </td>
                        <td>
                            <div>{{ $room->category?->name }}</div>
                            <span class="text-muted" style="font-size:0.9rem;">{{ $room->building?->name }}</span>
                        </td>
                        <td><strong>{{ $room->capacity }}</strong> orang</td>
                        <td>
                            <div>{{ $room->operationalStartShort() }}–{{ $room->operationalEndShort() }} WIB</div>
                            <span class="text-muted" style="font-size:0.88rem;">Jeda: {{ $room->buffer_before_minutes }}m / {{ $room->buffer_after_minutes }}m</span>
                        </td>
                        <td>
                            <span class="fku-pill {{ $room->status === 'active' ? 'fku-pill-green' : ($room->status === 'maintenance' ? 'fku-pill-amber' : 'fku-pill-neutral') }}">
                                {{ ucfirst($room->status) }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('admin.rooms.edit', $room) }}" class="btn btn-fku-outline px-3" style="min-height:40px;font-size:0.92rem;">Ubah</a>
                                <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}" onsubmit="return confirm('Nonaktifkan ruangan ini (soft delete)?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger rounded-pill px-3" style="min-height:40px;font-size:0.92rem;">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data ruangan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        {{ $rooms->links('pagination::bootstrap-5') }}
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="fku-form-container p-4 h-100">
            <h2 class="h4 font-editorial mb-3">Gedung</h2>
            <form method="POST" action="{{ route('admin.buildings.store') }}" class="d-flex gap-2 mb-3">
                @csrf
                <input type="text" name="name" class="form-control" placeholder="Nama gedung baru" required>
                <button class="btn btn-fku px-3">Tambah</button>
            </form>
            <ul class="list-group list-group-flush">
                @foreach($buildings as $building)
                    <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2">
                        <span>{{ $building->name }} <span class="text-muted">({{ $building->rooms_count }})</span></span>
                        <form method="POST" action="{{ route('admin.buildings.toggle', $building) }}">
                            @csrf
                            <button class="btn btn-sm rounded-pill px-3 {{ $building->is_active ? 'btn-outline-success' : 'btn-outline-secondary' }}">
                                {{ $building->is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="fku-card-botanical p-4 h-100">
            <h2 class="h4 font-editorial mb-3">Kategori Ruangan</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="d-flex gap-2 mb-3">
                @csrf
                <input type="text" name="name" class="form-control" placeholder="Nama kategori baru" required>
                <button class="btn btn-fku px-3">Tambah</button>
            </form>
            <ul class="list-group list-group-flush">
                @foreach($categories as $category)
                    <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                        <span>{{ $category->name }}</span>
                        <span class="fku-pill fku-pill-gold">{{ $category->rooms_count }} ruang</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="fku-form-container p-4 h-100">
            <h2 class="h4 font-editorial mb-3">Fasilitas</h2>
            <form method="POST" action="{{ route('admin.facilities.store') }}" class="d-flex gap-2 mb-3">
                @csrf
                <input type="text" name="name" class="form-control" placeholder="Nama fasilitas baru" required>
                <button class="btn btn-fku px-3">Tambah</button>
            </form>
            <div class="d-flex flex-wrap gap-2">
                @foreach($facilities as $facility)
                    <span class="fku-pill fku-pill-neutral">{{ $facility->name }} ({{ $facility->rooms_count }})</span>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
