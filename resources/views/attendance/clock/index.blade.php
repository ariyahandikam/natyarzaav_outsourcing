@extends('layouts.app')

@section('title', 'Absensi Driver')
@section('page_title', 'Absensi')
@section('page_subtitle', 'Cek lokasi lalu foto wajah')

@section('content')
@php
    $ce = $statusInfo['contract_eligibility'] ?? null;
    $hasContractIssue = $ce && (! ($ce['eligible'] ?? true) || in_array($ce['status'] ?? '', ['grace_period', 'expiring_soon'], true));
    $todaySch = ! empty($statusInfo['schedule']) ? $statusInfo['schedule']->todaySummary() : null;

    $lockReason = null;
    if ($statusInfo['action'] === 'blocked') {
        $lockReason = $statusInfo['message'] ?? 'Absensi diblokir sesuai status kontrak kerja Anda.';
    } elseif ($statusInfo['action'] === 'on_leave') {
        $lockReason = $statusInfo['message'] ?? 'Anda sedang Izin/Sakit/Cuti yang disetujui hari ini.';
    } elseif (! ($faceHealth['online'] ?? false)) {
        $lockReason = 'Layanan verifikasi wajah sedang tidak aktif. Hubungi Admin PT Natyarzaav.';
    } elseif (! $user->approvedFaceProfile) {
        $lockReason = 'Data wajah Anda belum terdaftar atau belum disetujui Admin.';
    } elseif ($activeLocations->isEmpty()) {
        $lockReason = 'Lokasi tugas belum ditugaskan untuk akun Anda. Hubungi Admin.';
    } elseif ($statusInfo['action'] === 'waiting_checkin') {
        $lockReason = 'Absen Masuk baru dibuka pukul ' . ($statusInfo['opens_at']?->format('H:i') ?? '-') . ' WIB.';
    } elseif ($statusInfo['action'] === 'waiting_checkout') {
        $lockReason = 'Absen Pulang dibuka pukul ' . ($statusInfo['opens_at']?->format('H:i') ?? '-') . ' WIB. Jika darurat (mogok/sakit), hubungi Admin.';
    } elseif ($statusInfo['action'] === 'completed') {
        $lockReason = 'Absensi Anda hari ini sudah selesai.';
    }
@endphp

