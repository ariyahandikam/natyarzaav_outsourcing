{{-- Animated Wave Auth Hero: 60fps N+AV Merge -> Top-Left Flight + Zero-Flash Liquid Wave Morph (Login <-> Register <-> Status) --}}
@php
    $mode = $mode ?? 'login'; // 'login' | 'register' | 'status'
    $heroTitle = $heroTitle ?? 'Selamat Datang';
    $heroSubtitle = $heroSubtitle ?? 'Masuk menggunakan username atau nomor identitas Anda.';
    $enableSplash = ($splash ?? false) && ! $errors->any() && ! session('status') && ! session('success');

    // Initial S-wave Bezier curve matching the active mode (interpolated live on transition!)
    $initialWavePath = match ($mode) {
        'register' => 'M0,58 C210,76 405,-10 600,18 L600,82 L0,82 Z',
        'status'   => 'M0,38 C180,6 390,64 600,26 L600,82 L0,82 Z',
        default    => 'M0,20 C155,-10 345,70 600,36 L600,82 L0,82 Z',
    };
@endphp

@if($enableSplash)
    {{-- Splash intro: huruf N dari kiri & AV+panah emas dari kanan menyatu di tengah, teks PT naik, lalu terbang ke pojok kiri atas --}}
    <div class="kb-wave-splash" id="kbWaveSplash" aria-hidden="true">
        <div class="kb-wave-splash-bg" id="kbWaveSplashBg"></div>
        <div class="kb-wave-splash-stage" id="kbWaveSplashLogo">
            <img src="{{ asset('images/logo-nav-light.png') }}" alt="" class="kb-splash-part kb-splash-part--base" id="kbSplashBase">
            <img src="{{ asset('images/logo-nav-light.png') }}" alt="" class="kb-splash-part kb-splash-part--n" id="kbSplashN">
            <img src="{{ asset('images/logo-nav-light.png') }}" alt="" class="kb-splash-part kb-splash-part--av" id="kbSplashAV">
            <img src="{{ asset('images/logo-nav-light.png') }}" alt="" class="kb-splash-part kb-splash-part--pt" id="kbSplashPT">
        </div>
    </div>
@endif

