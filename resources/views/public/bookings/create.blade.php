@extends('layouts.public')

@section('title', 'Formulir Pinjam Ruangan — FK Unsoed')

@section('content')
<div class="mb-4">
    <h1 class="display-6 font-editorial mb-1">Formulir Peminjaman Ruangan</h1>
    <p class="text-muted mb-0">Tanpa perlu login. Jadwal yang kosong akan langsung terkonfirmasi otomatis.</p>
</div>

@if($errors->any())
    <div class="alert alert-danger shadow-sm rounded-4 p-4 mb-4" role="alert">
        <div class="fw-bold mb-2"><i class="bi bi-exclamation-triangle-fill me-2"></i>Mohon periksa kembali data berikut:</div>
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="fku-form-container p-3 p-md-4 p-lg-5">
    <form method="POST" action="{{ route('bookings.store') }}" id="publicBookingForm" class="d-flex flex-column gap-4">
        @csrf
        <div style="position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden;" aria-hidden="true">
            <label for="website">Website</label>
            <input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">
        </div>

        {{-- Bagian 1: Identitas Peminjam --}}
        <section class="fku-form-section">
            <div class="d-flex align-items-center gap-3 pb-3 mb-4 border-bottom">
                <span class="fku-section-badge">1</span>
                <div>
                    <h2 class="h4 font-editorial mb-0">Identitas Peminjam</h2>
                    <small class="text-muted">Digunakan untuk pencatatan resmi dan penerbitan bukti peminjaman.</small>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="borrower_name" class="form-label">Nama Lengkap Peminjam *</label>
                    <input type="text" id="borrower_name" name="borrower_name"
                           class="form-control @error('borrower_name') is-invalid @enderror"
                           value="{{ old('borrower_name') }}" required maxlength="150"
                           placeholder="Contoh: dr. Budi Santoso / Ahmad Pratama">
                    @error('borrower_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="borrower_type" class="form-label">Status Peminjam *</label>
                    <select id="borrower_type" name="borrower_type" class="form-select @error('borrower_type') is-invalid @enderror" required>
                        <option value="">-- Pilih Status --</option>
                        <option value="lecturer" @selected(old('borrower_type') === 'lecturer')>Dosen</option>
                        <option value="employee" @selected(old('borrower_type') === 'employee')>Pegawai / Tendik</option>
                        <option value="student" @selected(old('borrower_type') === 'student')>Mahasiswa</option>
                    </select>
                    @error('borrower_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="identity_number" class="form-label">NIP / NIM / ID Pegawai *</label>
                    <input type="text" id="identity_number" name="identity_number"
                           class="form-control @error('identity_number') is-invalid @enderror"
                           value="{{ old('identity_number') }}" required maxlength="50"
                           placeholder="Contoh: 1980xxxx atau G1A021001">
                    @error('identity_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="unit_name" class="form-label">Program Studi / Unit Kerja *</label>
                    <input type="text" id="unit_name" name="unit_name"
                           class="form-control @error('unit_name') is-invalid @enderror"
                           value="{{ old('unit_name') }}" required maxlength="150"
                           placeholder="Contoh: Pendidikan Dokter / Bagian Akademik">
                    @error('unit_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="phone" class="form-label">Nomor WhatsApp / Telepon Aktif *</label>
                    <input type="text" id="phone" name="phone"
                           class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone') }}" required maxlength="25" placeholder="08xxxxxxxxxx">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label for="email" class="form-label">Email (Opsional, untuk salinan bukti)</label>
                    <input type="email" id="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" maxlength="150" placeholder="nama@unsoed.ac.id">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </section>

        {{-- Bagian 2: Ruangan, Tanggal & Pemilih Slot Waktu Interaktif --}}
        <section class="fku-form-section">
            <div class="d-flex align-items-center gap-3 pb-3 mb-4 border-bottom">
                <span class="fku-section-badge">2</span>
                <div>
                    <h2 class="h4 font-editorial mb-0">Pilihan Ruangan &amp; Slot Waktu (WIB)</h2>
                    <small class="text-muted">Pilih ruangan dan tanggal untuk melihat slot waktu yang tersedia secara langsung.</small>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-5">
                    <label for="filter_cat_select" class="form-label">Filter Kategori Ruangan</label>
                    <select id="filter_cat_select" class="form-select">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-7">
                    <label for="room_id" class="form-label">Pilih Ruangan *</label>
                    <select id="room_id" name="room_id" class="form-select @error('room_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Ruangan --</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}"
                                    data-category="{{ $room->category_id }}"
                                    data-capacity="{{ $room->capacity }}"
                                    data-hours="{{ $room->operationalStartShort() }}–{{ $room->operationalEndShort() }}"
                                    @selected((string) old('room_id', $prefill['room_id']) === (string) $room->id)>
                                [{{ $room->room_code }}] {{ $room->room_name }} — Kap. {{ $room->capacity }} ({{ $room->category?->name }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text fw-semibold mt-1" id="roomInfoHint"></div>
                    @error('room_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label for="booking_date" class="form-label">Tanggal Penggunaan *</label>
                    <input type="date" id="booking_date" name="booking_date"
                           class="form-control @error('booking_date') is-invalid @enderror"
                           min="{{ now('Asia/Jakarta')->format('Y-m-d') }}"
                           value="{{ old('booking_date', $prefill['booking_date']) }}" required>
                    @error('booking_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-6 col-md-4">
                    <label for="start_time" class="form-label">Jam Mulai (24 Jam WIB) *</label>
                    @include('partials.time-select', [
                        'id' => 'start_time',
                        'name' => 'start_time',
                        'class' => 'form-select ' . ($errors->has('start_time') ? 'is-invalid' : ''),
                        'value' => old('start_time', $prefill['start_time']),
                        'required' => true,
                    ])
                    @error('start_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-6 col-md-4">
                    <label for="end_time" class="form-label">Jam Selesai (24 Jam WIB) *</label>
                    @include('partials.time-select', [
                        'id' => 'end_time',
                        'name' => 'end_time',
                        'class' => 'form-select ' . ($errors->has('end_time') ? 'is-invalid' : ''),
                        'value' => old('end_time', $prefill['end_time']),
                        'required' => true,
                    ])
                    @error('end_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Visual Time-Slot Selector --}}
            <div class="p-3 p-md-4 rounded-4 mb-3" style="background: var(--fku-cream); border: 1px solid var(--fku-line);">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <div class="fw-bold" style="color: var(--fku-forest-deep);">Pemilih Slot Waktu Cepat (Opsional)</div>
                        <small class="text-muted">Klik salah satu slot tersedia untuk mengisi jam mulai &amp; selesai otomatis, atau atur jam manual di atas.</small>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mb-3" style="font-size: 0.85rem;">
                    <span class="fku-pill fku-pill-green"><i class="bi bi-check-circle"></i> Tersedia</span>
                    <span class="fku-pill" style="background: var(--fku-forest); color: var(--fku-parchment); border: 1.5px solid var(--fku-gold-bright);"><i class="bi bi-check2-all text-warning"></i> Dipilih</span>
                    <span class="fku-pill fku-pill-gold"><i class="bi bi-patch-check-fill"></i> Disetujui / Terpakai</span>
                    <span class="fku-pill fku-pill-amber"><i class="bi bi-hourglass-split"></i> Menunggu / Jeda Buffer</span>
                    <span class="fku-pill fku-pill-neutral"><i class="bi bi-lock"></i> Tidak Tersedia</span>
                </div>

                <div id="interactiveSlotGrid" class="row g-2">
                    <div class="col-12 text-muted small py-2">
                        Pilih <strong>Ruangan</strong> dan <strong>Tanggal</strong> terlebih dahulu untuk memuat daftar slot waktu.
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">
                <button type="button" id="checkAvailabilityBtn" class="btn btn-fku-outline px-4">
                    <i class="bi bi-check2-circle"></i> Periksa Ketersediaan Slot Ini
                </button>
                <span id="availabilityStatus" class="fw-semibold"></span>
            </div>
        </section>

        {{-- Bagian 3: Detail Kegiatan --}}
        <section class="fku-form-section">
            <div class="d-flex align-items-center gap-3 pb-3 mb-4 border-bottom">
                <span class="fku-section-badge">3</span>
                <div>
                    <h2 class="h4 font-editorial mb-0">Detail Kegiatan &amp; Persetujuan</h2>
                    <small class="text-muted">Pastikan jumlah peserta tidak melebihi kapasitas ruangan.</small>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="activity_name" class="form-label">Nama Kegiatan *</label>
                    <input type="text" id="activity_name" name="activity_name"
                           class="form-control @error('activity_name') is-invalid @enderror"
                           value="{{ old('activity_name') }}" required maxlength="200"
                           placeholder="Contoh: Kuliah Pakar / Diskusi Tutorial">
                    @error('activity_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-3">
                    <label for="participant_count" class="form-label">Jumlah Peserta *</label>
                    <input type="number" id="participant_count" name="participant_count"
                           class="form-control @error('participant_count') is-invalid @enderror"
                           value="{{ old('participant_count', 10) }}" required min="1">
                    @error('participant_count') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-3">
                    <label for="responsible_person" class="form-label">Penanggung Jawab *</label>
                    <input type="text" id="responsible_person" name="responsible_person"
                           class="form-control @error('responsible_person') is-invalid @enderror"
                           value="{{ old('responsible_person') }}" required maxlength="150"
                           placeholder="Nama PJ kegiatan">
                    @error('responsible_person') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <label for="activity_description" class="form-label">Keterangan / Keperluan Tambahan</label>
                    <textarea id="activity_description" name="activity_description"
                              class="form-control @error('activity_description') is-invalid @enderror"
                              rows="3" maxlength="5000"
                              placeholder="Tuliskan catatan kebutuhan fasilitas atau ringkasan kegiatan">{{ old('activity_description') }}</textarea>
                    @error('activity_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12 pt-2">
                    <div class="fku-consent-box">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms_accepted" name="terms_accepted" value="1" @checked(old('terms_accepted')) required>
                            <label class="form-check-label" for="terms_accepted">
                                Saya menyetujui <a href="{{ route('guide') }}" target="_blank" class="fw-bold" style="color: var(--fku-forest);">ketentuan penggunaan ruangan FK Unsoed</a> serta bertanggung jawab atas ketertiban dan kebersihan ruangan.
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-2">
            <a href="{{ route('rooms.index') }}" class="btn btn-fku-outline px-4">
                <i class="bi bi-arrow-left"></i> Kembali ke Daftar Ruangan
            </a>
            <button type="submit" class="btn btn-fku px-5">
                <i class="bi bi-check-circle" style="color: var(--fku-gold-soft);"></i> Konfirmasi &amp; Pinjam Ruangan
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const catSelect = document.getElementById('filter_cat_select');
    const roomSelect = document.getElementById('room_id');
    const dateInput = document.getElementById('booking_date');
    const startInput = document.getElementById('start_time');
    const endInput = document.getElementById('end_time');
    const hint = document.getElementById('roomInfoHint');
    const slotGrid = document.getElementById('interactiveSlotGrid');
    const checkBtn = document.getElementById('checkAvailabilityBtn');
    const statusEl = document.getElementById('availabilityStatus');

    function updateHint() {
        const opt = roomSelect.options[roomSelect.selectedIndex];
        if (opt && opt.value) {
            hint.textContent = `Kapasitas maksimal: ${opt.dataset.capacity} orang | Jam operasional: ${opt.dataset.hours} WIB`;
        } else {
            hint.textContent = '';
        }
    }

    function renderSlots(slots) {
        if (!slots || !slots.length) {
            slotGrid.innerHTML = '<div class="col-12 text-muted small">Tidak ada slot tersedia untuk tanggal ini.</div>';
            return;
        }

        const currentStart = startInput.value;
        const currentEnd = endInput.value;

        slotGrid.innerHTML = '';
        slots.forEach(slot => {
            const col = document.createElement('div');
            col.className = 'col-6 col-sm-4 col-md-3';

            const isSelected = slot.status === 'available' && currentStart === slot.start && currentEnd === slot.end;
            const btn = document.createElement('button');
            btn.type = 'button';

            if (slot.status === 'available') {
                btn.className = 'slot-card ' + (isSelected ? 'slot-card-selected' : 'slot-card-available');
                btn.innerHTML = `<span>${slot.start}–${slot.end}</span><small><i class="bi ${isSelected ? 'bi-check2-all' : 'bi-check-circle'} me-1"></i>${isSelected ? 'Dipilih' : 'Tersedia'}</small>`;
                btn.addEventListener('click', () => {
                    [ [startInput, slot.start], [endInput, slot.end] ].forEach(([sel, val]) => {
                        if (!Array.from(sel.options).some(o => o.value === val)) {
                            const opt = document.createElement('option');
                            opt.value = val;
                            opt.textContent = val;
                            sel.appendChild(opt);
                        }
                        sel.value = val;
                    });
                    renderSlots(slots);
                    checkBtn.click();
                });
            } else if (slot.status === 'approved') {
                btn.className = 'slot-card slot-card-approved';
                btn.disabled = true;
                btn.innerHTML = `<span>${slot.start}–${slot.end}</span><small><i class="bi bi-patch-check-fill me-1"></i>Disetujui</small>`;
            } else if (slot.status === 'pending') {
                btn.className = 'slot-card slot-card-pending';
                btn.disabled = true;
                btn.innerHTML = `<span>${slot.start}–${slot.end}</span><small><i class="bi bi-hourglass-split me-1"></i>Jeda Buffer</small>`;
            } else {
                btn.className = 'slot-card slot-card-unavailable';
                btn.disabled = true;
                btn.innerHTML = `<span>${slot.start}–${slot.end}</span><small><i class="bi bi-lock me-1"></i>Tidak Tersedia</small>`;
            }

            col.appendChild(btn);
            slotGrid.appendChild(col);
        });
    }

    function loadSlots() {
        const roomId = roomSelect.value;
        const date = dateInput.value;
        if (!roomId || !date) {
            slotGrid.innerHTML = '<div class="col-12 text-muted small py-2">Pilih <strong>Ruangan</strong> dan <strong>Tanggal</strong> terlebih dahulu untuk memuat daftar slot waktu.</div>';
            return;
        }

        slotGrid.innerHTML = '<div class="col-12 text-muted small py-2">Memuat slot waktu ruangan...</div>';
        fetch(`{{ url('/api/v1/public/rooms') }}/${roomId}/slots?date=${encodeURIComponent(date)}`)
            .then(r => r.json())
            .then(body => renderSlots(body.data?.slots || []))
            .catch(() => {
                slotGrid.innerHTML = '<div class="col-12 text-danger small py-2">Gagal memuat daftar slot.</div>';
            });
    }

    catSelect.addEventListener('change', function () {
        const cat = this.value;
        Array.from(roomSelect.options).forEach(opt => {
            if (!opt.value) return;
            opt.hidden = cat !== '' && opt.dataset.category !== cat;
        });
        if (roomSelect.selectedOptions[0] && roomSelect.selectedOptions[0].hidden) {
            roomSelect.value = '';
        }
        updateHint();
        loadSlots();
    });

    roomSelect.addEventListener('change', () => {
        updateHint();
        loadSlots();
    });
    dateInput.addEventListener('change', loadSlots);

    updateHint();
    loadSlots();

    checkBtn.addEventListener('click', function () {
        const roomId = roomSelect.value;
        const date = dateInput.value;
        const start = startInput.value;
        const end = endInput.value;
        const participants = document.getElementById('participant_count').value;

        if (!roomId || !date || !start || !end) {
            statusEl.className = 'fku-pill fku-pill-amber';
            statusEl.textContent = 'Mohon pilih ruangan, tanggal, dan jam mulai/selesai terlebih dahulu.';
            return;
        }

        statusEl.className = 'text-muted fw-semibold';
        statusEl.textContent = 'Sedang memeriksa ketersediaan...';

        const params = new URLSearchParams({
            date,
            start_time: start,
            end_time: end,
            participant_count: participants || ''
        });

        fetch(`{{ url('/api/v1/public/rooms') }}/${roomId}/availability?` + params.toString())
            .then(async res => ({ ok: res.ok, body: await res.json() }))
            .then(({ ok, body }) => {
                if (ok && body.data && body.data.available) {
                    statusEl.className = 'fku-pill fku-pill-green';
                    statusEl.textContent = '✓ Jadwal tersedia dan siap dipinjam.';
                } else {
                    const msg = body.data?.reason || body.message || 'Slot tidak tersedia.';
                    statusEl.className = 'fku-pill fku-pill-red';
                    statusEl.textContent = '✗ ' + msg;
                }
            })
            .catch(() => {
                statusEl.className = 'fku-pill fku-pill-red';
                statusEl.textContent = 'Gagal memeriksa ketersediaan. Silakan coba lagi.';
            });
    });
});
</script>
@endpush
