@extends('layouts.admin')

@section('title', 'Hari Libur — Admin FK Unsoed')

@section('content')
<div class="mb-4">
    <h1 class="h2 font-editorial mb-1">Manajemen Hari Libur</h1>
    <p class="text-muted mb-0">Atur tanggal libur nasional atau agenda fakultas yang menutup akses peminjaman.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="fku-form-container p-4">
            <h2 class="h4 font-editorial mb-3">Tambah Hari Libur</h2>
            <form method="POST" action="{{ route('admin.holidays.store') }}" class="fku-form-section">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Tanggal Libur *</label>
                    <input type="date" name="holiday_date" class="form-control" value="{{ old('holiday_date') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Hari Libur *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Contoh: Libur Nasional" required>
                </div>
                <div class="fku-consent-box mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="closes_all_rooms" name="closes_all_rooms" value="1" checked>
                        <label class="form-check-label" for="closes_all_rooms">Tutup seluruh ruangan pada tanggal ini</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-fku w-100">Simpan Hari Libur</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card fku-gold-accent-top p-4">
            <h2 class="h4 font-editorial mb-3">Daftar Hari Libur</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr><th>Tanggal</th><th>Keterangan</th><th>Kebijakan</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($holidays as $holiday)
                            <tr>
                                <td class="fw-bold">{{ $holiday->holiday_date?->format('d/m/Y') }}</td>
                                <td>{{ $holiday->name }}</td>
                                <td>
                                    <span class="fku-pill {{ $holiday->closes_all_rooms ? 'fku-pill-red' : 'fku-pill-green' }}">
                                        {{ $holiday->closes_all_rooms ? 'Semua Ruangan Tutup' : 'Peminjaman Tetap Dibuka' }}
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}" onsubmit="return confirm('Hapus hari libur ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger rounded-pill px-3" style="min-height:40px;font-size:0.92rem;">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada hari libur terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                {{ $holidays->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>
@endsection
