@extends('layouts.public')

@section('title', $appName ?? 'Sistem Peminjaman Ruangan FK Unsoed')

@section('content')
<section class="fku-hero p-4 p-md-5 mb-5">
    <div class="fku-hero-pattern"></div>
    <div class="row align-items-center g-4 g-lg-5 position-relative">
        <div class="col-lg-7">
            <span class="fku-pill mb-3" style="background: rgba(239, 227, 198, 0.16); color: var(--fku-gold-soft); border: 1px solid rgba(207, 168, 91, 0.45);">
                <i class="bi bi-stars"></i> Layanan Mandiri Tanpa Login &middot; Konfirmasi Otomatis
            </span>
            <h1 class="display-5 fw-bold mb-3" style="line-height: 1.15;">
                Peminjaman Ruangan<br>Fakultas Kedokteran Unsoed
            </h1>
            <p class="mb-4" style="font-size: 1.125rem; color: #e2ece5; max-width: 600px;">
                Diperuntukkan bagi dosen, pegawai, dan mahasiswa untuk memeriksa ketersediaan ruang kelas, laboratorium, ruang rapat, dan aula secara tenang, cepat, dan bebas bentrok.
            </p>
            <div class="d-flex flex-wrap gap-3">
                <a href="{{ route('bookings.create') }}" class="btn btn-fku-gold px-4">
                    <i class="bi bi-calendar-plus"></i> Pinjam Ruangan Sekarang
                </a>
                <a href="{{ route('calendar') }}" class="btn btn-lg-pill px-4" style="background: rgba(248, 244, 235, 0.12); color: #faf7f0; border: 1.5px solid rgba(207, 168, 91, 0.55);">
                    <i class="bi bi-calendar3"></i> Lihat Kalender Jadwal
                </a>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="fku-form-container p-4 text-dark">
                <h2 class="h4 font-editorial mb-1">Cari Slot Ruangan Kosong</h2>
                <p class="text-muted mb-3" style="font-size: 0.96rem;">Pilih tanggal dan jam penggunaan (WIB).</p>

                <form action="{{ route('rooms.index') }}" method="GET">
                    <input type="hidden" name="available_only" value="1">
                    <div class="mb-3">
                        <label for="quick_date" class="form-label">Tanggal Penggunaan</label>
                        <input type="date" id="quick_date" name="date" class="form-control"
                               min="{{ now('Asia/Jakarta')->format('Y-m-d') }}"
                               value="{{ now('Asia/Jakarta')->format('Y-m-d') }}" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="quick_start" class="form-label">Jam Mulai (WIB)</label>
                            @include('partials.time-select', ['id' => 'quick_start', 'name' => 'start_time', 'value' => '09:00', 'required' => true])
                        </div>
                        <div class="col-6">
                            <label for="quick_end" class="form-label">Jam Selesai (WIB)</label>
                            @include('partials.time-select', ['id' => 'quick_end', 'name' => 'end_time', 'value' => '11:00', 'required' => true])
                        </div>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-7">
                            <label for="quick_category" class="form-label">Kategori</label>
                            <select id="quick_category" name="category_id" class="form-select">
                                <option value="">Semua Kategori</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label for="quick_cap" class="form-label">Min. Peserta</label>
                            <input type="number" id="quick_cap" name="capacity_min" class="form-control" min="1" placeholder="cth: 20">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-fku w-100">
                        <i class="bi bi-search"></i> Cari Ruangan Tersedia
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div>
            <h2 class="h2 font-editorial mb-1">Kategori Ruangan Fakultas</h2>
            <p class="text-muted mb-0">Pilih kategori ruangan untuk melihat fasilitas dan jadwal kosong.</p>
        </div>
        <a href="{{ route('rooms.index') }}" class="btn btn-fku-outline px-4">
            Lihat Semua Ruangan <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="row g-3 g-lg-4 fku-stagger">
        @php
            $icons = [
                'ruang-kelas' => 'bi-easel2',
                'ruang-laboratorium' => 'bi-eyedropper',
                'ruang-rapat' => 'bi-people',
                'ruang-aula' => 'bi-mic',
            ];
        @endphp
        @foreach($categories as $category)
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="{{ route('rooms.index', ['category_id' => $category->id]) }}" class="text-decoration-none text-dark d-block h-100">
                    <div class="fku-card fku-card-hover fku-gold-accent-top p-4 h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="admin-stat-icon admin-stat-icon-gold">
                                <i class="bi {{ $icons[$category->slug] ?? 'bi-door-open' }}"></i>
                            </span>
                            <span class="fku-pill fku-pill-green">{{ $category->rooms_count }} ruang</span>
                        </div>
                        <h3 class="h5 mb-2">{{ $category->name }}</h3>
                        <p class="text-muted mb-0" style="font-size: 0.98rem;">{{ $category->description ?? 'Fasilitas akademik FK Unsoed.' }}</p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</section>