<div class="kb-wave-hero kb-wave-hero--{{ $mode }}" id="kbWaveHero">
    {{-- Dual stacked theme layers so Login (dark navy-teal) <-> Register (luminous emerald) crossfades smoothly with zero flicker! --}}
    <svg class="kb-wave-art kb-wave-art--login" viewBox="0 0 600 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <linearGradient id="kbw_login_bg" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#07111a"/>
                <stop offset="48%" stop-color="#0d2934"/>
                <stop offset="100%" stop-color="#134e4a"/>
            </linearGradient>
            <linearGradient id="kbw_login_rib1" x1="0%" y1="0%" x2="100%" y2="85%">
                <stop offset="0%" stop-color="#2dd4bf" stop-opacity="0.55"/>
                <stop offset="50%" stop-color="#0d9488" stop-opacity="0.30"/>
                <stop offset="100%" stop-color="#082f49" stop-opacity="0.08"/>
            </linearGradient>
            <linearGradient id="kbw_login_rib2" x1="100%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#eab308" stop-opacity="0.36"/>
                <stop offset="45%" stop-color="#14b8a6" stop-opacity="0.34"/>
                <stop offset="100%" stop-color="#0f172a" stop-opacity="0.05"/>
            </linearGradient>
            <linearGradient id="kbw_login_rib3" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#99f6e4" stop-opacity="0.32"/>
                <stop offset="60%" stop-color="#0d9488" stop-opacity="0.16"/>
                <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
            </linearGradient>
        </defs>
        <rect width="600" height="300" fill="url(#kbw_login_bg)"/>
        <path class="kb-wave-ribbon kb-wave-ribbon--1" d="M-60,40 C90,-10 210,140 370,85 C490,45 550,95 660,30 L660,240 C520,175 410,255 250,205 C110,160 40,220 -60,170 Z" fill="url(#kbw_login_rib1)"/>
        <path class="kb-wave-ribbon kb-wave-ribbon--2" d="M-60,145 C100,85 240,210 410,125 C510,75 585,115 660,80 L660,300 L-60,300 Z" fill="url(#kbw_login_rib2)"/>
        <path class="kb-wave-ribbon kb-wave-ribbon--3" d="M-40,220 C120,145 270,255 440,175 C525,135 590,155 660,120 L660,300 L-40,300 Z" fill="url(#kbw_login_rib3)"/>
    </svg>

    <svg class="kb-wave-art kb-wave-art--register" viewBox="0 0 600 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <linearGradient id="kbw_reg_bg" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#0b4f4a"/>
                <stop offset="52%" stop-color="#0f766e"/>
                <stop offset="100%" stop-color="#14b8a6"/>
            </linearGradient>
            <linearGradient id="kbw_reg_rib1" x1="0%" y1="0%" x2="100%" y2="85%">
                <stop offset="0%" stop-color="#5eead4" stop-opacity="0.54"/>
                <stop offset="55%" stop-color="#2dd4bf" stop-opacity="0.26"/>
                <stop offset="100%" stop-color="#0f766e" stop-opacity="0.06"/>
            </linearGradient>
            <linearGradient id="kbw_reg_rib2" x1="100%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#fef08a" stop-opacity="0.34"/>
                <stop offset="50%" stop-color="#5eead4" stop-opacity="0.28"/>
                <stop offset="100%" stop-color="#134e4a" stop-opacity="0.05"/>
            </linearGradient>
            <linearGradient id="kbw_reg_rib3" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#ccfbf1" stop-opacity="0.34"/>
                <stop offset="60%" stop-color="#14b8a6" stop-opacity="0.16"/>
                <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
            </linearGradient>
        </defs>
        <rect width="600" height="300" fill="url(#kbw_reg_bg)"/>
        <path class="kb-wave-ribbon kb-wave-ribbon--1" d="M-60,30 C110,95 230,20 390,95 C500,145 570,60 660,110 L660,260 C510,200 390,260 220,195 C90,145 30,225 -60,180 Z" fill="url(#kbw_reg_rib1)"/>
        <path class="kb-wave-ribbon kb-wave-ribbon--2" d="M-60,120 C110,195 260,85 430,155 C525,195 590,125 660,150 L660,300 L-60,300 Z" fill="url(#kbw_reg_rib2)"/>
        <path class="kb-wave-ribbon kb-wave-ribbon--3" d="M-40,210 C130,150 280,250 450,170 C535,130 595,155 660,115 L660,300 L-40,300 Z" fill="url(#kbw_reg_rib3)"/>
    </svg>

    <svg class="kb-wave-art kb-wave-art--status" viewBox="0 0 600 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <linearGradient id="kbw_st_bg" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#0f2937"/>
                <stop offset="55%" stop-color="#134e4a"/>
                <stop offset="100%" stop-color="#0d9488"/>
            </linearGradient>
            <linearGradient id="kbw_st_rib1" x1="0%" y1="0%" x2="100%" y2="85%">
                <stop offset="0%" stop-color="#5eead4" stop-opacity="0.46"/>
                <stop offset="55%" stop-color="#0d9488" stop-opacity="0.24"/>
                <stop offset="100%" stop-color="#0f2937" stop-opacity="0.06"/>
            </linearGradient>
            <linearGradient id="kbw_st_rib2" x1="100%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#fde047" stop-opacity="0.28"/>
                <stop offset="50%" stop-color="#2dd4bf" stop-opacity="0.26"/>
                <stop offset="100%" stop-color="#0f172a" stop-opacity="0.05"/>
            </linearGradient>
        </defs>
        <rect width="600" height="300" fill="url(#kbw_st_bg)"/>
        <path class="kb-wave-ribbon kb-wave-ribbon--1" d="M-60,55 C120,0 240,145 400,80 C505,40 570,95 660,40 L660,250 C520,185 380,255 230,200 C100,155 30,215 -60,175 Z" fill="url(#kbw_st_rib1)"/>
        <path class="kb-wave-ribbon kb-wave-ribbon--2" d="M-60,150 C115,95 250,205 420,120 C520,75 585,120 660,85 L660,300 L-60,300 Z" fill="url(#kbw_st_rib2)"/>
    </svg>

    {{-- Top navigation inside wave hero (menggunakan logo resmi PT. Natyarza Artha Vardhana) --}}
    <div class="kb-wave-topbar">
        <a href="{{ route('home') }}" class="kb-wave-brand" id="kbWaveTargetBrand" title="PT. Natyarza Artha Vardhana">
            <img src="{{ asset('images/logo-nav-light.png') }}" alt="PT. Natyarza Artha Vardhana" class="kb-wave-brand-logo" id="kbWaveTargetLogo">
        </a>
        <a href="{{ route('home') }}" class="kb-wave-home-pill" title="Kembali ke Beranda">
            <i class="bi bi-arrow-left"></i><span>Beranda</span>
        </a>
    </div>

    {{-- Headline & subtitle inside wave hero --}}
    <div class="kb-wave-heading" id="kbWaveHeading">
        <h1 class="kb-wave-title">{{ $heroTitle }}</h1>
        <p class="kb-wave-subtitle">{!! $heroSubtitle !!}</p>
    </div>

    {{-- Liquid SVG S-wave cutout (d-path interpolates smoothly at 60fps when switching Login <-> Register!) --}}
    <svg class="kb-wave-cut" viewBox="0 0 600 72" preserveAspectRatio="none" aria-hidden="true">
        <path id="kbWaveCutPath" d="{{ $initialWavePath }}" fill="#ffffff"/>
    </svg>