<div class="row g-3 justify-content-center">
    <div class="col-lg-6">
        {{-- Kartu Ringkas Status Driver --}}
        <div class="kb-card p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <div class="fw-bold">{{ $user->name }}</div>
                    <div class="small text-muted">
                        @if($activeLocations->isNotEmpty())
                            <i class="bi bi-geo-alt-fill text-primary"></i>
                            {{ $activeLocations->first()->location?->name }}
                            @if($activeLocations->count() > 1) +{{ $activeLocations->count() - 1 }} lokasi @endif
                        @else
                            <span class="text-danger"><i class="bi bi-geo-alt"></i> Belum ada lokasi tugas</span>
                        @endif

                        @if($todaySch && $todaySch['is_working_day'])
                            · <i class="bi bi-clock"></i> {{ $todaySch['start_time'] }}–{{ $todaySch['end_time'] ?? '-' }}
                        @elseif($todaySch && ! $todaySch['is_working_day'])
                            · <span class="text-success">Hari Libur</span>
                        @endif
                    </div>
                </div>
                <div>
                    @if($statusInfo['action'] === 'check_in')
                        <span class="badge bg-primary">Masuk</span>
                    @elseif($statusInfo['action'] === 'waiting_checkin')
                        <span class="badge bg-secondary">Belum Buka</span>
                    @elseif($statusInfo['action'] === 'check_out')
                        <span class="badge bg-warning text-dark">Pulang</span>
                    @elseif($statusInfo['action'] === 'waiting_checkout')
                        <span class="badge bg-info text-dark">Tunggu Pulang</span>
                    @elseif($statusInfo['action'] === 'blocked')
                        <span class="badge bg-danger">Terkunci</span>
                    @else
                        <span class="badge bg-success">Selesai</span>
                    @endif
                </div>
            </div>

            @if($statusInfo['open_session'])
                <div class="small text-primary mb-2">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Masuk pukul <strong>{{ $statusInfo['open_session']->check_in_at->format('H:i') }} WIB</strong>
                </div>
            @endif

            @if(! empty($statusInfo['schedule']))
                @include('attendance.partials.schedule-countdown', [
                    'countdown' => $statusInfo['schedule']->countdownPayload($statusInfo['action'], $statusInfo['open_session'] ?? null),
                ])
            @endif

            {{-- Hanya munculkan peringatan bila ada tindakan penting --}}
            @if($hasContractIssue)
                <div class="alert {{ ! ($ce['eligible'] ?? true) ? 'alert-danger' : 'alert-warning' }} py-2 px-3 small mb-2">
                    {{ $ce['message'] }}
                    <a href="{{ route('recruitment.certificates.mine') }}" class="alert-link ms-1">Cek Kontrak</a>
                </div>
            @endif

            @if(! empty($statusInfo['early_checkout_notice']))
                <div class="alert alert-warning py-2 px-3 small mb-2">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    Pulang sebelum jam jadwal — akan ditinjau Admin.
                </div>
            @endif

            @if(! $user->approvedFaceProfile)
                <div class="alert alert-info py-2 px-3 small mb-0 d-flex justify-content-between align-items-center gap-2">
                    <span>Wajah belum terdaftar / disetujui.</span>
                    <a href="{{ route('attendance.face.enroll') }}" class="btn btn-sm btn-primary text-nowrap">Daftar Wajah</a>
                </div>
            @endif

            @if(! ($faceHealth['online'] ?? false))
                <div class="alert alert-danger py-2 px-3 small mb-0 mt-2">
                    <i class="bi bi-wifi-off me-1"></i> Layanan verifikasi wajah sedang tidak aktif.
                </div>
            @endif
        </div>

        {{-- Kartu Aksi Utama --}}
        <div class="kb-card p-3 p-sm-4 mb-3">
            @if($statusInfo['action'] === 'completed')
                <div class="text-center py-2">
                    <i class="bi bi-check-circle-fill text-success fs-1 d-block mb-2"></i>
                    <div class="fw-bold fs-6 mb-1">Absensi Hari Ini Selesai</div>
                    <div class="small text-muted">Terima kasih, sesi absensi Anda hari ini sudah lengkap.</div>
                </div>
            @elseif($lockReason !== null)
                <div class="text-center py-2">
                    <i class="bi {{ $statusInfo['action'] === 'on_leave' ? 'bi-calendar2-check text-primary' : (in_array($statusInfo['action'], ['waiting_checkin', 'waiting_checkout'], true) ? 'bi-clock-history text-primary' : 'bi-lock-fill text-secondary') }} fs-1 d-block mb-2"></i>
                    <div class="fw-bold fs-6 mb-1">
                        @if($statusInfo['action'] === 'on_leave')
                            Sedang {{ $statusInfo['active_leave']?->typeLabel() ?? 'Izin / Cuti' }}
                        @elseif($statusInfo['action'] === 'waiting_checkin')
                            Masuk Dibuka {{ $statusInfo['opens_at']?->format('H:i') ?? '' }} WIB
                        @elseif($statusInfo['action'] === 'waiting_checkout')
                            Pulang Dibuka {{ $statusInfo['opens_at']?->format('H:i') ?? '' }} WIB
                        @elseif($statusInfo['action'] === 'blocked')
                            Absensi Terkunci
                        @else
                            Belum Dapat Absen
                        @endif
                    </div>
                    <div class="small text-muted px-2">{{ $lockReason }}</div>
                    @if($statusInfo['action'] === 'on_leave' && ! empty($statusInfo['active_leave']))
                        <a href="{{ route('leaves.mine.show', $statusInfo['active_leave']) }}" class="btn btn-sm btn-outline-primary mt-3">
                            <i class="bi bi-file-text me-1"></i> Lihat Detail {{ $statusInfo['active_leave']->typeLabel() }}
                        </a>
                    @endif
                </div>
            @else
                <div class="d-flex justify-content-between align-items-center small mb-3 pb-2 border-bottom">
                    <span class="fw-semibold text-primary" id="stepPill1">
                        <span class="badge rounded-pill bg-primary me-1">1</span> Cek Lokasi
                    </span>
                    <i class="bi bi-chevron-right text-muted"></i>
                    <span class="text-muted" id="stepPill2">
                        <span class="badge rounded-pill bg-secondary me-1" id="faceBadge">2</span> Foto Wajah
                    </span>
                    <span class="ms-auto text-muted" id="challengeTimer"></span>
                </div>

                {{-- Status Aplikasi Android (Anti-Fake-GPS) --}}
                <div id="nativeAppBadge" class="d-none mb-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-shield-check me-1"></i>Aplikasi Android · Anti-Fake-GPS Aktif
                    </span>
                </div>

                {{-- Status GPS (otomatis jalan begitu halaman dibuka) --}}
                <div id="gpsStatusBox" class="alert alert-info py-2 px-3 small mb-3">
                    <span class="spinner-border spinner-border-sm me-2"></span>Mengecek lokasi GPS...
                </div>

                <div class="d-grid gap-2">
                    <button type="button" id="btnRetryGps" class="btn btn-warning d-none">
                        <i class="bi bi-arrow-clockwise me-1"></i> Cek Ulang Lokasi
                    </button>
                </div>

                {{-- Tahap 2: Kamera & Verifikasi Wajah (otomatis terbuka setelah GPS lolos) --}}
                <div id="faceStepCard" class="d-none mt-3 pt-3 border-top">
                    <div id="challengeInstructions" class="small fw-medium text-center text-primary mb-2"></div>

                    <div class="kb-camera-stage mb-3 position-relative">
                        <video id="attVideo" autoplay playsinline muted></video>
                        <div class="kb-face-oval" id="faceOvalGuide"></div>
                        <div id="faceGuideBanner" class="position-absolute bottom-0 start-50 translate-middle-x mb-2 px-3 py-1 rounded-pill bg-dark bg-opacity-75 text-white small fw-semibold text-center d-none" style="z-index: 5; max-width: 92%; white-space: nowrap;"></div>
                    </div>
                    <canvas id="attCanvas" class="d-none" width="640" height="480"></canvas>

                    <div class="d-grid gap-2">
                        <button type="button" id="btnEnableCamera" class="btn btn-primary btn-lg d-none">
                            <i class="bi bi-camera-video-fill me-1"></i> Aktifkan Kamera
                        </button>
                        <button type="button" id="btnCaptureSubmit" class="btn btn-success btn-lg" disabled>
                            <i class="bi bi-camera-fill me-1"></i>
                            {{ $statusInfo['action'] === 'check_out' ? 'Foto Wajah & Pulang' : 'Foto Wajah & Masuk' }}
                        </button>
                        <button type="button" id="btnRetryFace" class="btn btn-outline-primary d-none">
                            <i class="bi bi-arrow-clockwise me-1"></i> Coba Ulang Foto Wajah
                        </button>
                    </div>

                    <div id="submitResultBox" class="mt-3"></div>
                </div>
            @endif
        </div>

        {{-- Riwayat Hari Ini (hanya tampil jika sudah ada sesi hari ini) --}}
        @if($todaySessions->isNotEmpty())
            <div class="kb-card p-3 mb-2">
                <div class="small fw-semibold text-muted mb-2">Catatan Hari Ini</div>
                <ul class="list-group list-group-flush small">
                    @foreach($todaySessions as $s)
                        <li class="list-group-item px-0 py-1 d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $s->check_in_at->format('H:i') }}</strong>
                                @if($s->check_out_at)
                                    – <strong>{{ $s->check_out_at->format('H:i') }}</strong> WIB
                                @else
                                    WIB · <em>Sedang bertugas</em>
                                @endif
                            </div>
                            <div>@include('attendance.partials.session-badges', ['session' => $s])</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(! config('kobanter.face_service.poc_approved'))
            <div class="text-center text-muted mb-2" style="font-size: 0.72rem;">
                <i class="bi bi-info-circle me-1"></i>Face Recognition tahap Proof of Concept (PoC)
                · {{ ($faceHealth['online'] ?? false) ? 'Terhubung' : 'Offline' }}
            </div>
        @endif
    </div>