<section class="mb-5">
    <div class="fku-band-botanical p-4 p-md-5">
        <div class="mb-4">
            <h2 class="h2 font-editorial mb-1">Tiga Langkah Peminjaman Mandiri</h2>
            <p class="text-muted mb-0">Proses ringkas tanpa login dan langsung terkonfirmasi otomatis.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="fku-card p-4 h-100">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="fku-section-badge">1</span>
                        <h3 class="h5 mb-0">Pilih Jadwal &amp; Ruangan</h3>
                    </div>
                    <p class="text-muted mb-0" style="font-size: 0.98rem;">Pilih tanggal dan jam operasional ruangan yang tersedia pada kalender.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="fku-card p-4 h-100">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="fku-section-badge">2</span>
                        <h3 class="h5 mb-0">Lengkapi Data Peminjam</h3>
                    </div>
                    <p class="text-muted mb-0" style="font-size: 0.98rem;">Isi identitas Dosen, Pegawai, atau Mahasiswa beserta nama kegiatan dan jumlah peserta.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="fku-card p-4 h-100">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="fku-section-badge">3</span>
                        <h3 class="h5 mb-0">Simpan Kode &amp; Cetak Bukti</h3>
                    </div>
                    <p class="text-muted mb-0" style="font-size: 0.98rem;">Peminjaman langsung berstatus Terkonfirmasi. Simpan Kode Booking dan Token Verifikasi Anda.</p>
                </div>
            </div>
        </div>
    </div>
</section>

@if($featuredRooms->isNotEmpty())
<section>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div>
            <h2 class="h2 font-editorial mb-1">Ruangan Siap Dipinjam</h2>
            <p class="text-muted mb-0">Daftar ruangan aktif di lingkungan FK Universitas Jenderal Soedirman.</p>
        </div>
        <a href="{{ route('rooms.index') }}" class="btn btn-fku-outline px-4">Filter Lengkap</a>
    </div>

    <div class="row g-4">
        @foreach($featuredRooms as $room)
            <div class="col-md-6 col-lg-4">
                <div class="fku-card fku-card-hover fku-gold-accent-top overflow-hidden h-100 d-flex flex-column">
                    @if($room->photoUrl())
                        <div class="fku-room-thumb-wrap">
                            <img src="{{ $room->photoUrl() }}" alt="{{ $room->room_name }}" class="fku-room-thumb" loading="lazy">
                        </div>
                    @endif
                    <div class="p-4 p-xl-4 d-flex flex-column flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
                        <span class="fku-pill fku-pill-gold">{{ $room->room_code }}</span>
                        <span class="text-muted fw-semibold" style="font-size: 0.94rem;">{{ $room->category?->name }}</span>
                    </div>

                    <h3 class="h4 font-editorial mb-2" style="line-height: 1.3;">{{ $room->room_name }}</h3>
                    <p class="text-muted mb-3" style="font-size: 1rem; line-height: 1.5;">
                        <i class="bi bi-geo-alt me-1"></i>{{ $room->building?->name }}@if($room->floor) &middot; Lt. {{ $room->floor }}@endif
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
                    </div>

                    @if($room->facilities->isNotEmpty())
                        <p class="fku-facility-line mb-4">
                            <i class="bi bi-check2-circle"></i>
                            <span>{{ $room->facilities->take(3)->pluck('name')->implode(' · ') }}@if($room->facilities->count() > 3) &middot; +{{ $room->facilities->count() - 3 }} lainnya @endif</span>
                        </p>
                    @endif

                    <div class="mt-auto pt-1 d-grid gap-2">
                        <a href="{{ route('bookings.create', ['room_id' => $room->id]) }}" class="btn btn-fku">
                            <i class="bi bi-calendar-plus"></i> Pinjam Ruangan
                        </a>
                        <a href="{{ route('rooms.show', $room) }}" class="btn btn-fku-outline">
                            Lihat Jadwal &amp; Detail
                        </a>
                    </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif
@endsection