</div>

@once
@push('scripts')
<script>
(function () {
    const card = document.querySelector('[data-wave-card]');
    if (!card) return;

    const hero = document.getElementById('kbWaveHero');
    const heading = document.getElementById('kbWaveHeading');
    const cutPath = document.getElementById('kbWaveCutPath');
    const bodyEl = card.querySelector('.kb-wave-body');
    const splash = document.getElementById('kbWaveSplash');
    const splashBg = document.getElementById('kbWaveSplashBg');
    const splashLogo = document.getElementById('kbWaveSplashLogo');
    const splashBase = document.getElementById('kbSplashBase');
    const splashN = document.getElementById('kbSplashN');
    const splashAV = document.getElementById('kbSplashAV');
    const splashPT = document.getElementById('kbSplashPT');
    const targetLogo = document.getElementById('kbWaveTargetLogo');
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Exact Bezier control points [y0, x1, y1, x2, y2, y3] for true liquid wave morph!
    const WAVE_SHAPES = {
        login:    [20, 155, -10, 345, 70, 36],
        register: [58, 210,  76, 405, -10, 18],
        status:   [38, 180,   6, 390, 64, 26],
    };

    const MODE_ORDER = { login: 0, register: 1, status: 2 };
    let activeMode = card.dataset.waveMode || 'login';
    let currentWavePts = (WAVE_SHAPES[activeMode] || WAVE_SHAPES.login).slice();
    let waveRaf = null;
    let isMorphing = false;
    const htmlCache = new Map();

    const syncRecaptchaBadgeVisibility = (mode) => {
        document.body.classList.toggle('kb-hide-recaptcha-badge', mode !== 'login');
    };
    syncRecaptchaBadgeVisibility(activeMode);

    // Seed current page into cache so back-morph is instant
    const buildPathD = (p) =>
        `M0,${p[0].toFixed(2)} C${p[1].toFixed(2)},${p[2].toFixed(2)} ${p[3].toFixed(2)},${p[4].toFixed(2)} 600,${p[5].toFixed(2)} L600,82 L0,82 Z`;

    // Smooth cubic-bezier(0.22, 1, 0.36, 1) ease-out approximation for rAF path morphing
    const easeOutQuint = (t) => 1 - Math.pow(1 - t, 4.2);

    const morphWaveTo = (targetMode, duration = 680) => {
        if (!cutPath) return;
        const targetPts = WAVE_SHAPES[targetMode] || WAVE_SHAPES.login;
        if (reducedMotion) {
            currentWavePts = targetPts.slice();
            cutPath.setAttribute('d', buildPathD(currentWavePts));
            return;
        }
        if (waveRaf) cancelAnimationFrame(waveRaf);
        const startPts = currentWavePts.slice();
        const startTime = performance.now();

        const step = (now) => {
            const raw = Math.min(1, (now - startTime) / duration);
            const k = easeOutQuint(raw);
            for (let i = 0; i < 6; i++) {
                currentWavePts[i] = startPts[i] + (targetPts[i] - startPts[i]) * k;
            }
            cutPath.setAttribute('d', buildPathD(currentWavePts));
            if (raw < 1) {
                waveRaf = requestAnimationFrame(step);
            } else {
                waveRaf = null;
            }
        };
        waveRaf = requestAnimationFrame(step);
    };

    // ============ IDEMPOTENT FORM BINDERS (so morphed Login / Register / Status work 100%) ============
    const bindInteractiveControls = (root) => {
        if (!root) return;

        // 1) Password eye toggle
        root.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            if (btn.dataset.kbBound) return;
            btn.dataset.kbBound = '1';
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.togglePassword);
                if (!input) return;
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                const icon = btn.querySelector('i');
                if (icon) icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
                const label = btn.querySelector('span');
                if (label) label.textContent = isHidden ? 'Tutup' : 'Lihat';
                btn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Lihat password');
            });
        });

        // 2) Name-only filter
        root.querySelectorAll('[data-name-only]').forEach((input) => {
            if (input.dataset.kbBound) return;
            input.dataset.kbBound = '1';
            const cleanName = () => {
                const cleaned = (input.value || '').replace(/[^\p{L}\s]+/gu, '');
                if (input.value !== cleaned) input.value = cleaned;
            };
            input.addEventListener('input', cleanName);
            input.addEventListener('paste', () => setTimeout(cleanName, 0));
        });

        // 3) Digits-only + live digit counter
        root.querySelectorAll('[data-digits-only]').forEach((input) => {
            if (input.dataset.kbBoundDigits) return;
            input.dataset.kbBoundDigits = '1';
            const maxLen = parseInt(input.dataset.digitsOnly || '0', 10);
            const counterId = input.dataset.digitCounter;
            const counterEl = counterId ? document.getElementById(counterId) : null;
            const clean = () => {
                let digits = (input.value || '').replace(/\D+/g, '');
                if (maxLen > 0) digits = digits.slice(0, maxLen);
                if (input.value !== digits) input.value = digits;
                if (counterEl && maxLen > 0) {
                    counterEl.textContent = `${digits.length}/${maxLen} digit`;
                    counterEl.classList.toggle('text-success', digits.length === maxLen);
                    counterEl.classList.toggle('text-muted', digits.length !== maxLen);
                }
            };
            input.addEventListener('input', clean);
            input.addEventListener('paste', () => setTimeout(clean, 0));
            clean();
        });

        // 4) Live validators (phone, email, nik, sim)
        const validators = {
            phone: (v) => {
                if (!v) return { state: 'neutral', msg: 'Hanya angka, 10–14 digit (diawali 08).' };
                if (!/^(08|628)/.test(v)) return { state: 'invalid', msg: 'Harus diawali 08 atau 628.' };
                if (v.length < 10) return { state: 'invalid', msg: `Minimal 10 digit (saat ini ${v.length} digit).` };
                if (v.length > 14) return { state: 'invalid', msg: 'Maksimal 14 digit angka.' };
                return { state: 'valid', msg: `Nomor HP sudah benar (${v.length} digit).` };
            },
            email: (v) => {
                if (!v) return { state: 'neutral', msg: 'Contoh: nama@email.com' };
                if (/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(v)) return { state: 'valid', msg: 'Format email sudah benar.' };
                return { state: 'invalid', msg: 'Format email belum benar (contoh: nama@email.com).' };
            },
            nik: (v) => {
                if (!v) return { state: 'neutral', msg: 'Tepat 16 digit angka sesuai KTP.' };
                if (/^[0-9]{16}$/.test(v)) return { state: 'valid', msg: 'NIK 16 digit sudah benar.' };
                return { state: 'invalid', msg: `Kurang ${16 - v.length} digit lagi (${v.length}/16 digit).` };
            },
            sim: (v) => {
                if (!v) return { state: 'neutral', msg: '12–16 digit angka sesuai kartu SIM.' };
                if (/^[0-9]{12,16}$/.test(v)) return { state: 'valid', msg: `Nomor SIM sudah benar (${v.length} digit).` };
                return { state: 'invalid', msg: `Minimal 12 digit angka (saat ini ${v.length} digit).` };
            },
        };
        root.querySelectorAll('[data-live-validate]').forEach((input) => {
            if (input.dataset.kbBoundVal) return;
            input.dataset.kbBoundVal = '1';
            const fn = validators[input.dataset.liveValidate];
            const hintEl = input.dataset.liveHint ? document.getElementById(input.dataset.liveHint) : null;
            if (!fn) return;
            const runCheck = () => {
                const res = fn((input.value || '').trim());
                input.classList.remove('is-valid', 'is-invalid');
                if (res.state === 'valid') {
                    input.classList.add('is-valid');
                    if (hintEl) {
                        hintEl.className = 'form-text text-success fw-semibold';
                        hintEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>' + res.msg;
                    }
                } else if (res.state === 'invalid') {
                    input.classList.add('is-invalid');
                    if (hintEl) {
                        hintEl.className = 'form-text text-danger fw-semibold';
                        hintEl.innerHTML = '<i class="bi bi-exclamation-circle-fill me-1"></i>' + res.msg;
                    }
                } else if (hintEl) {
                    hintEl.className = 'form-text text-muted';
                    hintEl.textContent = res.msg;
                }
            };
            input.addEventListener('input', runCheck);
            input.addEventListener('blur', runCheck);
            if (input.value && !input.classList.contains('is-invalid')) runCheck();
        });

        // 5) Upload tiles
        root.querySelectorAll('[data-upload-tile]').forEach((tile) => {
            if (tile.dataset.kbBoundTile) return;
            tile.dataset.kbBoundTile = '1';
            const input = tile.querySelector('input[type="file"]');
            const hint = tile.querySelector('[data-upload-hint]');
            const icon = tile.querySelector('.kb-f-upload-icon i');
            const wasFilled = tile.classList.contains('is-filled');
            const initialHint = hint ? hint.textContent.trim() : '';
            input?.addEventListener('change', () => {
                const file = input.files && input.files[0];
                tile.classList.remove('is-error');
                if (file) {
                    tile.classList.add('is-filled');
                    if (hint) hint.textContent = 'Dipilih: ' + file.name;
                    if (icon) icon.className = 'bi bi-check-lg';
                } else {
                    tile.classList.toggle('is-filled', wasFilled);
                    if (hint) hint.textContent = initialHint || tile.dataset.defaultHint || '';
                    if (icon) icon.className = 'bi ' + (wasFilled ? 'bi-check-lg' : (icon.dataset.defaultIcon || 'bi-upload'));
                }
            });
        });

        // 6) Route selector chips (FD1, FD2, + Lainnya custom input)
        root.querySelectorAll('[data-route-selector]').forEach((wrap) => {
            if (wrap.dataset.kbBoundRoute) return;
            wrap.dataset.kbBoundRoute = '1';
            const hidden = wrap.querySelector('input[type="hidden"]');
            const presetCbs = Array.from(wrap.querySelectorAll('.kb-route-preset-cb'));
            const otherCb = wrap.querySelector('.kb-route-other-cb');
            const otherWrap = wrap.querySelector('.kb-route-other-wrap');
            const otherInput = wrap.querySelector('.kb-route-other-input');
            const sync = () => {
                const values = [];
                presetCbs.forEach((cb) => {
                    cb.closest('.kb-route-chip')?.classList.toggle('is-checked', cb.checked);
                    if (cb.checked) values.push(cb.value);
                });
                if (otherCb) {
                    otherCb.closest('.kb-route-chip')?.classList.toggle('is-checked', otherCb.checked);
                    otherWrap?.classList.toggle('d-none', !otherCb.checked);
                    if (otherCb.checked) {
                        const custom = (otherInput?.value || '').trim();
                        if (custom) values.push(custom);
                    }
                }
                if (hidden) hidden.value = values.join(', ');
            };
            presetCbs.forEach((cb) => cb.addEventListener('change', sync));
            otherCb?.addEventListener('change', () => {
                sync();
                if (otherCb.checked) setTimeout(() => otherInput?.focus(), 20);
            });
            otherInput?.addEventListener('input', sync);
            sync();
        });

        // 7) Universal reCAPTCHA v3 dynamic binding for Login & Recruitment Register (direct load & SPA morph!)
        root.querySelectorAll('form[data-recaptcha-site-key]').forEach((recForm) => {
            if (recForm.dataset.kbBoundRecaptcha) return;
            const siteKey = (recForm.dataset.recaptchaSiteKey || '').trim();
            const scriptSrc = (recForm.dataset.recaptchaScriptSrc || '').trim();
            const actionName = (recForm.dataset.recaptchaAction || 'login').trim() || 'login';
            if (siteKey === '') return;

            recForm.dataset.kbBoundRecaptcha = '1';
            const ensureRecaptchaScript = () => {
                if (scriptSrc !== '' && typeof window.grecaptcha === 'undefined' && !document.querySelector('script[data-kb-recaptcha]')) {
                    const sc = document.createElement('script');
                    sc.src = scriptSrc;
                    sc.async = true;
                    sc.defer = true;
                    sc.dataset.kbRecaptcha = '1';
                    document.head.appendChild(sc);
                }
            };
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', ensureRecaptchaScript, { once: true });
            } else {
                ensureRecaptchaScript();
            }

            const tokenInput = recForm.querySelector('[data-recaptcha-token], #kbRecaptchaToken');
            const submitBtn = recForm.querySelector('[data-recaptcha-submit], #kbLoginSubmitBtn, button[type="submit"]');
            const errBox = recForm.querySelector('[data-recaptcha-error], #kbRecaptchaClientError');
            const defaultBtnHtml = submitBtn ? submitBtn.innerHTML : '';
            let submitting = false;

            const showErr = (msg) => {
                if (errBox) { errBox.textContent = msg; errBox.classList.remove('d-none'); }
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = defaultBtnHtml; }
                submitting = false;
            };

            recForm.addEventListener('submit', (e) => {
                if (submitting) return;
                e.preventDefault();
                if (!recForm.checkValidity()) { recForm.reportValidity(); return; }
                submitting = true;
                if (errBox) errBox.classList.add('d-none');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mohon tunggu...';
                }
                if (typeof window.grecaptcha === 'undefined') {
                    showErr('Skrip Google reCAPTCHA belum termuat. Periksa koneksi internet lalu muat ulang halaman.');
                    return;
                }
                window.grecaptcha.ready(() => {
                    window.grecaptcha.execute(siteKey, { action: actionName })
                        .then((token) => {
                            if (!token) { showErr('Gagal mendapatkan token verifikasi reCAPTCHA. Silakan coba lagi.'); return; }
                            if (tokenInput) tokenInput.value = token;
                            recForm.submit();
                        })
                        .catch(() => showErr('Terjadi kesalahan saat memverifikasi reCAPTCHA. Muat ulang halaman lalu coba kembali.'));
                });
            });
        });

        // 8) Bind zero-flash liquid morph links + silent prefetch
        root.querySelectorAll('[data-wave-nav]').forEach((link) => {
            if (link.dataset.kbBoundNav) return;
            link.dataset.kbBoundNav = '1';
            const url = link.getAttribute('href');
            if (!url) return;

            const prefetch = () => {
                if (htmlCache.has(url)) return;
                fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then((r) => (r.ok ? r.text() : null))
                    .then((txt) => { if (txt) htmlCache.set(url, txt); })
                    .catch(() => {});
            };

            link.addEventListener('pointerenter', prefetch, { passive: true });
            link.addEventListener('touchstart', prefetch, { passive: true });

            link.addEventListener('click', (e) => {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                if (reducedMotion) return;
                e.preventDefault();
                morphNavigate(url, link.dataset.waveNav || '', true);
            });
        });
    };

    // ============ ZERO-FLASH IN-PLACE LIQUID MORPH ENGINE ============
    const parsePageSnapshot = (html) => {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const nextCard = doc.querySelector('[data-wave-card]');
        const nextHeading = doc.querySelector('#kbWaveHeading');
        const nextBody = doc.querySelector('.kb-wave-body');
        if (!nextCard || !nextHeading || !nextBody) return null;
        return {
            title: doc.title,
            mode: nextCard.dataset.waveMode || 'login',
            cardStyle: nextCard.getAttribute('style') || '',
            headingHtml: nextHeading.innerHTML,
            bodyHtml: nextBody.innerHTML,
        };
    };

    const morphNavigate = async (targetUrl, hintMode, pushHistory) => {
        if (isMorphing) return;
        isMorphing = true;

        try {
            let html = htmlCache.get(targetUrl);
            if (!html) {
                const resp = await fetch(targetUrl, {
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!resp.ok) { window.location.href = targetUrl; return; }
                html = await resp.text();
                htmlCache.set(targetUrl, html);
            }

            const snap = parsePageSnapshot(html);
            if (!snap) { window.location.href = targetUrl; return; }

            const nextMode = snap.mode || hintMode || 'login';
            const dir = (MODE_ORDER[nextMode] ?? 1) >= (MODE_ORDER[activeMode] ?? 0) ? 1 : -1;

            // Start 1) Liquid S-wave curve morph + 2) Hero color crossfade + 3) Card width morph simultaneously!
            syncRecaptchaBadgeVisibility(nextMode);
            morphWaveTo(nextMode, 700);
            if (hero) {
                hero.classList.remove('kb-wave-hero--login', 'kb-wave-hero--register', 'kb-wave-hero--status');
                hero.classList.add('kb-wave-hero--' + nextMode);
            }
            card.dataset.waveMode = nextMode;
            if (snap.cardStyle) card.setAttribute('style', snap.cardStyle);

            // Animate current heading & inner body content gliding smoothly out (keep white .kb-wave-body sealed against wave!)
            const outHead = heading ? heading.animate([
                { opacity: 1, transform: 'translate3d(0, 0, 0)' },
                { opacity: 0, transform: `translate3d(${dir * -26}px, -6px, 0)` }
            ], { duration: 220, easing: 'cubic-bezier(0.4, 0, 1, 1)', fill: 'forwards' }) : null;

            const outBodyChildren = bodyEl ? Array.from(bodyEl.children).map((child) =>
                child.animate([
                    { opacity: 1, transform: 'translate3d(0, 0, 0)' },
                    { opacity: 0, transform: `translate3d(${dir * -28}px, 8px, 0)` }
                ], { duration: 220, easing: 'cubic-bezier(0.4, 0, 1, 1)', fill: 'forwards' })
            ) : [];

            await Promise.all([
                outHead ? outHead.finished : Promise.resolve(),
                ...outBodyChildren.map((a) => a.finished),
            ]);

            // Swap DOM content seamlessly (zero white page flash, zero bottom wave seam!)
            if (heading) heading.innerHTML = snap.headingHtml;
            if (bodyEl) bodyEl.innerHTML = snap.bodyHtml;
            document.title = snap.title;
            activeMode = nextMode;

            if (pushHistory && window.location.href !== new URL(targetUrl, window.location.origin).href) {
                window.history.pushState({ waveUrl: targetUrl, waveMode: nextMode }, snap.title, targetUrl);
            }

            // Re-bind all interactive widgets & prefetch links in the new DOM
            bindInteractiveControls(card);

            // Scroll smoothly to top if user was scrolled down on Register page
            if (window.scrollY > 10) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            // Cancel out-animations and glide new heading + inner form content smoothly in!
            if (outHead) outHead.cancel();

            if (heading) {
                heading.animate([
                    { opacity: 0, transform: `translate3d(${dir * 28}px, 6px, 0)` },
                    { opacity: 1, transform: 'translate3d(0, 0, 0)' }
                ], { duration: 520, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'both' });
            }

            if (bodyEl) {
                Array.from(bodyEl.children).forEach((child) => {
                    child.animate([
                        { opacity: 0, transform: `translate3d(${dir * 32}px, 14px, 0)` },
                        { opacity: 1, transform: 'translate3d(0, 0, 0)' }
                    ], { duration: 540, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'both' });
                });

                // Gentle cascade for individual form blocks inside the new page
                bodyEl.querySelectorAll('.kb-stagger').forEach((el, idx) => {
                    el.animate([
                        { opacity: 0, transform: `translate3d(0, ${14 + Math.min(idx * 3, 14)}px, 0)` },
                        { opacity: 1, transform: 'translate3d(0, 0, 0)' }
                    ], {
                        duration: 500,
                        delay: Math.min(idx * 42, 220),
                        easing: 'cubic-bezier(0.16, 1, 0.3, 1)',
                        fill: 'both'
                    });
                });
            }
        } catch (_) {
            window.location.href = targetUrl;
        } finally {
            window.setTimeout(() => { isMorphing = false; }, 260);
        }
    };

    // Browser Back / Forward button also plays the smooth liquid morph!
    window.addEventListener('popstate', () => {
        morphNavigate(window.location.href, '', false);
    });

    // Pause wave animations automatically when app/tab is backgrounded (saves battery on driver phones)
    document.addEventListener('visibilitychange', () => {
        document.body.classList.toggle('kb-page-hidden', document.hidden);
    });

    // ============ SPLASH INTRO: N + AV OPPOSING MERGE -> TOP-LEFT FLIGHT (1x per session + tap-to-skip) ============
    let splashFinished = false;
    const finishSplashImmediately = () => {
        if (splashFinished) return;
        splashFinished = true;
        card.classList.remove('is-splashing', 'is-logo-in-flight');
        card.classList.add('is-entered');
        if (splash && splash.isConnected) splash.remove();
    };

    const runSplashFlight = () => {
        if (splashFinished || !splash || !splashLogo || !splashBase || !splashN || !splashAV || !splashPT || !targetLogo) return;

        // Allow impatient users to tap anywhere on splash to skip straight into Login
        splash.addEventListener('pointerdown', finishSplashImmediately, { once: true, passive: true });
        // Safety watchdog: never block login on quirky old WebViews
        window.setTimeout(finishSplashImmediately, 2800);

        const splashRect = splash.getBoundingClientRect();
        const logoRect = splashLogo.getBoundingClientRect();
        const targetRect = targetLogo.getBoundingClientRect();

        if (!logoRect.width || !logoRect.height || !targetRect.height) {
            finishSplashImmediately();
            return;
        }

        const startX = (splashRect.width - logoRect.width) / 2;
        const startY = (splashRect.height - logoRect.height) / 2;
        const endX = targetRect.left - splashRect.left;
        const endY = targetRect.top - splashRect.top;
        const endScale = targetRect.height / logoRect.height;

        splashLogo.style.transform = `translate3d(${startX}px, ${startY}px, 0) scale(1)`;
        splashLogo.style.visibility = 'visible';

        const animN = splashN.animate([
            { opacity: 0, transform: 'translate3d(-66px, -6px, 0) scale(0.92)' },
            { opacity: 1, transform: 'translate3d(2px, 0px, 0) scale(1.01)', offset: 0.78 },
            { opacity: 1, transform: 'translate3d(0px, 0px, 0) scale(1)' }
        ], { duration: 660, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'forwards' });

        const animAV = splashAV.animate([
            { opacity: 0, transform: 'translate3d(66px, 6px, 0) scale(0.92)' },
            { opacity: 1, transform: 'translate3d(-2px, 0px, 0) scale(1.01)', offset: 0.78 },
            { opacity: 1, transform: 'translate3d(0px, 0px, 0) scale(1)' }
        ], { duration: 660, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'forwards' });

        const animPT = splashPT.animate([
            { opacity: 0, transform: 'translate3d(0px, 12px, 0)' },
            { opacity: 1, transform: 'translate3d(0px, 0px, 0)' }
        ], { duration: 480, delay: 340, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'forwards' });

        Promise.all([animN.finished, animAV.finished, animPT.finished]).then(() => {
            if (splashFinished) return;
            splashBase.style.opacity = '1';
            animN.cancel();
            animAV.cancel();
            animPT.cancel();
            splashN.style.opacity = '0';
            splashAV.style.opacity = '0';
            splashPT.style.opacity = '0';

            const pulse = splashLogo.animate([
                { transform: `translate3d(${startX}px, ${startY}px, 0) scale(1)` },
                { transform: `translate3d(${startX - logoRect.width * 0.018}px, ${startY - logoRect.height * 0.018}px, 0) scale(1.036)` },
                { transform: `translate3d(${startX}px, ${startY}px, 0) scale(1)` }
            ], { duration: 280, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'forwards' });

            pulse.finished.then(() => {
                if (splashFinished) return;
                splash.classList.add('is-flying');

                const flight = splashLogo.animate([
                    { transform: `translate3d(${startX}px, ${startY}px, 0) scale(1)` },
                    { transform: `translate3d(${endX}px, ${endY}px, 0) scale(${endScale})` }
                ], { duration: 880, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'forwards' });

                if (splashBg) {
                    splashBg.animate([
                        { opacity: 1 },
                        { opacity: 0 }
                    ], { duration: 740, delay: 40, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'forwards' });
                }

                card.classList.remove('is-splashing');
                card.classList.add('is-logo-in-flight', 'is-entered');

                flight.finished.then(() => {
                    if (splashFinished) return;
                    splashFinished = true;
                    card.classList.remove('is-logo-in-flight');
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            if (splash && splash.isConnected) splash.remove();
                        });
                    });
                });
            });
        });
    };

    // Initial boot
    bindInteractiveControls(card);

    // Warm prefetch of linked wave pages right after idle so click morph is 0ms instant!
    window.setTimeout(() => {
        card.querySelectorAll('[data-wave-nav]').forEach((link) => {
            const url = link.getAttribute('href');
            if (url && !htmlCache.has(url)) {
                fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then((r) => (r.ok ? r.text() : null))
                    .then((txt) => { if (txt) htmlCache.set(url, txt); })
                    .catch(() => {});
            }
        });
    }, 900);

    let splashAlreadyShown = false;
    try {
        splashAlreadyShown = sessionStorage.getItem('kb_splash_shown') === '1';
    } catch (_) {}

    if (splash && splashLogo && targetLogo) {
        if (splashAlreadyShown || reducedMotion || typeof splashLogo.animate !== 'function') {
            finishSplashImmediately();
        } else {
            try { sessionStorage.setItem('kb_splash_shown', '1'); } catch (_) {}
            card.classList.add('is-splashing');
            const start = () => requestAnimationFrame(() => requestAnimationFrame(runSplashFlight));
            const loaders = [splashBase, targetLogo]
                .filter((img) => img && typeof img.decode === 'function')
                .map((img) => img.decode().catch(() => {}));
            Promise.all(loaders).then(start).catch(start);
        }
    } else {
        requestAnimationFrame(() => card.classList.add('is-entered'));
    }
})();
</script>
@endpush
@endonce
