@extends('layouts.app')

@section('title', 'Registrasi Wajah & Persetujuan Biometrik')
@section('page_title', 'Registrasi Wajah')
@section('page_subtitle', 'Persetujuan pemrosesan data biometrik dan pendaftaran template wajah berbasis server')

@section('content')
<div class="row g-3 justify-content-center">
    <div class="col-lg-8">
        {{-- Status profil wajah saat ini --}}
        @if($latestProfile)
            <div class="kb-card p-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small">
                    <strong>Status Registrasi Wajah Anda:</strong>
                    <span class="badge ms-1 {{ $latestProfile->status === 'approved' ? 'bg-success' : ($latestProfile->status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                        {{ strtoupper($latestProfile->status) }}
                    </span>
                    <div class="text-muted mt-1">Diperbarui {{ $latestProfile->updated_at->format('d/m/Y H:i') }}</div>
                </div>
                <a href="{{ route('attendance.face.poc') }}" class="btn btn-sm btn-outline-secondary">Uji Kamera &amp; Face PoC</a>
            </div>
        @endif

        {{-- Tahap 1: Persetujuan Pemrosesan Data Biometrik (UU PDP) --}}
        <div class="kb-card p-4 mb-3">
            <h2 class="h6 fw-bold mb-2">1. Pemberitahuan &amp; Persetujuan Pemrosesan Data Biometrik ({{ $noticeVersion }})</h2>
            <div class="bg-light border rounded p-3 small mb-3">
                <p class="mb-2"><strong>Tujuan:</strong> Data wajah digunakan khusus untuk verifikasi kehadiran (absensi) pada sistem internal PT Natyarzaav (Natyarzaav Outsourcing).</p>
                <p class="mb-2"><strong>Data yang diproses:</strong> Template numerik (embedding) wajah terenkripsi, satu foto referensi untuk verifikasi Admin, foto bukti saat absensi, serta koordinat GPS hanya pada saat Anda menekan tombol absensi.</p>
                <p class="mb-2"><strong>Keamanan &amp; Hak Akses:</strong> Template biometrik dienkripsi di server menggunakan kunci khusus terpisah dan hanya dapat diakses oleh sistem serta Admin berwenang (setiap akses tercatat di Audit Log).</p>
                <p class="mb-0"><strong>Hak Pemilik Data:</strong> Anda berhak mencabut persetujuan dan meminta penghapusan template serta foto referensi wajah kapan saja melalui halaman ini.</p>
            </div>

            @if($activeConsent)
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Persetujuan aktif tercatat pada {{ $activeConsent->consented_at->format('d/m/Y H:i') }} WIB.</span>
                    <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#withdrawBox">Cabut Persetujuan &amp; Hapus Data Wajah</button>
                </div>
                <div class="collapse mt-3" id="withdrawBox">
                    <form method="POST" action="{{ route('attendance.face.withdraw-consent') }}" class="border border-danger rounded p-3 bg-danger bg-opacity-10" onsubmit="return confirm('Cabut persetujuan dan hapus template wajah Anda?')">
                        @csrf
                        <label class="form-label small fw-semibold text-danger">Alasan Pencabutan *</label>
                        <input type="text" name="reason" class="form-control form-control-sm mb-2" required placeholder="Alasan pencabutan persetujuan...">
                        <button type="submit" class="btn btn-sm btn-danger">Konfirmasi Cabut Persetujuan</button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('attendance.face.consent') }}">
                    @csrf
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="agree_biometric" value="1" id="agreeBio" required>
                        <label class="form-check-label small" for="agreeBio">
                            Saya telah membaca pemberitahuan di atas dan menyetujui pemrosesan data biometrik wajah untuk keperluan absensi PT Natyarzaav.
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Setujui &amp; Lanjutkan ke Registrasi Wajah</button>
                </form>
            @endif
        </div>

        {{-- Tahap 2: Pengambilan Sampel Wajah 4 Arah (Lurus -> Kiri -> Kanan -> Atas/Bawah) --}}
        <div class="kb-card p-3 p-sm-4 {{ $activeConsent ? '' : 'opacity-50' }}">
            <h2 class="h6 fw-bold mb-1">2. Pendaftaran Wajah 4 Arah</h2>
            <p class="small text-muted mb-3">
                Posisikan wajah di dalam oval, pencahayaan cukup (tanpa masker/kacamata gelap), lalu ikuti aba-aba 4 arah di layar kamera: <strong>Lurus → Kiri → Kanan → Atas/Bawah</strong> (cukup gerakkan sedikit ±15–25°).
            </p>

            {{-- Indikator 4 langkah registrasi --}}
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
                Tekan <strong>Buka Kamera</strong> untuk memulai pendaftaran wajah 4 arah.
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

            <canvas id="enrollCanvas" class="d-none" width="640" height="480"></canvas>

            <div class="d-grid d-sm-flex gap-2 justify-content-center">
                <button type="button" id="btnStartEnroll" class="btn btn-primary" @disabled(! $activeConsent)>
                    <i class="bi bi-camera-video me-1"></i> Buka Kamera
                </button>
                <button type="button" id="btnSubmitEnroll" class="btn btn-success btn-lg d-none" disabled>
                    <i class="bi bi-person-bounding-box me-1"></i> Mulai Rekam 4 Arah Wajah
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const statusBox = document.getElementById('enrollStatus');
    const btnStart = document.getElementById('btnStartEnroll');
    const btnSubmit = document.getElementById('btnSubmitEnroll');
    const video = document.getElementById('enrollVideo');
    const canvas = document.getElementById('enrollCanvas');
    const guideBanner = document.getElementById('enrollGuideBanner');
    const stepCountdownBadge = document.getElementById('enrollStepCountdown');
    const stepCountdownNum = document.getElementById('enrollStepCountdownNum');
    const progressWrap = document.getElementById('enrollProgressWrap');
    const progressBar = document.getElementById('enrollProgressBar');
    const stepLabelEl = document.getElementById('enrollStepLabel');
    const stepTimerBadge = document.getElementById('enrollStepTimerBadge');
    const stepPills = Array.from(document.querySelectorAll('[data-step-pill]'));

    let challenge = null;
    let stream = null;

    const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

    const setStatus = (type, html) => {
        statusBox.className = `alert alert-${type} py-2 px-3 small mb-3`;
        statusBox.innerHTML = html;
    };

    const setGuide = (text, bgClass = 'bg-primary') => {
        guideBanner.className = `position-absolute bottom-0 start-50 translate-middle-x mb-2 px-3 py-2 rounded-pill ${bgClass} bg-opacity-75 text-white small fw-bold text-center`;
        guideBanner.innerHTML = text;
    };

    const hideGuide = () => {
        guideBanner.classList.add('d-none');
        stepCountdownBadge.classList.add('d-none');
    };

    /**
     * Jalankan hitung mundur visual per gerakan (mis. 3 detik) dengan progress bar halus,
     * opsional callback pada midpoint (untuk mengambil frame tambahan di tahap lurus).
     */
    const runTimedPose = async ({ stepIndex, label, statusHtml, guideHtml, guideBg = 'bg-primary', durationMs = 3000, onMidpoint = null }) => {
        highlightStep(stepIndex);
        setStatus('info', statusHtml);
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

    const snapFrame = () => {
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/jpeg', 0.8);
    };

    const requestChallenge = async () => {
        const res = await fetch('{{ route('attendance.face.enroll-challenge') }}', {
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

    const openCameraIfNeeded = async () => {
        if (stream) return;
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
            audio: false,
        });
        video.srcObject = stream;
    };

    btnStart?.addEventListener('click', async () => {
        btnStart.disabled = true;
        setStatus('info', '<span class="spinner-border spinner-border-sm me-2"></span>Menyiapkan kamera...');
        try {
            await requestChallenge();
            await openCameraIfNeeded();

            highlightStep(-1);
            btnStart.classList.add('d-none');
            btnSubmit.classList.remove('d-none');
            btnSubmit.disabled = false;
            setStatus('primary', 'Kamera siap. Posisikan wajah di dalam oval, lalu tekan <strong>Mulai Rekam 4 Arah Wajah</strong> (masing-masing 3 detik per gerakan).');
        } catch (err) {
            setStatus('danger', err.message || 'Tidak dapat mengakses kamera.');
            btnStart.disabled = false;
        }
    });

    btnSubmit?.addEventListener('click', async () => {
        btnSubmit.disabled = true;
        progressWrap.classList.remove('d-none');

        try {
            if (!challenge) {
                await requestChallenge();
            }

            const frames = [];

            // Tahap 1/4: Hadap lurus ke kamera (3 detik, ambil 2 frame frontal)
            await runTimedPose({
                stepIndex: 0,
                label: 'Tahap 1/4 · Hadap Lurus',
                statusHtml: '<strong>Tahap 1/4:</strong> Hadap lurus ke kamera dengan ekspresi netral dan tahan sampai hitungan selesai...',
                guideHtml: '<i class="bi bi-person-bounding-box me-1"></i>1/4 · HADAP LURUS',
                durationMs: 3000,
                onMidpoint: () => frames.push(snapFrame()),
            });
            frames.push(snapFrame());
            await flashCaptured('Hadap lurus');

            // Tahap 2/4: Toleh sedikit ke kiri (3 detik)
            await runTimedPose({
                stepIndex: 1,
                label: 'Tahap 2/4 · Toleh Sedikit ke Kiri',
                statusHtml: '<strong>Tahap 2/4:</strong> Tolehkan kepala <strong>sedikit ke KIRI</strong> dan tahan sampai hitungan selesai...',
                guideHtml: '<i class="bi bi-arrow-left-circle-fill me-1"></i>2/4 · TOLEH SEDIKIT KE KIRI',
                durationMs: 3000,
            });
            frames.push(snapFrame());
            await flashCaptured('Arah kiri');

            // Tahap 3/4: Toleh sedikit ke kanan (3 detik)
            await runTimedPose({
                stepIndex: 2,
                label: 'Tahap 3/4 · Toleh Sedikit ke Kanan',
                statusHtml: '<strong>Tahap 3/4:</strong> Sekarang tolehkan kepala <strong>sedikit ke KANAN</strong> dan tahan sampai hitungan selesai...',
                guideHtml: '<i class="bi bi-arrow-right-circle-fill me-1"></i>3/4 · TOLEH SEDIKIT KE KANAN',
                durationMs: 3000,
            });
            frames.push(snapFrame());
            await flashCaptured('Arah kanan');

            // Tahap 4/4: Angkat / anggukkan kepala sedikit (3 detik)
            await runTimedPose({
                stepIndex: 3,
                label: 'Tahap 4/4 · Angkat / Angguk Kepala',
                statusHtml: '<strong>Tahap 4/4:</strong> Angkat atau anggukkan kepala <strong>sedikit ke ATAS / BAWAH</strong> dan tahan sebentar...',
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
            setStatus('info', '<span class="spinner-border spinner-border-sm me-2"></span>Memproses 4 arah wajah di server...');

            const res = await fetch('{{ route('attendance.face.enroll.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ challenge_id: challenge.id, frames }),
            });
            const data = await res.json();
            challenge = null;

            if (data.ok) {
                setStatus('success', `<strong>Berhasil!</strong> ${data.message}`);
                setTimeout(() => window.location.reload(), 1500);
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
});
</script>
@endpush
