{{-- Gaya tampilan ramah pengguna + animasi wave modern (Login, Pendaftaran Mitra Driver, & Cek Status) --}}
@once
@push('styles')
<style>
    @view-transition {
        navigation: auto;
    }

    /* ============ WAVE AUTH WRAPPER & CARD ============ */
    .kb-auth-wrapper.kb-wave-wrapper {
        min-height: 100vh;
        min-height: 100dvh;
        background:
            radial-gradient(circle at 18% 15%, rgba(20, 184, 166, 0.28) 0%, transparent 46%),
            radial-gradient(circle at 86% 85%, rgba(234, 179, 8, 0.14) 0%, transparent 45%),
            linear-gradient(155deg, #07111a 0%, #0d2a33 52%, #134e4a 100%);
        padding: 1.75rem 1.25rem;
        align-items: center;
        justify-content: center;
    }

    .kb-auth-card.kb-wave-card {
        position: relative;
        isolation: isolate;
        padding: 0 !important;
        border-radius: 28px;
        overflow: hidden;
        background: #ffffff;
        box-shadow:
            0 28px 65px -15px rgba(2, 12, 20, 0.58),
            0 0 0 1px rgba(255, 255, 255, 0.12);
        transition:
            max-width 0.68s cubic-bezier(0.22, 1, 0.36, 1),
            transform 0.38s cubic-bezier(0.22, 1, 0.36, 1),
            opacity 0.32s ease;
    }

    /* Sembunyikan badge melayang Google reCAPTCHA v3 (resmi diizinkan Google karena teks Privasi & Ketentuan tampil jelas di bawah tombol submit) */
    .grecaptcha-badge {
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }

    .kb-wave-body {
        padding: 0.95rem 2rem 1.85rem;
        margin-top: -3px;
        background: #ffffff;
        position: relative;
        z-index: 3;
    }
    .kb-wave-body > * {
        transition: transform 0.82s cubic-bezier(0.16, 1, 0.3, 1) 0.08s, opacity 0.56s ease 0.08s;
    }
    .kb-wave-card.is-splashing .kb-wave-body > * {
        transform: translateY(42px);
        opacity: 0;
    }
    .kb-wave-card.is-splashing .kb-wave-heading {
        transform: translateY(22px);
        opacity: 0;
    }

    .kb-wave-alert {
        font-size: 0.98rem !important;
        border-radius: 14px !important;
        padding: 0.85rem 1rem !important;
        margin-bottom: 1.15rem !important;
    }

    @media (max-width: 575.98px) {
        .kb-auth-wrapper.kb-wave-wrapper {
            padding: 0;
            align-items: stretch;
            background: #ffffff;
        }
        .kb-auth-card.kb-wave-card {
            max-width: 100% !important;
            min-height: 100vh;
            min-height: 100dvh;
            border-radius: 0;
            box-shadow: none;
            display: flex;
            flex-direction: column;
        }
        .kb-wave-body {
            padding: 0.55rem 1.15rem 1.25rem;
            flex: 1 0 auto;
        }
    }

    /* ============ SPLASH INTRO & 60FPS GPU LOGO FLIGHT ============ */
    .kb-wave-splash {
        position: absolute;
        inset: 0;
        z-index: 40;
        overflow: hidden;
        pointer-events: auto;
    }
    .kb-wave-splash.is-flying {
        pointer-events: none;
    }
    .kb-wave-splash-bg {
        position: absolute;
        inset: 0;
        background: linear-gradient(155deg, #0b3b39 0%, #0f766e 56%, #14b8a6 100%);
        will-change: opacity;
    }
    .kb-wave-splash-stage {
        position: absolute;
        left: 0;
        top: 0;
        z-index: 2;
        height: 82px;
        display: inline-block;
        transform-origin: left top;
        backface-visibility: hidden;
        will-change: transform;
        visibility: hidden;
        filter: drop-shadow(0 8px 20px rgba(0, 0, 0, 0.25));
    }
    .kb-splash-part {
        display: block;
        height: 82px;
        width: auto;
        max-width: 250px;
        object-fit: contain;
        backface-visibility: hidden;
        will-change: transform, opacity;
        pointer-events: none;
        user-select: none;
    }
    .kb-splash-part--base {
        position: relative;
        opacity: 0;
    }
    .kb-splash-part--n,
    .kb-splash-part--av,
    .kb-splash-part--pt {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
    }
    /* Potongan presisi piksel dari logo-nav-light.png (640x245): celah bersih tanpa memotong 1 piksel pun */
    .kb-splash-part--n {
        clip-path: polygon(0% 0%, 41.8% 0%, 41.8% 54%, 40.8% 56%, 37.6% 60%, 34.8% 64%, 31.9% 68%, 29.5% 70%, 21% 84.5%, 0% 84.5%);
    }
    .kb-splash-part--av {
        clip-path: polygon(41.8% 0%, 100% 0%, 100% 84.5%, 21% 84.5%, 29.5% 70%, 31.9% 68%, 34.8% 64%, 37.6% 60%, 40.8% 56%, 41.8% 54%);
    }
    .kb-splash-part--pt {
        clip-path: inset(84.5% 0% 0% 0%);
    }

    /* Sembunyikan logo target selama logo splash masih terbang menuju pojok kiri atas */
    .kb-wave-card.is-splashing .kb-wave-brand,
    .kb-wave-card.is-logo-in-flight .kb-wave-brand {
        opacity: 0 !important;
    }
    .kb-wave-card.is-splashing .kb-wave-home-pill {
        opacity: 0;
        transform: translateY(-6px);
    }

    /* ============ LIVING WAVE HERO HEADER ============ */
    .kb-wave-hero {
        position: relative;
        min-height: 226px;
        padding: 1.35rem 2rem 4.1rem;
        color: #ffffff;
        overflow: hidden;
        background: #0d2934;
        transition: background 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .kb-wave-hero--register {
        min-height: 214px;
        padding-bottom: 3.9rem;
        background: #0f766e;
    }
    .kb-wave-hero--status {
        min-height: 204px;
        padding-bottom: 3.7rem;
        background: #134e4a;
    }

    .kb-wave-art {
        position: absolute;
        inset: -2px;
        width: calc(100% + 4px);
        height: calc(100% + 4px);
        display: block;
        pointer-events: none;
        z-index: 0;
        opacity: 0;
        transition: opacity 0.72s cubic-bezier(0.22, 1, 0.36, 1);
        will-change: opacity;
    }
    .kb-wave-hero--login .kb-wave-art--login,
    .kb-wave-hero--register .kb-wave-art--register,
    .kb-wave-hero--status .kb-wave-art--status {
        opacity: 1;
    }

    .kb-wave-ribbon {
        transform-box: fill-box;
        transform-origin: center;
        animation-play-state: paused;
    }
    .kb-wave-hero--login .kb-wave-art--login .kb-wave-ribbon,
    .kb-wave-hero--register .kb-wave-art--register .kb-wave-ribbon,
    .kb-wave-hero--status .kb-wave-art--status .kb-wave-ribbon {
        animation-play-state: running;
    }
    body.kb-page-hidden .kb-wave-ribbon {
        animation-play-state: paused !important;
    }
    .kb-wave-ribbon--1 {
        animation: kbWaveDriftA 11s ease-in-out infinite alternate;
    }
    .kb-wave-ribbon--2 {
        animation: kbWaveDriftB 14s ease-in-out infinite alternate;
    }
    .kb-wave-ribbon--3 {
        animation: kbWaveDriftC 9s ease-in-out infinite alternate;
    }

    @keyframes kbWaveDriftA {
        0% { transform: translate3d(-14px, 0px, 0) scale(1.02, 1); }
        100% { transform: translate3d(18px, -10px, 0) scale(1.05, 1.04); }
    }
    @keyframes kbWaveDriftB {
        0% { transform: translate3d(16px, 6px, 0) scale(1.04, 1); }
        100% { transform: translate3d(-18px, -8px, 0) scale(1.01, 1.06); }
    }
    @keyframes kbWaveDriftC {
        0% { transform: translate3d(-10px, 8px, 0) scale(1.03, 1); }
        100% { transform: translate3d(14px, -6px, 0) scale(1.06, 1.03); }
    }

    .kb-wave-topbar {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1.75rem;
    }
    .kb-wave-brand {
        display: inline-flex;
        align-items: center;
        text-decoration: none;
    }
    .kb-wave-brand-logo {
        height: 40px;
        width: auto;
        max-width: 190px;
        object-fit: contain;
        display: block;
        filter: drop-shadow(0 2px 8px rgba(0, 0, 0, 0.22));
    }
    .kb-wave-home-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.4rem 0.85rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.22);
        color: #ffffff;
        font-size: 0.88rem;
        font-weight: 600;
        text-decoration: none;
        backdrop-filter: blur(8px);
        transition: background 0.2s ease, transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.35s ease;
        flex-shrink: 0;
    }
    .kb-wave-home-pill:hover {
        background: rgba(255, 255, 255, 0.24);
        color: #ffffff;
        transform: translateX(-2px);
    }

    .kb-wave-heading {
        position: relative;
        z-index: 2;
        transition: transform 0.78s cubic-bezier(0.16, 1, 0.3, 1) 0.12s, opacity 0.55s ease 0.12s;
    }
    .kb-wave-title {
        font-size: 1.9rem;
        font-weight: 800;
        color: #ffffff;
        letter-spacing: -0.02em;
        line-height: 1.15;
        margin: 0 0 0.4rem;
        text-shadow: 0 2px 14px rgba(0, 0, 0, 0.22);
    }
    .kb-wave-subtitle {
        font-size: 0.98rem;
        color: rgba(255, 255, 255, 0.88);
        margin: 0;
        line-height: 1.48;
        max-width: 46ch;
    }
    @media (max-width: 575.98px) {
        .kb-wave-title {
            font-size: 1.72rem;
        }
    }

    /* Liquid S-curve bottom cutout — terkunci rapat ke bawah agar nol garis sambungan di semua DPI & transisi */
    .kb-wave-cut {
        position: absolute;
        left: -2px;
        right: -2px;
        bottom: -3px;
        width: calc(100% + 4px);
        height: 60px;
        display: block;
        z-index: 2;
        pointer-events: none;
    }

    /* ============ STAGGERED ENTER & MORPH TRANSITIONS ============ */
    .kb-wave-card .kb-stagger {
        opacity: 0;
        transform: translateY(18px);
        transition:
            opacity 0.46s cubic-bezier(0.22, 1, 0.36, 1),
            transform 0.52s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .kb-wave-card.is-entered .kb-stagger {
        opacity: 1;
        transform: translateY(0);
    }
    .kb-wave-card.is-entered .kb-stagger[data-delay="1"] { transition-delay: 0.04s; }
    .kb-wave-card.is-entered .kb-stagger[data-delay="2"] { transition-delay: 0.09s; }
    .kb-wave-card.is-entered .kb-stagger[data-delay="3"] { transition-delay: 0.14s; }
    .kb-wave-card.is-entered .kb-stagger[data-delay="4"] { transition-delay: 0.19s; }
    .kb-wave-card.is-entered .kb-stagger[data-delay="5"] { transition-delay: 0.24s; }
    .kb-wave-card.is-entered .kb-stagger[data-delay="6"] { transition-delay: 0.29s; }

    .kb-wave-card.is-morph-enter .kb-wave-heading {
        opacity: 0;
        transform: translateY(14px);
    }
    .kb-wave-card.is-morph-enter .kb-wave-hero--register .kb-wave-cut {
        transform: scaleX(1);
    }
    .kb-wave-card.is-morph-enter .kb-wave-hero--login .kb-wave-cut {
        transform: scaleX(-1);
    }

    /* Outgoing morph when clicking Daftar <-> Masuk */
    .kb-wave-card.is-morphing-out .kb-wave-heading {
        opacity: 0;
        transform: translateY(-14px);
    }
    .kb-wave-card.is-morphing-out .kb-wave-body {
        opacity: 0;
        transform: translateY(18px);
        transition: opacity 0.28s ease, transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .kb-wave-card.is-morphing-out.to-register .kb-wave-cut {
        transform: scaleX(-1);
    }
    .kb-wave-card.is-morphing-out.to-login .kb-wave-cut {
        transform: scaleX(1);
    }
    .kb-wave-card.is-morphing-out.to-register .kb-wave-art {
        filter: hue-rotate(-6deg) brightness(1.18) saturate(1.15);
        transition: filter 0.35s ease;
    }
    .kb-wave-card.is-morphing-out.to-login .kb-wave-art {
        filter: brightness(0.75) saturate(0.95);
        transition: filter 0.35s ease;
    }

    @media (prefers-reduced-motion: reduce) {
        .kb-wave-ribbon { animation: none !important; }
        .kb-wave-splash { display: none !important; }
        .kb-wave-card .kb-stagger { opacity: 1 !important; transform: none !important; transition: none !important; }
        .kb-friendly .kb-f-btn::after,
        .kb-friendly .kb-f-btn-secondary::after { animation: none !important; display: none !important; }
    }

    /* ============ ELDER-FRIENDLY MODERN INPUTS & CONTROLS ============ */
    .kb-friendly {
        font-size: 1.0625rem;
        color: #1e293b;
        line-height: 1.55;
    }

    /* Judul (fallback untuk halaman non-wave) */
    .kb-friendly .kb-f-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.35rem;
        line-height: 1.3;
    }
    .kb-friendly .kb-f-subtitle {
        font-size: 1rem;
        color: #475569;
        margin-bottom: 1.5rem;
    }

    /* Label & Input modern soft-pill */
    .kb-friendly .form-label {
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.42rem;
    }
    .kb-friendly .form-label .kb-req {
        color: #dc2626;
        font-weight: 700;
    }
    .kb-friendly .form-label .kb-opt {
        font-weight: 500;
        color: #64748b;
        font-size: 0.86rem;
    }
    .kb-friendly .form-control,
    .kb-friendly .form-select {
        font-size: 1.05rem;
        min-height: 54px;
        padding: 0.72rem 1rem;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        color: #0f172a;
        background-color: #f8fafc;
        transition: border-color 0.2s ease, box-shadow 0.22s ease, background-color 0.2s ease, transform 0.18s ease;
    }
    .kb-friendly .form-select {
        padding-right: 2.5rem;
        background-position: right 0.95rem center;
    }
    .kb-friendly textarea.form-control {
        min-height: 98px;
    }
    .kb-friendly .form-control::placeholder {
        color: #94a3b8;
    }
    .kb-friendly .form-control:hover:not(:focus),
    .kb-friendly .form-select:hover:not(:focus) {
        border-color: #94a3b8;
        background-color: #ffffff;
    }
    .kb-friendly .form-control:focus,
    .kb-friendly .form-select:focus {
        background-color: #ffffff;
        border-color: #0f766e;
        box-shadow: 0 0 0 4px rgba(15, 118, 110, 0.15), 0 6px 16px -8px rgba(15, 118, 110, 0.28);
    }
    .kb-friendly .form-control.is-invalid,
    .kb-friendly .form-select.is-invalid {
        border-color: #dc2626;
        background-color: #fffafa;
    }
    .kb-friendly .form-control.is-valid {
        border-color: #16a34a;
        background-color: #f7fef9;
    }
    .kb-friendly .form-text,
    .kb-friendly .invalid-feedback {
        font-size: 0.89rem !important;
        margin-top: 0.35rem;
    }
    .kb-friendly .invalid-feedback {
        font-weight: 500;
    }

    /* Input dengan ikon */
    .kb-friendly .kb-f-icon-input {
        position: relative;
    }
    .kb-friendly .kb-f-icon-input > .bi {
        position: absolute;
        left: 1.05rem;
        top: 50%;
        transform: translateY(-50%);
        font-size: 1.22rem;
        color: #64748b;
        pointer-events: none;
        z-index: 5;
        transition: color 0.2s ease, transform 0.2s ease;
    }
    .kb-friendly .kb-f-icon-input:focus-within > .bi {
        color: #0f766e;
        transform: translateY(-50%) scale(1.08);
    }
    .kb-friendly .kb-f-icon-input > .form-control {
        padding-left: 3rem;
    }
    .kb-friendly .kb-f-icon-input .kb-f-eye {
        position: absolute;
        right: 0.45rem;
        top: 50%;
        transform: translateY(-50%);
        z-index: 5;
        border: 0;
        background: #eef2f6;
        color: #334155;
        border-radius: 11px;
        padding: 0.45rem 0.78rem;
        font-size: 0.92rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        transition: background 0.18s ease, color 0.18s ease;
    }
    .kb-friendly .kb-f-icon-input .kb-f-eye:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .kb-friendly .kb-f-icon-input.has-eye > .form-control {
        padding-right: 6.7rem;
    }

    /* Checkbox */
    .kb-friendly .kb-f-check {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        font-size: 0.98rem;
        cursor: pointer;
        user-select: none;
        color: #334155;
    }
    .kb-friendly .kb-f-check input {
        width: 1.32rem;
        height: 1.32rem;
        margin: 0;
        accent-color: #0f766e;
        cursor: pointer;
        flex-shrink: 0;
    }

    /* Tombol utama gradient elegan + animasi kilatan (shimmer sweep) saat hover */
    .kb-friendly .kb-f-btn {
        position: relative;
        overflow: hidden;
        min-height: 56px;
        font-size: 1.12rem;
        font-weight: 700;
        border-radius: 16px;
        border: 0;
        background: linear-gradient(135deg, #0f766e 0%, #134e4a 100%);
        box-shadow: 0 12px 24px -8px rgba(15, 118, 110, 0.48);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.55rem;
        letter-spacing: 0.01em;
        transition: transform 0.18s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, filter 0.2s ease;
    }
    .kb-friendly .kb-f-btn:hover:not(:disabled) {
        filter: brightness(1.06);
        transform: translateY(-1px);
        box-shadow: 0 16px 28px -8px rgba(15, 118, 110, 0.56);
    }
    .kb-friendly .kb-f-btn:active:not(:disabled) {
        transform: translateY(1px) scale(0.985);
    }
    .kb-friendly .kb-f-btn.btn-warning {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #ffffff;
        box-shadow: 0 12px 24px -8px rgba(217, 119, 6, 0.42);
    }
    .kb-friendly .kb-f-btn .bi {
        font-size: 1.28rem;
    }

    .kb-friendly .kb-f-btn-secondary {
        position: relative;
        overflow: hidden;
        min-height: 52px;
        font-size: 1.03rem;
        font-weight: 600;
        border-radius: 15px;
        border-width: 1.5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        transition: transform 0.16s ease, background-color 0.22s ease, border-color 0.22s ease, color 0.22s ease, box-shadow 0.22s ease;
    }
    .kb-friendly .kb-f-btn-secondary.btn-outline-primary {
        color: #0f766e;
        border-color: #0f766e;
        background-color: #ffffff;
    }
    .kb-friendly .kb-f-btn-secondary.btn-outline-primary:hover,
    .kb-friendly .kb-f-btn-secondary.btn-outline-primary:focus-visible,
    .kb-friendly .kb-f-btn-secondary.btn-outline-primary:active {
        color: #ffffff !important;
        background-color: #0f766e !important;
        border-color: #0f766e !important;
        box-shadow: 0 10px 22px -8px rgba(15, 118, 110, 0.45);
    }

    /* Efek kilatan cahaya diagonal menyapu tombol saat kursor diarahkan */
    .kb-friendly .kb-f-btn::after,
    .kb-friendly .kb-f-btn-secondary::after {
        content: '';
        position: absolute;
        top: -25%;
        left: -65%;
        width: 48%;
        height: 150%;
        background: linear-gradient(
            115deg,
            rgba(255, 255, 255, 0) 0%,
            rgba(255, 255, 255, 0.14) 28%,
            rgba(255, 255, 255, 0.48) 50%,
            rgba(255, 255, 255, 0.14) 72%,
            rgba(255, 255, 255, 0) 100%
        );
        transform: skewX(-24deg) translate3d(0, 0, 0);
        pointer-events: none;
        opacity: 0;
        will-change: transform, opacity;
    }
    .kb-friendly .kb-f-btn-secondary.btn-light::after {
        background: linear-gradient(
            115deg,
            rgba(15, 118, 110, 0) 0%,
            rgba(15, 118, 110, 0.08) 32%,
            rgba(20, 184, 166, 0.22) 50%,
            rgba(15, 118, 110, 0.08) 68%,
            rgba(15, 118, 110, 0) 100%
        );
    }
    .kb-friendly .kb-f-btn:hover:not(:disabled)::after,
    .kb-friendly .kb-f-btn:focus-visible:not(:disabled)::after,
    .kb-friendly .kb-f-btn-secondary:hover::after,
    .kb-friendly .kb-f-btn-secondary:focus-visible::after {
        animation: kbBtnShimmer 1.15s cubic-bezier(0.37, 0, 0.63, 1) forwards;
    }
    @keyframes kbBtnShimmer {
        0% {
            opacity: 0;
            transform: skewX(-24deg) translate3d(-10%, 0, 0);
        }
        15% {
            opacity: 0.95;
        }
        80% {
            opacity: 0.85;
        }
        100% {
            opacity: 0;
            transform: skewX(-24deg) translate3d(350%, 0, 0);
        }
    }
    .kb-friendly .kb-f-btn-secondary:hover {
        transform: translateY(-1px);
    }
    .kb-friendly .kb-f-btn-secondary:active {
        transform: scale(0.985);
    }

    .kb-friendly a.kb-f-link {
        font-size: 0.98rem;
        font-weight: 600;
        color: #0f766e;
        text-decoration: none;
    }
    .kb-friendly a.kb-f-link:hover {
        color: #134e4a;
        text-decoration: underline;
    }

    /* Pemisah & kotak ajakan */
    .kb-friendly .kb-f-divider {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        margin: 1.45rem 0 1.15rem;
        color: #94a3b8;
        font-size: 0.86rem;
        font-weight: 600;
    }
    .kb-friendly .kb-f-divider::before,
    .kb-friendly .kb-f-divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: #e2e8f0;
    }

    .kb-friendly .kb-f-cta {
        background: linear-gradient(180deg, #f0fdfa 0%, #f8fafc 100%);
        border: 1.5px solid #99f6e4;
        border-radius: 18px;
        padding: 1.15rem;
    }
    .kb-friendly .kb-f-cta-title {
        font-size: 1.04rem;
        font-weight: 700;
        color: #134e4a;
        margin-bottom: 0.2rem;
    }
    .kb-friendly .kb-f-cta-text {
        font-size: 0.94rem;
        color: #475569;
        margin-bottom: 0.85rem;
    }

    .kb-friendly .kb-f-switch-line {
        text-align: center;
        margin-top: 1.25rem;
        font-size: 0.98rem;
        color: #475569;
    }
    .kb-friendly .kb-f-switch-line a {
        color: #0f766e;
        font-weight: 700;
        text-decoration: none;
        margin-left: 0.25rem;
    }
    .kb-friendly .kb-f-switch-line a:hover {
        text-decoration: underline;
    }

    /* Bagian bernomor (langkah) */
    .kb-friendly .kb-f-section {
        border: 1.5px solid #e2e8f0;
        border-radius: 18px;
        padding: 1.25rem;
        margin-bottom: 1.15rem;
        background: #ffffff;
        box-shadow: 0 4px 14px -8px rgba(15, 23, 42, 0.08);
    }
    @media (max-width: 575.98px) {
        .kb-friendly .kb-f-section {
            padding: 1rem 0.92rem;
        }
    }
    .kb-friendly .kb-f-section-head {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        margin-bottom: 1.1rem;
        padding-bottom: 0.85rem;
        border-bottom: 1.5px dashed #e2e8f0;
    }
    .kb-friendly .kb-f-step {
        width: 42px;
        height: 42px;
        border-radius: 14px;
        background: linear-gradient(135deg, #0f766e 0%, #134e4a 100%);
        color: #ffffff;
        font-size: 1.18rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 6px 14px -6px rgba(15, 118, 110, 0.55);
    }
    .kb-friendly .kb-f-section-title {
        font-size: 1.18rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        line-height: 1.25;
    }
    .kb-friendly .kb-f-section-desc {
        font-size: 0.91rem;
        color: #64748b;
        margin: 0.15rem 0 0;
    }

    /* Langkah ringkas di atas (selalu 1 baris 3 kolom di desktop & mobile) */
    .kb-friendly .kb-f-steps-info {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.5rem;
        margin-bottom: 1.25rem;
    }
    .kb-friendly .kb-f-steps-info span {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        background: #f0fdfa;
        border: 1.5px solid #ccfbf1;
        border-radius: 14px;
        padding: 0.52rem 0.65rem;
        font-size: 0.9rem;
        font-weight: 600;
        color: #134e4a;
        text-align: center;
        line-height: 1.25;
    }
    .kb-friendly .kb-f-steps-info b {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #0f766e;
        color: #fff;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    @media (max-width: 575.98px) {
        .kb-friendly .kb-f-steps-info {
            gap: 0.4rem;
        }
        .kb-friendly .kb-f-steps-info span {
            flex-direction: column;
            gap: 0.3rem;
            padding: 0.55rem 0.35rem;
            font-size: 0.82rem;
        }
    }

    /* Kotak unggah berkas */
    .kb-friendly .kb-f-upload {
        position: relative;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        border: 2px dashed #94a3b8;
        border-radius: 16px;
        padding: 0.9rem 1rem;
        background: #f8fafc;
        cursor: pointer;
        transition: all 0.18s ease;
        min-height: 78px;
        margin: 0;
    }
    .kb-friendly .kb-f-upload:hover {
        border-color: #0f766e;
        background: #f0fdfa;
        transform: translateY(-1px);
    }
    .kb-friendly .kb-f-upload input[type="file"] {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
        width: 100%;
        height: 100%;
    }
    .kb-friendly .kb-f-upload-icon {
        width: 46px;
        height: 46px;
        border-radius: 13px;
        background: #e2e8f0;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
        transition: background 0.18s ease, color 0.18s ease;
    }
    .kb-friendly .kb-f-upload-text {
        min-width: 0;
        flex: 1 1 0%;
    }
    .kb-friendly .kb-f-upload-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
        display: block;
    }
    .kb-friendly .kb-f-upload-hint {
        font-size: 0.86rem;
        color: #64748b;
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .kb-friendly .kb-f-upload.is-filled {
        border-style: solid;
        border-color: #16a34a;
        background: #f0fdf4;
    }
    .kb-friendly .kb-f-upload.is-filled .kb-f-upload-icon {
        background: #16a34a;
        color: #ffffff;
    }
    .kb-friendly .kb-f-upload.is-filled .kb-f-upload-hint {
        color: #15803d;
        font-weight: 600;
    }
    .kb-friendly .kb-f-upload.is-error {
        border-color: #dc2626;
        background: #fef2f2;
    }

    /* Chip trayek lebih besar (juga selalu siap saat morph dari Login -> Register) */
    .kb-friendly .kb-route-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 1rem;
        font-weight: 500;
        padding: 0.6rem 1.1rem;
        border: 1.5px solid #cbd5e1;
        min-height: 48px;
        border-radius: 14px;
        background: #ffffff;
        color: #334155;
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
    }
    .kb-friendly .kb-route-chip:hover {
        border-color: #0f766e;
        background: #f8fafc;
    }
    .kb-friendly .kb-route-chip.is-checked {
        border-color: #0f766e;
        background: #e6f4f1;
        color: #0f3d3a;
        font-weight: 600;
    }
    .kb-friendly .kb-route-chip input[type="checkbox"] {
        accent-color: #0f766e;
        width: 20px;
        height: 20px;
        margin: 0;
        cursor: pointer;
    }

    /* ============ COMPACT MOBILE FIT (proporsional, seimbang atas-bawah, pas 1 layar HP) ============ */
    @media (max-width: 575.98px) {
        .kb-wave-hero {
            min-height: 194px;
            padding: 1.15rem 1.2rem 3.15rem;
        }
        .kb-wave-hero--register {
            min-height: 194px;
            padding: 1.1rem 1.2rem 3.15rem;
        }
        .kb-wave-hero--status {
            min-height: 184px;
            padding: 1.05rem 1.2rem 3rem;
        }
        .kb-wave-topbar {
            margin-bottom: 1.15rem;
        }
        .kb-wave-brand-logo {
            height: 37px;
            filter: none;
        }
        .kb-wave-splash-stage {
            filter: none;
        }
        .kb-wave-home-pill {
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
            background: rgba(7, 24, 32, 0.34);
        }
        .kb-wave-title {
            font-size: 1.62rem;
            margin-bottom: 0.24rem;
        }
        .kb-wave-subtitle {
            font-size: 0.92rem;
            line-height: 1.4;
        }
        .kb-wave-cut {
            height: 46px;
        }
        .kb-wave-body {
            padding: 0.85rem 1.2rem 1.15rem;
        }
        .kb-wave-card[data-wave-mode="login"] .kb-friendly .form-label {
            font-size: 0.95rem;
            margin-bottom: 0.3rem;
        }
        .kb-wave-card[data-wave-mode="login"] .kb-friendly .form-control {
            min-height: 49px;
            padding-top: 0.58rem;
            padding-bottom: 0.58rem;
            border-radius: 14px;
            font-size: 1rem;
        }
        .kb-wave-card[data-wave-mode="login"] .kb-friendly .mb-3 {
            margin-bottom: 0.8rem !important;
        }
        .kb-wave-card[data-wave-mode="login"] .kb-friendly .mb-4 {
            margin-bottom: 1rem !important;
        }
        .kb-wave-card[data-wave-mode="login"] .kb-friendly .kb-f-btn {
            min-height: 51px;
            font-size: 1.06rem;
            border-radius: 15px;
        }
        .kb-wave-card[data-wave-mode="login"] .kb-friendly .kb-f-divider {
            margin: 0.95rem 0 0.85rem;
        }
        .kb-wave-card[data-wave-mode="login"] .kb-friendly .kb-f-btn-secondary {
            min-height: 46px;
            font-size: 0.98rem;
            border-radius: 14px;
        }

        /* Khusus Android APK (layar penuh tanpa address bar browser): isi proporsional seluruh tinggi layar */
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-wave-hero {
            min-height: 236px;
            padding: 1.5rem 1.25rem 3.55rem;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-wave-topbar {
            margin-bottom: 1.65rem;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-wave-brand-logo {
            height: 40px;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-wave-title {
            font-size: 1.75rem;
            margin-bottom: 0.3rem;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-wave-subtitle {
            font-size: 0.96rem;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-wave-cut {
            height: 54px;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-wave-body {
            padding: 1.25rem 1.25rem 1.6rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-friendly .form-label {
            font-size: 0.98rem;
            margin-bottom: 0.38rem;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-friendly .form-control {
            min-height: 53px;
            font-size: 1.03rem;
            border-radius: 15px;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-friendly .mb-3 {
            margin-bottom: 1rem !important;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-friendly .mb-4 {
            margin-bottom: 1.25rem !important;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-friendly .kb-f-btn {
            min-height: 55px;
            font-size: 1.1rem;
            border-radius: 16px;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-friendly .kb-f-divider {
            margin: 1.25rem 0 1.1rem;
        }
        body.kb-native-apk .kb-wave-card[data-wave-mode="login"] .kb-friendly .kb-f-btn-secondary {
            min-height: 50px;
            font-size: 1.01rem;
            border-radius: 15px;
        }
    }
</style>
@endpush
@endonce
