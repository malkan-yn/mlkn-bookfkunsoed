@extends('layouts.admin')

@section('title', 'Audit Log — Admin FK Unsoed')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="h2 font-editorial mb-1">Audit Log Aktivitas</h1>
        <p class="text-muted mb-0">Catatan perubahan data ruangan, peminjaman, blokir, dan login admin.</p>
    </div>
    <form method="GET" action="{{ route('admin.activity_logs.index') }}" class="d-flex gap-2">
        <input type="text" name="action" class="form-control" value="{{ $actionFilter }}" placeholder="Filter aksi (cth: booking)">
        <button class="btn btn-fku px-4">Cari</button>
    </form>
</div>

<div class="admin-card fku-gold-accent-top p-4">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr><th>Waktu (WIB)</th><th>Admin</th><th>Aksi</th><th>Entitas</th><th>IP</th><th>Ringkasan</th></tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->admin?->username ?? 'Sistem/Publik' }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '-' }}</td>
                        <td>{{ $log->ip_address }}</td>
                        <td class="text-muted" style="max-width: 320px; word-break: break-word; font-size:0.9rem;">{{ json_encode($log->properties, JSON_UNESCAPED_UNICODE) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada log aktivitas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        {{ $logs->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
