@extends('layouts.app')

@section('title', 'Catat Kasus Kecelakaan')
@section('page_title', 'Catat Kasus Kecelakaan Baru (Kasuistis)')
@section('page_subtitle', 'Nomor kasus diterbitkan otomatis. Biaya kerusakan & pembiayaan dapat dilengkapi di halaman detail kasus.')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card p-4">
            <form method="POST" action="{{ route('kasuistis.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="kbAccUserTrigger">Driver / Pegawai Terlibat <span class="text-danger">*</span></label>
                    @php
                        $initialUserId = (int) old('user_id', $selectedUserId);
                        $initialUser = $initialUserId ? $employees->firstWhere('id', $initialUserId) : null;
                    @endphp
                    <select name="user_id" id="kbAccUserSelect" class="d-none" required>
                        <option value="">— Pilih Driver / Pegawai —</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected($initialUserId === $emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>

                    <div class="position-relative" id="kbAccUserPicker">
                        <button type="button" id="kbAccUserTrigger" class="form-select text-start d-flex align-items-center justify-content-between gap-2" aria-expanded="false">
                            <span id="kbAccUserDisplay" class="text-truncate {{ $initialUser ? 'text-dark fw-medium' : 'text-muted' }}">
                                @if($initialUser)
                                    {{ $initialUser->name }} ({{ $initialUser->category?->name ?? '-' }}{{ $initialUser->identity_number ? ' · '.$initialUser->identity_number : '' }})
                                @else
                                    — Pilih atau cari nama, no. identitas, HP driver —
                                @endif
                            </span>
                        </button>
                        <div id="kbAccUserMenu" class="card shadow-sm position-absolute start-0 end-0 mt-1 d-none" style="z-index: 1055; border-color: #cbd5e1;">
                            <div class="p-2 border-bottom bg-light">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                    <input type="search" id="kbAccUserSearch" class="form-control border-start-0" placeholder="Ketik nama, username, no. identitas, HP..." autocomplete="off">
                                </div>
                            </div>
                            <div id="kbAccUserList" style="max-height: 250px; overflow-y: auto;">
                                @foreach($employees as $emp)
                                    @php
                                        $jkkStat = $emp->bpjsEmploymentStatus();
                                        $searchHaystack = mb_strtolower(trim(($emp->name ?? '').' '.($emp->username ?? '').' '.($emp->identity_number ?? '').' '.($emp->phone ?? '')));
                                    @endphp
                                    <button
                                        type="button"
                                        class="w-100 text-start border-0 border-bottom bg-white px-3 py-2 d-flex align-items-center justify-content-between gap-2 kb-acc-emp-opt {{ $initialUserId === $emp->id ? 'bg-primary bg-opacity-10' : '' }}"
                                        data-id="{{ $emp->id }}"
                                        data-route="{{ $emp->profile?->route_info ?? '' }}"
                                        data-jkk="{{ $jkkStat }}"
                                        data-label="{{ $emp->name }} ({{ $emp->category?->name ?? '-' }}{{ $emp->identity_number ? ' · '.$emp->identity_number : '' }})"
                                        data-search="{{ $searchHaystack }}"
                                    >
                                        <div style="min-width: 0; flex: 1;">
                                            <div class="fw-semibold small text-dark text-truncate">{{ $emp->name }}</div>
                                            <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                                {{ $emp->category?->name ?? '-' }}
                                                @if($emp->identity_number) · <span class="font-monospace">{{ $emp->identity_number }}</span> @endif
                                                @if($emp->profile?->route_info) · {{ $emp->profile->route_info }} @endif
                                            </div>
                                        </div>
                                        <span class="badge {{ $jkkStat === 'registered' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} flex-shrink-0">
                                            JKK: {{ $jkkStat === 'registered' ? 'Terdaftar' : 'Belum' }}
                                        </span>
                                    </button>
                                @endforeach
                                <div id="kbAccUserEmpty" class="p-3 text-center text-muted small d-none">Driver tidak ditemukan.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Tanggal &amp; Jam Kejadian <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="incident_at" class="form-control" value="{{ old('incident_at', now()->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. Polisi / Kode Armada</label>
                        <input type="text" name="vehicle_plate" class="form-control" value="{{ old('vehicle_plate') }}" maxlength="40" placeholder="Contoh: D 1234 AB / Unit 08">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Trayek</label>
                        <input type="text" name="route_info" id="kbAccRouteInput" class="form-control" value="{{ old('route_info', $initialUser?->profile?->route_info) }}" maxlength="120" placeholder="Otomatis dari profil">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Lokasi Kejadian (TKP) <span class="text-danger">*</span></label>
                    <input type="text" name="location" class="form-control" value="{{ old('location') }}" maxlength="255" required placeholder="Contoh: Jl. Soekarno-Hatta dekat Simpang Buahbatu, Bandung">
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tingkat Keparahan <span class="text-danger">*</span></label>
                        <select name="severity" class="form-select" required>
                            @foreach(\App\Modules\Core\Models\AccidentCase::SEVERITY_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('severity', 'minor') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status Penanganan Awal <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach(\App\Modules\Core\Models\AccidentCase::STATUS_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('status', 'investigating') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Indikasi Pihak Bertanggung Jawab <span class="text-danger">*</span></label>
                        <select name="fault_party" class="form-select" required>
                            @foreach(\App\Modules\Core\Models\AccidentCase::FAULT_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('fault_party', 'investigating') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ringkasan Kejadian <span class="text-danger">*</span></label>
                    <input type="text" name="summary" class="form-control" value="{{ old('summary') }}" maxlength="200" required placeholder="Contoh: Senggolan dengan sepeda motor saat berpindah lajur">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kronologi Lengkap <span class="text-danger">*</span></label>
                    <textarea name="chronology" class="form-control" rows="4" required placeholder="Jelaskan urutan kejadian, kondisi lalu lintas/cuaca, serta tindakan pertama di lapangan...">{{ old('chronology') }}</textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Kerusakan Armada / Materi</label>
                    <textarea name="damage_description" class="form-control" rows="2" placeholder="Contoh: Bumper depan penyok, lampu sein kanan pecah, spion patah">{{ old('damage_description') }}</textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Informasi Korban Luka (jika ada)</label>
                        <input type="text" name="injury_info" class="form-control" value="{{ old('injury_info') }}" maxlength="255" placeholder="Kosongkan jika tidak ada korban luka">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nomor Laporan Polisi (Opsional)</label>
                        <input type="text" name="police_report_number" class="form-control" value="{{ old('police_report_number') }}" maxlength="80" placeholder="Jika ditangani kepolisian">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Identitas &amp; Kontak Pihak Ketiga (Opsional)</label>
                    <textarea name="third_party_info" class="form-control" rows="2" placeholder="Nama pemilik kendaraan lain, no. HP, no. polisi, tuntutan ganti rugi...">{{ old('third_party_info') }}</textarea>
                </div>

                <div class="border rounded p-3 bg-light mb-3">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="kbJkkSwitch" name="bpjs_jkk_claimed" value="1" @checked(old('bpjs_jkk_claimed'))>
                        <label class="form-check-label small fw-semibold" for="kbJkkSwitch">Ajukan / Terkait Klaim BPJS Ketenagakerjaan (JKK)</label>
                    </div>
                    <input type="text" name="bpjs_jkk_note" class="form-control form-control-sm" value="{{ old('bpjs_jkk_note') }}" maxlength="255" placeholder="Catatan klaim JKK, nama RS rujukan, atau nomor laporan kecelakaan kerja (opsional)">
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Foto Bukti TKP / Kerusakan (Opsional — JPG, PNG, PDF maks. 5 MB)</label>
                    <input type="file" name="evidence_photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    <div class="form-text">Berkas disimpan terenkripsi. Foto kamera HP otomatis dioptimalkan.</div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-save me-1"></i> Simpan Kasus &amp; Lanjut Input Biaya
                    </button>
                    <a href="{{ route('kasuistis.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kb-card p-4">
            <h3 class="h6 fw-semibold mb-2"><i class="bi bi-info-circle text-primary me-1"></i>Alur Penanganan Kasuistis</h3>
            <ol class="small text-muted ps-3 mb-0">
                <li class="mb-2"><strong>Catat Kejadian:</strong> Rekam driver, waktu, lokasi, armada, kronologi, serta foto TKP.</li>
                <li class="mb-2"><strong>Input Rincian Biaya:</strong> Tambahkan item biaya bengkel, ganti rugi pihak ketiga, medis, atau derek beserta nota.</li>
                <li class="mb-2"><strong>Tetapkan Pembiayaan / Talangan:</strong> Pilih skema (Ditanggung Perusahaan, Ditalangi Perusahaan, Asuransi/JKK, Driver, atau Gabungan).</li>
                <li><strong>Pantau Cicilan Talangan:</strong> Catat setiap potong gaji / pembayaran hingga status talangan otomatis menjadi <strong>Lunas</strong>.</li>
            </ol>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const picker = document.getElementById('kbAccUserPicker');
    const trigger = document.getElementById('kbAccUserTrigger');
    const display = document.getElementById('kbAccUserDisplay');
    const menu = document.getElementById('kbAccUserMenu');
    const search = document.getElementById('kbAccUserSearch');
    const select = document.getElementById('kbAccUserSelect');
    const routeInput = document.getElementById('kbAccRouteInput');
    const options = Array.from(document.querySelectorAll('.kb-acc-emp-opt'));
    const emptyEl = document.getElementById('kbAccUserEmpty');

    const closeMenu = () => {
        menu?.classList.add('d-none');
        trigger?.setAttribute('aria-expanded', 'false');
    };

    trigger?.addEventListener('click', () => {
        const isOpen = !menu.classList.contains('d-none');
        if (isOpen) {
            closeMenu();
        } else {
            menu.classList.remove('d-none');
            trigger.setAttribute('aria-expanded', 'true');
            setTimeout(() => search?.focus(), 30);
        }
    });

    search?.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase();
        let visible = 0;
        options.forEach((btn) => {
            const match = !q || (btn.dataset.search || '').includes(q);
            btn.classList.toggle('d-none', !match);
            if (match) visible++;
        });
        emptyEl?.classList.toggle('d-none', visible > 0);
    });

    options.forEach((btn) => {
        btn.addEventListener('click', () => {
            select.value = btn.dataset.id;
            display.textContent = btn.dataset.label;
            display.classList.remove('text-muted');
            display.classList.add('text-dark', 'fw-medium');
            options.forEach((o) => o.classList.remove('bg-primary', 'bg-opacity-10'));
            btn.classList.add('bg-primary', 'bg-opacity-10');
            if (routeInput && !routeInput.value && btn.dataset.route) {
                routeInput.value = btn.dataset.route;
            }
            closeMenu();
        });
    });

    document.addEventListener('click', (e) => {
        if (picker && !picker.contains(e.target)) closeMenu();
    });
})();
</script>
@endpush
@endsection
