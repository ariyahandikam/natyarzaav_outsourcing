@extends('layouts.app')

@section('title', 'Registrasi Wajah Driver oleh Admin')
@section('page_title', 'Registrasi Wajah Driver (Di Kantor)')
@section('page_subtitle', 'Daftarkan wajah driver secara tatap muka menggunakan webcam laptop atau kamera HP Admin')

@section('content')
<div class="row g-3 justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
            <a href="{{ $selectedUser && $selectedUser->isDriver() ? route('drivers.show', $selectedUser) : route('attendance.face.index') }}" class="btn btn-sm btn-outline-secondary">
                &larr; Kembali
            </a>
            @if(! ($faceHealth['online'] ?? false))
                <span class="badge bg-danger">Face Service OFFLINE — {{ $faceHealth['message'] ?? 'Periksa layanan wajah' }}</span>
            @endif
        </div>

        {{-- 1. Pilih Driver --}}
        <div class="kb-card p-3 p-sm-4 mb-3">
            <h2 class="h6 fw-bold mb-2">1. Pilih Driver / Pegawai</h2>
            <div class="position-relative" id="kbAdminFaceUserPicker">
                <button type="button" id="kbAdminFaceUserTrigger" class="form-select text-start d-flex align-items-center justify-content-between gap-2" aria-expanded="false">
                    <span id="kbAdminFaceUserDisplay" class="text-truncate {{ $selectedUser ? 'text-dark fw-medium' : 'text-muted' }}">
                        @if($selectedUser)
                            {{ $selectedUser->name }} ({{ $selectedUser->category?->name ?? '-' }}{{ $selectedUser->identity_number ? ' · '.$selectedUser->identity_number : '' }})
                        @else
                            — Pilih atau cari nama, username, no. identitas driver —
                        @endif
                    </span>
                </button>
                <div id="kbAdminFaceUserMenu" class="card shadow-sm position-absolute start-0 end-0 mt-1 d-none" style="z-index: 1055; border-color: #cbd5e1;">
                    <div class="p-2 border-bottom bg-light">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="search" id="kbAdminFaceUserSearch" class="form-control border-start-0" placeholder="Ketik nama, username, no. identitas, atau HP..." autocomplete="off">
                        </div>
                    </div>
                    <div style="max-height: 250px; overflow-y: auto;">
                        @foreach($employees as $emp)
                            @php
                                $empLatestFace = $emp->faceProfiles->first();
                                $empFaceStatus = $emp->approvedFaceProfile ? 'approved' : ($empLatestFace?->status ?? 'none');
                                $empSearch = mb_strtolower(trim(($emp->name ?? '').' '.($emp->username ?? '').' '.($emp->identity_number ?? '').' '.($emp->phone ?? '')));
                            @endphp
                            <a
                                href="{{ route('attendance.face.admin.enroll', ['user_id' => $emp->id]) }}"
                                class="d-flex align-items-center justify-content-between gap-2 px-3 py-2 border-bottom text-decoration-none text-dark kb-af-emp-opt {{ $selectedUserId === $emp->id ? 'bg-primary bg-opacity-10' : 'bg-white' }}"
                                data-search="{{ $empSearch }}"
                            >
                                <div style="min-width: 0; flex: 1;">
                                    <div class="fw-semibold small text-truncate">{{ $emp->name }}</div>
                                    <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                        {{ $emp->category?->name ?? '-' }}
                                        @if($emp->identity_number) · <span class="font-monospace">{{ $emp->identity_number }}</span> @endif
                                        @if($emp->phone) · {{ $emp->phone }} @endif
                                    </div>
                                </div>
                                @if($empFaceStatus === 'approved')
                                    <span class="badge bg-success-subtle text-success flex-shrink-0">Wajah Aktif</span>
                                @elseif($empFaceStatus === 'pending')
                                    <span class="badge bg-warning-subtle text-warning-emphasis flex-shrink-0">Menunggu</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary flex-shrink-0">Belum Daftar</span>
                                @endif
                            </a>
                        @endforeach
                        <div id="kbAdminFaceUserEmpty" class="p-3 text-center text-muted small d-none">Driver tidak ditemukan.</div>
                    </div>
                </div>
            </div>

            @if($selectedUser)
                @php $latestFace = $selectedUser->faceProfiles->first(); @endphp
                <div class="mt-3 p-3 rounded border bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small">
                        <div class="fw-bold text-dark">{{ $selectedUser->name }}</div>
                        <div class="text-muted">
                            {{ $selectedUser->username }}
                            @if($selectedUser->identity_number) · <span class="font-monospace">{{ $selectedUser->identity_number }}</span> @endif
                            @if($selectedUser->phone) · {{ $selectedUser->phone }} @endif
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        @if($selectedUser->approvedFaceProfile)
                            <span class="badge bg-success">Wajah Aktif (Akan Diganti Jika Direkam Ulang)</span>
                        @elseif($latestFace?->status === 'pending')
                            <span class="badge bg-warning text-dark">Ada Pengajuan Pending</span>
                        @else
                            <span class="badge bg-secondary">Belum Terdaftar</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        @if($selectedUser)
            {{-- 2. Konfirmasi Persetujuan Biometrik & Opsi Auto-Approve --}}
            <div class="kb-card p-3 p-sm-4 mb-3">
                <h2 class="h6 fw-bold mb-2">2. Konfirmasi Kehadiran &amp; Persetujuan Biometrik ({{ $noticeVersion }})</h2>
                <div class="small text-muted mb-3">
                    Pastikan driver hadir langsung di depan Anda. Data wajah disimpan terenkripsi khusus untuk verifikasi absensi PT Natyarzaav, dan tetap melewati pengecekan duplikasi wajah lintas akun.
                </div>

                @if($selectedConsent)
                    <div class="alert alert-success py-2 px-3 small mb-3">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        Persetujuan biometrik driver sudah tercatat pada <strong>{{ $selectedConsent->consented_at->format('d/m/Y H:i') }} WIB</strong>.
                    </div>
                @endif

                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="kbAdminConfirmConsent" value="1" @checked((bool) $selectedConsent)>
                    <label class="form-check-label small fw-medium" for="kbAdminConfirmConsent">
                        Saya menyatakan <strong>{{ $selectedUser->name }}</strong> hadir langsung di hadapan saya dan menyetujui pemrosesan data biometrik wajah untuk absensi.
                    </label>
                </div>

                <div class="form-check form-switch mt-2 pt-2 border-top">
                    <input class="form-check-input" type="checkbox" role="switch" id="kbAdminAutoApprove" value="1" checked>
                    <label class="form-check-label small" for="kbAdminAutoApprove">
                        <strong>Langsung Aktifkan (APPROVED)</strong> — driver langsung bisa absen tanpa antre persetujuan ulang
                        <span class="text-muted d-block" style="font-size: 0.74rem;">Jika sistem mendeteksi indikasi duplikat wajah dengan akun lain, profil tetap ditahan sebagai PENDING untuk verifikasi khusus.</span>
                    </label>
                </div>
            </div>

            {{-- 3. Pengambilan Sampel Wajah 4 Arah --}}
            <div class="kb-card p-3 p-sm-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">3. Rekam Wajah 4 Arah ({{ $selectedUser->name }})</h2>
                        <div class="small text-muted">Arahkan kamera ke wajah driver di dalam oval, pencahayaan cukup, lalu ikuti 4 aba-aba gerakan.</div>
                    </div>
                    <button type="button" id="kbSwitchCamBtn" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-camera-reverse me-1"></i> <span id="kbSwitchCamLabel">Pakai Kamera Belakang</span>
                    </button>
                </div>

                <div class="row g-2 text-center small mb-3" id="enrollStepsBar">
                    <div class="col-3">
                        <div class="border rounded py-2 px-1 bg-light text-muted h-100 d-flex flex-column align-items-center justify-content-center" data-step-pill="0">
                            <div style="font-size: 0.64rem; opacity: 0.78; line-height: 1.15;">Tahap 1</div>
                            <div class="fw-semibold text-nowrap" style="font-size: 0.7rem; line-height: 1.25;">Lurus</div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="border rounded py-2 px-1 bg-light text-muted h-100 d-flex flex-column align-items-center justify-content-center" data-step-pill="1">
                            <div style="font-size: 0.64rem; opacity: 0.78; line-height: 1.15;">Tahap 2</div>
                            <div class="fw-semibold text-nowrap" style="font-size: 0.7rem; line-height: 1.25;">Kiri</div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="border rounded py-2 px-1 bg-light text-muted h-100 d-flex flex-column align-items-center justify-content-center" data-step-pill="2">
                            <div style="font-size: 0.64rem; opacity: 0.78; line-height: 1.15;">Tahap 3</div>
                            <div class="fw-semibold text-nowrap" style="font-size: 0.7rem; line-height: 1.25;">Kanan</div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="border rounded py-2 px-1 bg-light text-muted h-100 d-flex flex-column align-items-center justify-content-center" data-step-pill="3">
                            <div style="font-size: 0.64rem; opacity: 0.78; line-height: 1.15;">Tahap 4</div>
                            <div class="fw-semibold text-nowrap" style="font-size: 0.7rem; line-height: 1.25;">Atas/Bawah</div>
                        </div>
                    </div>
                </div>

                <div id="enrollStatus" class="alert alert-light border py-2 px-3 small mb-3">
                    Centang konfirmasi persetujuan di atas, lalu tekan <strong>Buka Kamera</strong>.
                </div>

                <div class="kb-camera-stage mb-2 position-relative">
                    <video id="enrollVideo" autoplay playsinline muted></video>
                    <div class="kb-face-oval" id="enrollFaceOval"></div>
                    <div id="enrollStepCountdown" class="position-absolute top-0 end-0 m-2 px-3 py-1 rounded-pill bg-dark bg-opacity-75 text-white fw-bold d-none" style="z-index: 6; font-size: 1.05rem; min-width: 68px; text-align: center;">
                        <i class="bi bi-stopwatch me-1"></i><span id="enrollStepCountdownNum">3</span>s
                    </div>
                    <div id="enrollGuideBanner" class="position-absolute bottom-0 start-50 translate-middle-x mb-2 px-3 py-2 rounded-pill bg-dark bg-opacity-75 text-white small fw-bold text-center d-none" style="z-index: 5; max-width: 94%;"></div>
                </div>

                <div id="enrollProgressWrap" class="mb-3 d-none">
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="fw-semibold text-primary" id="enrollStepLabel">Menyiapkan...</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="enrollStepTimerBadge">3 detik</span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="enrollProgressBar" role="progressbar" style="width: 0%; transition: width 0.1s linear;"></div>
                    </div>
                </div>

                <canvas id="enrollCanvas" width="640" height="480" class="d-none"></canvas>

                <div class="d-flex justify-content-center flex-wrap gap-2 mt-3">
                    <button type="button" id="btnStartEnroll" class="btn btn-primary">
                        <i class="bi bi-camera-video me-1"></i> Buka Kamera
                    </button>
                    <button type="button" id="btnSubmitEnroll" class="btn btn-success d-none" disabled>
                        <i class="bi bi-person-check me-1"></i> Mulai Rekam 4 Arah Wajah
                    </button>
                    <button type="button" id="btnStopCamera" class="btn btn-outline-secondary d-none">
                        <i class="bi bi-camera-video-off me-1"></i> Tutup Kamera
                    </button>
                </div>
            </div>
        @else
            <div class="kb-card p-5 text-center text-muted">
                <i class="bi bi-person-bounding-box fs-1 text-primary opacity-75 d-block mb-2"></i>
                <div class="fw-semibold text-dark">Pilih Driver Terlebih Dahulu</div>
                <div class="small mt-1">Pilih nama driver pada kolom di atas untuk membuka kamera registrasi wajah.</div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Searchable driver picker
    const picker = document.getElementById('kbAdminFaceUserPicker');
    const trigger = document.getElementById('kbAdminFaceUserTrigger');
    const menu = document.getElementById('kbAdminFaceUserMenu');
    const search = document.getElementById('kbAdminFaceUserSearch');
    const options = Array.from(document.querySelectorAll('.kb-af-emp-opt'));
    const emptyEl = document.getElementById('kbAdminFaceUserEmpty');

    const closeMenu = () => {
        menu?.classList.add('d-none');
        trigger?.setAttribute('aria-expanded', 'false');
    };

    trigger?.addEventListener('click', () => {
        const isOpen = !menu.classList.contains('d-none');
        if (isOpen) closeMenu();
        else {
            menu.classList.remove('d-none');
            trigger.setAttribute('aria-expanded', 'true');
            setTimeout(() => search?.focus(), 30);
        }
    });

    search?.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase();
        let visible = 0;
        options.forEach((el) => {
            const match = !q || (el.dataset.search || '').includes(q);
            el.classList.toggle('d-none', !match);
            if (match) visible++;
        });
        emptyEl?.classList.toggle('d-none', visible > 0);
    });

    document.addEventListener('click', (e) => {
        if (picker && !picker.contains(e.target)) closeMenu();
    });

    @if($selectedUser)
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const challengeUrl = '{{ route('attendance.face.admin.challenge', $selectedUser) }}';
    const storeUrl = '{{ route('attendance.face.admin.store', $selectedUser) }}';

    const confirmConsentCb = document.getElementById('kbAdminConfirmConsent');
    const autoApproveCb = document.getElementById('kbAdminAutoApprove');
    const switchCamBtn = document.getElementById('kbSwitchCamBtn');
    const switchCamLabel = document.getElementById('kbSwitchCamLabel');

    const video = document.getElementById('enrollVideo');
    const canvas = document.getElementById('enrollCanvas');
    const statusEl = document.getElementById('enrollStatus');
    const guideBanner = document.getElementById('enrollGuideBanner');
    const stepCountdownBadge = document.getElementById('enrollStepCountdown');
    const stepCountdownNum = document.getElementById('enrollStepCountdownNum');
    const progressWrap = document.getElementById('enrollProgressWrap');
    const progressBar = document.getElementById('enrollProgressBar');
    const stepLabelEl = document.getElementById('enrollStepLabel');
    const stepTimerBadge = document.getElementById('enrollStepTimerBadge');
    const stepPills = document.querySelectorAll('[data-step-pill]');
    const btnStart = document.getElementById('btnStartEnroll');
    const btnSubmit = document.getElementById('btnSubmitEnroll');
    const btnStop = document.getElementById('btnStopCamera');

    // Default kamera belakang jika perangkat sentuh (HP), depan jika laptop
    let facingMode = window.matchMedia('(pointer: coarse)').matches ? 'environment' : 'user';
    let stream = null;
    let challenge = null;

    const updateSwitchCamUI = () => {
        if (!switchCamLabel) return;
        switchCamLabel.textContent = facingMode === 'environment' ? 'Pakai Kamera Depan' : 'Pakai Kamera Belakang';
        if (video) {
            video.style.transform = facingMode === 'user' ? 'scaleX(-1)' : 'none';
        }
    };
    updateSwitchCamUI();

    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    const setStatus = (type, html) => {
        statusEl.className = `alert alert-${type} py-2 px-3 small mb-3`;
        statusEl.innerHTML = html;
    };

    const setGuide = (html, bgClass = 'bg-primary') => {
        guideBanner.className = `position-absolute bottom-0 start-50 translate-middle-x mb-2 px-3 py-2 rounded-pill ${bgClass} text-white small fw-bold text-center shadow`;
        guideBanner.innerHTML = html;
    };

    const hideGuide = () => {
        guideBanner.classList.add('d-none');
        stepCountdownBadge.classList.add('d-none');
    };

    const highlightStep = (activeIdx) => {
        const base = 'rounded py-2 px-1 h-100 d-flex flex-column align-items-center justify-content-center';
        stepPills.forEach((pill, i) => {
            if (activeIdx < 0) {
                pill.className = 'border bg-light text-muted ' + base;
            } else if (i < activeIdx) {
                pill.className = 'border border-success bg-success-subtle text-success ' + base;
            } else if (i === activeIdx) {
                pill.className = 'border border-primary bg-primary text-white ' + base;
            } else {
                pill.className = 'border bg-light text-muted ' + base;
            }
        });
    };

    const stopCamera = () => {
        if (stream) {
            stream.getTracks().forEach((t) => t.stop());
            stream = null;
        }
        if (video) video.srcObject = null;
        btnStart.classList.remove('d-none');
        btnStart.disabled = false;
        btnSubmit.classList.add('d-none');
        btnStop.classList.add('d-none');
    };

    const openCamera = async (forceRestart = false) => {
        if (stream && !forceRestart) return;
        if (stream) {
            stream.getTracks().forEach((t) => t.stop());
            stream = null;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: facingMode }, width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false,
            });
        } catch {
            // Fallback jika perangkat hanya punya 1 kamera (misal webcam laptop)
            stream = await navigator.mediaDevices.getUserMedia({
                video: { width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false,
            });
        }
        video.srcObject = stream;
        updateSwitchCamUI();
    };

    switchCamBtn?.addEventListener('click', async () => {
        facingMode = facingMode === 'environment' ? 'user' : 'environment';
        updateSwitchCamUI();
        if (stream) {
            try {
                await openCamera(true);
            } catch (err) {
                setStatus('warning', 'Tidak dapat beralih kamera: ' + (err.message || 'kamera tidak tersedia.'));
            }
        }
    });

    btnStop?.addEventListener('click', () => {
        stopCamera();
        hideGuide();
        progressWrap.classList.add('d-none');
        setStatus('light', 'Kamera ditutup. Tekan <strong>Buka Kamera</strong> jika ingin memulai kembali.');
    });

    const snapFrame = () => {
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/jpeg', 0.8);
    };

    const requestChallenge = async () => {
        const res = await fetch(challengeUrl, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        });
        const data = await res.json();
        if (!data.ok || !data.challenge) {
            throw new Error(data.message || 'Gagal meminta sesi registrasi wajah.');
        }
        challenge = data.challenge;
        return challenge;
    };

    const runTimedPose = async ({ stepIndex, label, statusHtml, guideHtml, guideBg = 'bg-primary', durationMs = 3000, onMidpoint = null }) => {
        highlightStep(stepIndex);
        setStatus('primary', statusHtml);
        setGuide(guideHtml, guideBg);
        stepCountdownBadge.classList.remove('d-none');
        stepLabelEl.textContent = label;
        progressBar.className = 'progress-bar progress-bar-striped progress-bar-animated bg-primary';
        progressBar.style.width = '0%';

        const started = Date.now();
        let midCalled = false;

        while (true) {
            const elapsed = Date.now() - started;
            const remainingMs = Math.max(0, durationMs - elapsed);
            const secLeft = Math.max(1, Math.ceil(remainingMs / 1000));
            const pct = Math.min(100, Math.round((elapsed / durationMs) * 100));

            stepCountdownNum.textContent = String(secLeft);
            stepTimerBadge.textContent = `Sisa ${secLeft} detik`;
            progressBar.style.width = `${pct}%`;

            if (onMidpoint && !midCalled && elapsed >= durationMs * 0.65) {
                midCalled = true;
                onMidpoint();
            }
            if (elapsed >= durationMs) break;
            await sleep(100);
        }
        progressBar.style.width = '100%';
    };

    const flashCaptured = async (label) => {
        stepCountdownBadge.classList.add('d-none');
        setGuide(`<i class="bi bi-check-circle-fill me-1"></i>${label} terekam!`, 'bg-success');
        progressBar.className = 'progress-bar bg-success';
        stepTimerBadge.textContent = 'Terekam ✓';
        await sleep(500);
    };

    btnStart?.addEventListener('click', async () => {
        if (!confirmConsentCb?.checked) {
            setStatus('warning', 'Centang <strong>konfirmasi kehadiran &amp; persetujuan biometrik driver</strong> terlebih dahulu.');
            confirmConsentCb?.focus();
            return;
        }
        btnStart.disabled = true;
        setStatus('info', '<span class="spinner-border spinner-border-sm me-2"></span>Menyiapkan kamera...');
        try {
            await requestChallenge();
            await openCamera();
            highlightStep(-1);
            btnStart.classList.add('d-none');
            btnSubmit.classList.remove('d-none');
            btnSubmit.disabled = false;
            btnStop.classList.remove('d-none');
            setStatus('primary', 'Kamera siap. Posisikan wajah driver di dalam oval, lalu tekan <strong>Mulai Rekam 4 Arah Wajah</strong>.');
        } catch (err) {
            setStatus('danger', err.message || 'Tidak dapat mengakses kamera.');
            btnStart.disabled = false;
        }
    });

    btnSubmit?.addEventListener('click', async () => {
        if (!confirmConsentCb?.checked) {
            setStatus('warning', 'Centang konfirmasi persetujuan biometrik driver terlebih dahulu.');
            return;
        }
        btnSubmit.disabled = true;
        progressWrap.classList.remove('d-none');

        try {
            if (!challenge) {
                await requestChallenge();
            }

            const frames = [];

            await runTimedPose({
                stepIndex: 0,
                label: 'Tahap 1/4 · Hadap Lurus',
                statusHtml: '<strong>Tahap 1/4:</strong> Minta driver menghadap lurus ke kamera dengan ekspresi netral...',
                guideHtml: '<i class="bi bi-person-bounding-box me-1"></i>1/4 · HADAP LURUS',
                durationMs: 3000,
                onMidpoint: () => frames.push(snapFrame()),
            });
            frames.push(snapFrame());
            await flashCaptured('Hadap lurus');

            await runTimedPose({
                stepIndex: 1,
                label: 'Tahap 2/4 · Toleh Sedikit ke Kiri',
                statusHtml: '<strong>Tahap 2/4:</strong> Minta driver menoleh <strong>sedikit ke KIRI</strong>...',
                guideHtml: '<i class="bi bi-arrow-left-circle-fill me-1"></i>2/4 · TOLEH SEDIKIT KE KIRI',
                durationMs: 3000,
            });
            frames.push(snapFrame());
            await flashCaptured('Arah kiri');

            await runTimedPose({
                stepIndex: 2,
                label: 'Tahap 3/4 · Toleh Sedikit ke Kanan',
                statusHtml: '<strong>Tahap 3/4:</strong> Minta driver menoleh <strong>sedikit ke KANAN</strong>...',
                guideHtml: '<i class="bi bi-arrow-right-circle-fill me-1"></i>3/4 · TOLEH SEDIKIT KE KANAN',
                durationMs: 3000,
            });
            frames.push(snapFrame());
            await flashCaptured('Arah kanan');

            await runTimedPose({
                stepIndex: 3,
                label: 'Tahap 4/4 · Angkat / Angguk Kepala',
                statusHtml: '<strong>Tahap 4/4:</strong> Minta driver mengangkat/menganggukkan kepala <strong>sedikit ke ATAS / BAWAH</strong>...',
                guideHtml: '<i class="bi bi-arrow-down-up me-1"></i>4/4 · ANGGUK / ATAS-BAWAH',
                guideBg: 'bg-success',
                durationMs: 3000,
            });
            frames.push(snapFrame());
            await flashCaptured('Atas/Bawah');

            highlightStep(4);
            hideGuide();
            stepLabelEl.textContent = 'Memproses di server...';
            stepTimerBadge.textContent = 'Mohon tunggu';
            progressBar.className = 'progress-bar progress-bar-striped progress-bar-animated bg-success';
            progressBar.style.width = '100%';
            setStatus('info', '<span class="spinner-border spinner-border-sm me-2"></span>Memproses 4 arah wajah &amp; cek duplikasi di server...');

            const res = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    challenge_id: challenge.id,
                    frames,
                    confirm_driver_consent: confirmConsentCb.checked ? 1 : 0,
                    auto_approve: autoApproveCb?.checked ? 1 : 0,
                }),
            });
            const data = await res.json();
            challenge = null;

            if (data.ok) {
                stopCamera();
                const alertType = data.duplicate_review_required ? 'warning' : 'success';
                setStatus(alertType, `<strong>${data.duplicate_review_required ? 'Perhatian Duplikat:' : 'Berhasil!'}</strong> ${data.message}`);
                setTimeout(() => {
                    window.location.href = data.redirect_url || '{{ route('attendance.face.index') }}';
                }, 1800);
            } else {
                highlightStep(-1);
                progressWrap.classList.add('d-none');
                setStatus('danger', `<strong>Gagal:</strong> ${data.message || 'Registrasi wajah belum berhasil. Silakan coba lagi.'}`);
                btnSubmit.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i> Coba Ulang Rekam 4 Arah';
                btnSubmit.disabled = false;
            }
        } catch (err) {
            challenge = null;
            hideGuide();
            highlightStep(-1);
            progressWrap.classList.add('d-none');
            setStatus('danger', err.message || 'Terjadi kesalahan saat mengirim data wajah.');
            btnSubmit.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i> Coba Ulang Rekam 4 Arah';
            btnSubmit.disabled = false;
        }
    });

    window.addEventListener('beforeunload', stopCamera);
    @endif
})();
</script>
@endpush
