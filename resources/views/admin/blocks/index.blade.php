@extends('layouts.admin')

@section('title', 'Blokir Jadwal Ruangan — Admin FK Unsoed')

@section('content')
<div class="mb-4">
    <h1 class="h2 font-editorial mb-1">Blokir Jadwal &amp; Maintenance Ruangan</h1>
    <p class="text-muted mb-0">Tutup slot waktu tertentu untuk perawatan atau agenda internal fakultas.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="fku-form-container p-4">
            <h2 class="h4 font-editorial mb-2">Tambah Blokir Ruangan</h2>
            <p class="text-muted mb-3" style="font-size:0.94rem;">Blokir ditolak apabila berbenturan dengan peminjaman aktif.</p>
            <form method="POST" action="{{ route('admin.blocks.store') }}" class="fku-form-section">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Ruangan *</label>
                    <select name="room_id" class="form-select" required>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>[{{ $room->room_code }}] {{ $room->room_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tanggal Blokir *</label>
                    <input type="date" name="block_date" class="form-control" min="{{ now('Asia/Jakarta')->format('Y-m-d') }}" value="{{ old('block_date', now('Asia/Jakarta')->format('Y-m-d')) }}" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label">Mulai (WIB) *</label>
                        @include('partials.time-select', ['name' => 'start_time', 'value' => old('start_time', '08:00'), 'required' => true])
                    </div>
                    <div class="col-6">
                        <label class="form-label">Selesai (WIB) *</label>
                        @include('partials.time-select', ['name' => 'end_time', 'value' => old('end_time', '12:00'), 'required' => true])
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Alasan Blokir *</label>
                    <input type="text" name="reason" class="form-control" value="{{ old('reason') }}" placeholder="Contoh: Pemeliharaan AC / Ujian Blok" required>
                </div>
                <button type="submit" class="btn btn-fku w-100">Simpan Blokir</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card fku-gold-accent-top p-4">
            <h2 class="h4 font-editorial mb-3">Daftar Blokir Jadwal</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Tanggal &amp; Jam</th>
                            <th>Ruangan</th>
                            <th>Alasan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($blocks as $block)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $block->block_date?->format('d/m/Y') }}</div>
                                    <span class="text-muted" style="font-size:0.9rem;">{{ $block->startTimeShort() }}–{{ $block->endTimeShort() }} WIB</span>
                                </td>
                                <td>{{ $block->room?->room_name }}</td>
                                <td>{{ $block->reason }}</td>
                                <td>
                                    <span class="fku-pill {{ $block->is_active ? 'fku-pill-red' : 'fku-pill-neutral' }}">
                                        {{ $block->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    @if($block->is_active)
                                        <form method="POST" action="{{ route('admin.blocks.deactivate', $block) }}">
                                            @csrf
                                            <button class="btn btn-fku-outline px-3" style="min-height:40px;font-size:0.92rem;">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada blokir jadwal.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                {{ $blocks->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>
@endsection
