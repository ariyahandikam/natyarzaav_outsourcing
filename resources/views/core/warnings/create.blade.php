@extends('layouts.app')

@section('title', 'Terbitkan Surat Peringatan')
@section('page_title', 'Terbitkan Surat Peringatan (SP 1–3)')
@section('page_subtitle', 'Nomor surat resmi diterbitkan otomatis dengan masa berlaku standar 6 bulan')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card p-4">
            <form method="POST" action="{{ route('warnings.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="kbWarningUserTrigger">Pegawai / Mitra Driver <span class="text-danger">*</span></label>

                    @php
                        $initialUserId = (int) old('user_id', $selectedUserId);
                        $initialUser = $initialUserId ? $employees->firstWhere('id', $initialUserId) : null;
                    @endphp

                    {{-- Hidden select untuk validasi form & kompatibilitas submit --}}
                    <select name="user_id" id="kbWarningUserSelect" class="d-none" required>
                        <option value="">— Pilih Pegawai / Driver —</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected($initialUserId === $emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>

                    {{-- Searchable Dropdown --}}
                    <div class="position-relative" id="kbWarningUserPicker">
                        <button
                            type="button"
                            id="kbWarningUserTrigger"
                            class="form-select text-start d-flex align-items-center justify-content-between gap-2"
                            aria-haspopup="listbox"
                            aria-expanded="false"
                        >
                            <span id="kbWarningUserDisplay" class="text-truncate {{ $initialUser ? 'text-dark fw-medium' : 'text-muted' }}">
                                @if($initialUser)
                                    {{ $initialUser->name }} ({{ $initialUser->category?->name ?? '-' }}{{ $initialUser->identity_number ? ' · '.$initialUser->identity_number : '' }})
                                @else
                                    — Pilih atau cari nama, no. identitas, HP pegawai/driver —
                                @endif
                            </span>
                        </button>

                        <div
                            id="kbWarningUserMenu"
                            class="card shadow-sm position-absolute start-0 end-0 mt-1 d-none"
                            style="z-index: 1055; border-color: #cbd5e1;"
                        >
                            <div class="p-2 border-bottom bg-light">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                    <input
                                        type="search"
                                        id="kbWarningUserSearch"
                                        class="form-control border-start-0"
                                        placeholder="Ketik nama, username, no. identitas, atau HP..."
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                            <div id="kbWarningUserList" role="listbox" style="max-height: 260px; overflow-y: auto;">
                                @foreach($employees as $emp)
                                    @php
                                        $activeSp = $emp->highestActiveWarning();
                                        $searchHaystack = mb_strtolower(trim(($emp->name ?? '').' '.($emp->username ?? '').' '.($emp->identity_number ?? '').' '.($emp->phone ?? '').' '.($emp->category?->name ?? '')));
                                    @endphp
                                    <button
                                        type="button"
                                        role="option"
                                        class="w-100 text-start border-0 border-bottom bg-white px-3 py-2 d-flex align-items-center justify-content-between gap-2 kb-emp-option {{ $initialUserId === $emp->id ? 'bg-primary bg-opacity-10' : '' }}"
                                        data-id="{{ $emp->id }}"
                                        data-label="{{ $emp->name }} ({{ $emp->category?->name ?? '-' }}{{ $emp->identity_number ? ' · '.$emp->identity_number : '' }})"
                                        data-search="{{ $searchHaystack }}"
                                    >
                                        <div class="min-w-0">
                                            <div class="fw-semibold small text-dark text-truncate">{{ $emp->name }}</div>
                                            <div class="text-muted text-truncate" style="font-size: 0.75rem;">
                                                {{ $emp->category?->name ?? '-' }}
                                                @if($emp->identity_number) · <span class="font-monospace">{{ $emp->identity_number }}</span> @endif
                                                @if($emp->phone) · {{ $emp->phone }} @endif
                                            </div>
                                        </div>
                                        @if($activeSp)
                                            <span class="badge {{ $activeSp->levelBadgeClass() }} flex-shrink-0">{{ $activeSp->levelLabel() }}</span>
                                        @else
                                            <span class="badge bg-light text-muted border fw-normal flex-shrink-0">Bersih</span>
                                        @endif
                                    </button>
                                @endforeach
                                <div id="kbWarningUserEmpty" class="p-3 text-center text-muted small d-none">
                                    Pegawai / driver tidak ditemukan.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="kbWarningUserInfo" class="alert alert-info small py-2 d-none mb-3"></div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Tingkat Peringatan <span class="text-danger">*</span></label>
                        <select name="level" id="kbWarningLevelSelect" class="form-select" required>
                            <option value="1" @selected((int) old('level', 1) === 1)>SP 1 — Surat Peringatan Pertama</option>
                            <option value="2" @selected((int) old('level') === 2)>SP 2 — Surat Peringatan Kedua</option>
                            <option value="3" @selected((int) old('level') === 3)>SP 3 — Surat Peringatan Ketiga (Terakhir)</option>
                        </select>
                        <div class="form-text">Sistem otomatis menyarankan tingkat berikutnya, namun Anda tetap dapat memilih langsung SP 2/SP 3 untuk pelanggaran berat.</div>
                    </div>

                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Kategori Pelanggaran <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}" @selected(old('category', 'absensi') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Perihal / Ringkasan Pelanggaran <span class="text-danger">*</span></label>
                    <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" maxlength="180" required placeholder="Contoh: Tidak masuk kerja tanpa keterangan selama 2 hari berturut-turut">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Uraian Lengkap Pelanggaran &amp; Catatan Pembinaan <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Jelaskan kronologi pelanggaran, pasal/ketentuan yang dilanggar, serta perbaikan yang diharapkan...">{{ old('description') }}</textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Kejadian (Opsional)</label>
                        <input type="date" name="incident_date" class="form-control" value="{{ old('incident_date') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Terbit Surat <span class="text-danger">*</span></label>
                        <input type="date" name="issued_date" id="kbWarningIssuedDate" class="form-control" value="{{ old('issued_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Berlaku Hingga <span class="text-danger">*</span></label>
                        <input type="date" name="valid_until" id="kbWarningValidUntil" class="form-control" value="{{ old('valid_until', now()->addMonths(6)->toDateString()) }}" required>
                        <div class="form-text">Standar: 6 bulan dari tanggal terbit.</div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Lampiran Bukti Pendukung (Opsional — JPG, PNG, PDF maks. 4 MB)</label>
                    <input type="file" name="evidence" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-file-earmark-check me-1"></i> Terbitkan Surat Peringatan
                    </button>
                    <a href="{{ route('warnings.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kb-card p-4">
            <h2 class="h6 fw-semibold mb-3">Panduan Jenjang Peringatan</h2>
            <div class="small mb-3">
                <span class="badge bg-warning text-dark mb-1">SP 1 — Pertama</span>
                <p class="text-muted mb-0">Teguran tertulis awal atas pelanggaran ringan/kedisiplinan. Berlaku 6 bulan sejak diterbitkan.</p>
            </div>
            <div class="small mb-3">
                <span class="badge kb-badge-sp2 mb-1">SP 2 — Kedua</span>
                <p class="text-muted mb-0">Diberikan bila mengulangi pelanggaran selama SP 1 aktif, atau untuk pelanggaran tingkat sedang.</p>
            </div>
            <div class="small mb-0">
                <span class="badge bg-danger mb-1">SP 3 — Terakhir</span>
                <p class="text-muted mb-0">Peringatan terakhir sebelum tindakan Pemutusan Kontrak (PKWT) dan pencabutan sertifikat mitra.</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const meta = @json($employeeMeta);
        const userSelect = document.getElementById('kbWarningUserSelect');
        const levelSelect = document.getElementById('kbWarningLevelSelect');
        const infoBox = document.getElementById('kbWarningUserInfo');
        const issuedInput = document.getElementById('kbWarningIssuedDate');
        const validInput = document.getElementById('kbWarningValidUntil');
        const hasOldLevel = @json(old('level') !== null);

        const picker = document.getElementById('kbWarningUserPicker');
        const trigger = document.getElementById('kbWarningUserTrigger');
        const display = document.getElementById('kbWarningUserDisplay');
        const menu = document.getElementById('kbWarningUserMenu');
        const searchInput = document.getElementById('kbWarningUserSearch');
        const emptyEl = document.getElementById('kbWarningUserEmpty');
        const optionBtns = Array.from(document.querySelectorAll('#kbWarningUserList .kb-emp-option'));

        const openMenu = () => {
            menu?.classList.remove('d-none');
            trigger?.setAttribute('aria-expanded', 'true');
            window.setTimeout(() => searchInput?.focus(), 20);
        };

        const closeMenu = () => {
            menu?.classList.add('d-none');
            trigger?.setAttribute('aria-expanded', 'false');
        };

        const filterOptions = () => {
            const q = (searchInput?.value || '').trim().toLowerCase();
            let visible = 0;
            optionBtns.forEach((btn) => {
                const hay = btn.getAttribute('data-search') || '';
                const match = !q || hay.includes(q);
                btn.classList.toggle('d-none', !match);
                btn.classList.toggle('d-flex', match);
                if (match) visible += 1;
            });
            emptyEl?.classList.toggle('d-none', visible > 0);
        };

        trigger?.addEventListener('click', () => {
            if (menu?.classList.contains('d-none')) {
                openMenu();
            } else {
                closeMenu();
            }
        });

        searchInput?.addEventListener('input', filterOptions);

        searchInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeMenu();
                trigger?.focus();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const firstVisible = optionBtns.find((btn) => !btn.classList.contains('d-none'));
                if (firstVisible) firstVisible.click();
            }
        });

        optionBtns.forEach((btn) => {
            btn.addEventListener('mouseenter', () => btn.classList.add('bg-light'));
            btn.addEventListener('mouseleave', () => btn.classList.remove('bg-light'));
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id') || '';
                const label = btn.getAttribute('data-label') || '';
                if (userSelect) userSelect.value = id;
                if (display) {
                    display.textContent = label;
                    display.classList.remove('text-muted');
                    display.classList.add('text-dark', 'fw-medium');
                }
                optionBtns.forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('bg-primary', active);
                    b.classList.toggle('bg-opacity-10', active);
                });
                closeMenu();
                updateEmployeeHint(true);
            });
        });

        document.addEventListener('click', (e) => {
            if (picker && !picker.contains(e.target)) {
                closeMenu();
            }
        });

        // Pastikan validasi jika belum memilih pegawai saat submit
        userSelect?.closest('form')?.addEventListener('submit', (e) => {
            if (!userSelect.value) {
                e.preventDefault();
                openMenu();
                trigger?.classList.add('is-invalid');
            } else {
                trigger?.classList.remove('is-invalid');
            }
        });

        const updateEmployeeHint = (autoPickLevel) => {
            const id = userSelect?.value;
            const item = id ? meta[id] : null;

            if (!item || !infoBox) {
                infoBox?.classList.add('d-none');
                return;
            }

            infoBox.classList.remove('d-none');
            if (item.active_level) {
                infoBox.className = 'alert alert-warning small py-2 mb-3';
                infoBox.innerHTML =
                    `<strong>Status SP Aktif:</strong> ${item.name} saat ini sedang memiliki <strong>SP ${item.active_level}</strong> ` +
                    `(${item.active_number}, berlaku s/d ${item.active_valid_until}). ` +
                    `Disarankan menerbitkan <strong>SP ${item.recommended_level}</strong>.`;
            } else {
                infoBox.className = 'alert alert-info small py-2 mb-3';
                infoBox.innerHTML =
                    `<strong>Status SP Aktif:</strong> ${item.name} saat ini tidak memiliki SP aktif (Bersih). Disarankan menerbitkan <strong>SP 1</strong>.`;
            }

            if (autoPickLevel && levelSelect) {
                levelSelect.value = String(item.recommended_level || 1);
            }
        };

        userSelect?.addEventListener('change', () => updateEmployeeHint(true));
        if (userSelect?.value) {
            updateEmployeeHint(!hasOldLevel);
        }

        // Auto-hitung valid_until = issued_date + 6 bulan saat tanggal terbit diubah
        issuedInput?.addEventListener('change', () => {
            if (!issuedInput.value || !validInput) return;
            const d = new Date(issuedInput.value + 'T00:00:00');
            if (isNaN(d.getTime())) return;
            d.setMonth(d.getMonth() + 6);
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            validInput.value = `${y}-${m}-${day}`;
        });
    })();
</script>
@endpush
@endsection