</div>
@endsection

@if($lockReason === null)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const maxAccuracy = {{ (int) $maxAccuracy }};
    const gpsBox = document.getElementById('gpsStatusBox');
    const btnRetryGps = document.getElementById('btnRetryGps');
    const faceCard = document.getElementById('faceStepCard');
    const stepPill1 = document.getElementById('stepPill1');
    const stepPill2 = document.getElementById('stepPill2');
    const faceBadge = document.getElementById('faceBadge');
    const challengeBox = document.getElementById('challengeInstructions');
    const challengeTimer = document.getElementById('challengeTimer');
    const btnEnableCamera = document.getElementById('btnEnableCamera');
    const btnCaptureSubmit = document.getElementById('btnCaptureSubmit');
    const btnRetryFace = document.getElementById('btnRetryFace');
    const faceGuideBanner = document.getElementById('faceGuideBanner');
    const submitResultBox = document.getElementById('submitResultBox');
    const video = document.getElementById('attVideo');
    const canvas = document.getElementById('attCanvas');

    let currentPreflightId = null;
    let isBoundaryRetry = false;
    let currentChallenge = null;
    let mediaStream = null;
    let cameraLabel = '';
    let countdownInterval = null;

    const setGpsAlert = (type, html) => {
        gpsBox.className = `alert alert-${type} py-2 px-3 small mb-3`;
        gpsBox.innerHTML = html;
    };

    const hasNativeBridge = () => !!(window.flutter_inappwebview && typeof window.flutter_inappwebview.callHandler === 'function');
    const nativeBadgeEl = document.getElementById('nativeAppBadge');
    const apkDownloadUrl = @json($apkDownloadUrl ?? '');

    const acquireNativeGps = async () => {
        const res = await window.flutter_inappwebview.callHandler('getNativeGps');
        if (!res || typeof res !== 'object') {
            throw new Error('Gagal membaca GPS dari aplikasi Android. Pastikan izin lokasi aktif.');
        }
        if (res.is_mock === true || res.reason_code === 'FAKE_GPS_DETECTED') {
            throw new Error(res.message || 'Terdeteksi aplikasi Fake GPS / Mock Location aktif di perangkat Anda. Matikan Fake GPS terlebih dahulu lalu coba lagi.');
        }
        if (!res.ok) {
            throw new Error(res.message || 'Gagal mendapatkan lokasi GPS dari perangkat Android.');
        }
        return {
            coords: {
                latitude: Number(res.latitude),
                longitude: Number(res.longitude),
                accuracy: Number(res.accuracy),
            },
            timestamp: Number(res.timestamp_ms || Date.now()),
            native_gps: {
                is_mock: Boolean(res.is_mock),
                platform: String(res.platform || 'android'),
                app_version: String(res.app_version || ''),
                signature: String(res.signature || ''),
            },
        };
    };

    const acquireBestGps = () => {
        if (hasNativeBridge()) {
            nativeBadgeEl?.classList.remove('d-none');
            return acquireNativeGps();
        }

        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                return reject(new Error('Browser Anda tidak mendukung GPS.'));
            }

            let best = null;
            let watchId = null;
            let done = false;

            const finish = () => {
                if (done) return;
                done = true;
                if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                if (best) resolve(best);
                else reject(new Error('Lokasi GPS tidak ditemukan. Pastikan GPS HP aktif dan coba lagi.'));
            };

            const timer = setTimeout(finish, 15000);

            watchId = navigator.geolocation.watchPosition(
                (pos) => {
                    if (!best || pos.coords.accuracy < best.coords.accuracy) {
                        best = pos;
                    }
                    setGpsAlert('info', `<span class="spinner-border spinner-border-sm me-2"></span>Mencari lokasi... (akurasi ±${Math.round(best.coords.accuracy)} m)`);
                    if (best.coords.accuracy <= maxAccuracy) {
                        clearTimeout(timer);
                        finish();
                    }
                },
                (err) => {
                    clearTimeout(timer);
                    if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                    done = true;
                    reject(new Error(`Izin lokasi ditolak atau GPS mati: ${err.message}`));
                },
                { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 }
            );
        });
    };

    const startCamera = async () => {
        if (mediaStream) return;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Browser tidak mendukung akses kamera.');
        }
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
            audio: false,
        });
        video.srcObject = mediaStream;
        const track = mediaStream.getVideoTracks()[0];
        cameraLabel = track ? track.label : '';
    };

    const activateChallenge = (challenge) => {
        currentChallenge = challenge;
        faceCard.classList.remove('d-none');
        stepPill1.className = 'fw-semibold text-success';
        stepPill2.className = 'fw-semibold text-primary';
        faceBadge.className = 'badge rounded-pill bg-primary me-1';
        btnRetryFace.classList.add('d-none');

        const isActiveLiveness = Array.isArray(challenge.steps) && challenge.steps.length > 1;
        if (isActiveLiveness) {
            const step2 = challenge.steps[1]?.label || 'Gerakkan kepala sedikit';
            challengeBox.innerHTML = `<i class="bi bi-camera me-1"></i>Ikuti aba-aba di layar: <strong>Hadap lurus</strong> lalu <strong>${step2}</strong>`;
        } else {
            challengeBox.innerHTML = `<i class="bi bi-person-bounding-box me-1"></i>Posisikan wajah di dalam oval, lalu tekan tombol hijau.`;
        }

        if (countdownInterval) clearInterval(countdownInterval);
        const expiresAt = new Date(challenge.expires_at).getTime();
        countdownInterval = setInterval(() => {
            const sec = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
            challengeTimer.textContent = sec > 0 ? `${sec} dtk` : 'Habis';
            if (sec === 0) {
                clearInterval(countdownInterval);
                btnCaptureSubmit.disabled = true;
                if (currentPreflightId) {
                    btnRetryFace.classList.remove('d-none');
                }
            }
        }, 500);
    };

    const runGeoPreflight = async (isRetry = false) => {
        btnRetryGps.classList.add('d-none');
        btnRetryGps.disabled = true;
        setGpsAlert('info', '<span class="spinner-border spinner-border-sm me-2"></span>Mengecek lokasi GPS...');

        try {
            const pos = await acquireBestGps();
            const res = await fetch('{{ route('attendance.clock.preflight-geo') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    latitude: pos.coords.latitude,
                    longitude: pos.coords.longitude,
                    accuracy: pos.coords.accuracy,
                    gps_timestamp_ms: Math.round(pos.timestamp),
                    client_timestamp_ms: Date.now(),
                    preflight_id: isRetry ? currentPreflightId : null,
                    native_gps: pos.native_gps || null,
                }),
            });

            const data = await res.json();
            currentPreflightId = data.preflight_id || null;

            if (data.needs_retry) {
                isBoundaryRetry = true;
                setGpsAlert('warning', `${data.message}`);
                btnRetryGps.classList.remove('d-none');
                btnRetryGps.disabled = false;
                return;
            }

            isBoundaryRetry = false;

            if (!data.can_proceed || !data.challenge) {
                let errHtml = `${data.message || 'Lokasi berada di luar area tugas.'}`;
                if (data.reason_code === 'APK_REQUIRED' && (data.apk_download_url || apkDownloadUrl)) {
                    const dl = data.apk_download_url || apkDownloadUrl;
                    errHtml += `<div class="mt-2"><a href="${dl}" class="btn btn-sm btn-primary fw-semibold" target="_blank" rel="noopener"><i class="bi bi-android2 me-1"></i>Unduh Aplikasi Android (APK)</a></div>`;
                }
                setGpsAlert('danger', errHtml);
                btnRetryGps.classList.remove('d-none');
                btnRetryGps.disabled = false;
                return;
            }

            setGpsAlert(
                data.zone === 'boundary' ? 'warning' : 'success',
                `<i class="bi bi-check-circle-fill me-1"></i>Lokasi sesuai (${data.location_name || 'Area tugas'}, jarak ${Math.round(data.distance_m ?? 0)} m).`
            );

            activateChallenge(data.challenge);
            try {
                await startCamera();
                btnEnableCamera.classList.add('d-none');
                btnCaptureSubmit.disabled = false;
            } catch (camErr) {
                btnEnableCamera.classList.remove('d-none');
                submitResultBox.innerHTML = `<div class="alert alert-warning py-2 px-3 small">Izinkan akses kamera dengan menekan tombol <strong>Aktifkan Kamera</strong> di atas.</div>`;
            }
            faceCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (err) {
            isBoundaryRetry = false;
            setGpsAlert('danger', err.message || 'Gagal memeriksa lokasi GPS.');
            btnRetryGps.classList.remove('d-none');
            btnRetryGps.disabled = false;
        }
    };

    const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
    const snapFrame = () => {
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/jpeg', 0.78);
    };

    const showGuide = (text, bgClass = 'bg-dark') => {
        if (!faceGuideBanner) return;
        faceGuideBanner.className = `position-absolute bottom-0 start-50 translate-middle-x mb-2 px-3 py-1 rounded-pill ${bgClass} bg-opacity-75 text-white small fw-semibold text-center`;
        faceGuideBanner.textContent = text;
    };

    const hideGuide = () => {
        if (faceGuideBanner) faceGuideBanner.classList.add('d-none');
    };

    const captureGuidedFrames = async (steps) => {
        const frames = [];
        const isActiveLiveness = Array.isArray(steps) && steps.length > 1;

        if (!isActiveLiveness) {
            showGuide('Hadap lurus · Memotret...', 'bg-primary');
            await sleep(250);
            for (let i = 0; i < 3; i++) {
                frames.push(snapFrame());
                if (i < 2) await sleep(300);
            }
            hideGuide();
            return frames;
        }

        showGuide('1/2 · HADAP LURUS KE KAMERA', 'bg-primary');
        await sleep(450);
        frames.push(snapFrame());
        await sleep(350);
        frames.push(snapFrame());

        const step2 = steps[1] || { label: 'Gerakkan kepala sedikit' };
        showGuide('2/2 · SEKARANG: ' + step2.label.toUpperCase(), 'bg-success');
        await sleep(1100);
        frames.push(snapFrame());
        await sleep(350);
        frames.push(snapFrame());

        hideGuide();
        return frames;
    };

    btnRetryGps?.addEventListener('click', () => runGeoPreflight(isBoundaryRetry));

    btnEnableCamera?.addEventListener('click', async () => {
        try {
            await startCamera();
            btnEnableCamera.classList.add('d-none');
            submitResultBox.innerHTML = '';
            if (currentChallenge) {
                btnCaptureSubmit.disabled = false;
            }
        } catch (err) {
            submitResultBox.innerHTML = `<div class="alert alert-danger py-2 px-3 small">Gagal membuka kamera: ${err.message}</div>`;
        }
    });

    btnRetryFace?.addEventListener('click', async () => {
        if (!currentPreflightId) {
            runGeoPreflight(false);
            return;
        }
        btnRetryFace.disabled = true;
        submitResultBox.innerHTML = '<div class="alert alert-info py-2 px-3 small"><span class="spinner-border spinner-border-sm me-2"></span>Menyiapkan kamera...</div>';

        try {
            const res = await fetch('{{ route('attendance.clock.retry-challenge') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ preflight_id: currentPreflightId }),
            });
            const data = await res.json();
            if (data.ok && data.challenge) {
                if (data.preflight_id) currentPreflightId = data.preflight_id;
                activateChallenge(data.challenge);
                btnCaptureSubmit.disabled = !mediaStream;
                submitResultBox.innerHTML = '';
            } else {
                submitResultBox.innerHTML = `<div class="alert alert-warning py-2 px-3 small">${data.message || 'Sesi lokasi habis. Mengecek ulang lokasi...'}</div>`;
                btnRetryGps.classList.remove('d-none');
                btnRetryGps.disabled = false;
                btnRetryFace.classList.add('d-none');
            }
        } catch (err) {
            submitResultBox.innerHTML = `<div class="alert alert-danger py-2 px-3 small">Gagal terhubung: ${err.message}</div>`;
            btnRetryGps.classList.remove('d-none');
            btnRetryGps.disabled = false;
        } finally {
            btnRetryFace.disabled = false;
        }
    });

    btnCaptureSubmit?.addEventListener('click', async () => {
        if (!currentChallenge) return;
        btnCaptureSubmit.disabled = true;
        btnRetryFace.classList.add('d-none');
        submitResultBox.innerHTML = '<div class="alert alert-info py-2 px-3 small"><span class="spinner-border spinner-border-sm me-2"></span>Memverifikasi wajah...</div>';

        try {
            const frames = await captureGuidedFrames(currentChallenge.steps);
            const res = await fetch('{{ route('attendance.clock.submit') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    challenge_id: currentChallenge.id,
                    frames,
                    client_timestamp_ms: Date.now(),
                    camera_label: cameraLabel,
                }),
            });

            const data = await res.json();
            if (data.ok) {
                submitResultBox.innerHTML = `<div class="alert alert-success py-2 px-3 small"><strong>Berhasil!</strong> ${data.message}</div>`;
                setTimeout(() => window.location.reload(), 1200);
            } else {
                submitResultBox.innerHTML = `<div class="alert alert-danger py-2 px-3 small">${data.message || 'Verifikasi wajah gagal.'}</div>`;
                currentChallenge = null;
                if (currentPreflightId) {
                    btnRetryFace.classList.remove('d-none');
                } else {
                    btnRetryGps.classList.remove('d-none');
                    btnRetryGps.disabled = false;
                }
            }
        } catch (err) {
            submitResultBox.innerHTML = `<div class="alert alert-danger py-2 px-3 small">Kesalahan jaringan: ${err.message}</div>`;
            if (currentPreflightId) {
                btnRetryFace.classList.remove('d-none');
            }
        }
    });

    // Otomatis mulai cek GPS & buka kamera begitu halaman Absensi dibuka
    runGeoPreflight(false);
});
</script>
@endpush
@endif
