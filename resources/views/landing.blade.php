@php
    $orgName = \App\Support\SettingsRepository::get('organization_name', 'PT Natyarzaav');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Portal resmi PT Natyarzaav (Natyarzaav Outsourcing) untuk presensi lapangan mitra driver, rekrutmen, kontrak kemitraan, dan verifikasi sertifikat.">
    <title>Natyarzaav Outsourcing — Portal Operasional &amp; Kemitraan Driver</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-nav-mark-dark.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="kb-lp-body">

<header class="kb-lp-header" id="kbLpHeader">
    <div class="kb-lp-container">
        <div class="kb-lp-nav-inner">
            <a href="{{ route('home') }}" class="kb-lp-brand" aria-label="PT. Natyarza Artha Vardhana">
                <img src="{{ asset('images/logo-nav-dark.png') }}" alt="PT. Natyarza Artha Vardhana" style="height: 38px; width: auto; max-width: 195px; object-fit: contain;">
            </a>

            <nav class="kb-lp-nav-links" aria-label="Navigasi utama">
                <a href="#layanan" class="kb-lp-nav-link">Ruang Lingkup</a>
                <a href="#rekrutmen" class="kb-lp-nav-link">Alur Kemitraan</a>
                <a href="#peran" class="kb-lp-nav-link">Akses Pengguna</a>
            </nav>

            <div class="kb-lp-nav-actions">
                <a href="{{ route('recruitment.public.status') }}" class="kb-lp-btn kb-lp-btn-ghost d-none d-sm-inline-flex">
                    Cek Lamaran
                </a>
                <a href="{{ route('login') }}" class="kb-lp-btn kb-lp-btn-primary">
                    Masuk <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
                <button type="button" class="kb-lp-mobile-toggle" id="kbLpMenuBtn" aria-expanded="false" aria-controls="kbLpMobileMenu" aria-label="Buka menu navigasi">
                    <i class="bi bi-list fs-5"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="kb-lp-mobile-menu" id="kbLpMobileMenu">
        <a href="#layanan">Ruang Lingkup Sistem</a>
        <a href="#rekrutmen">Alur Rekrutmen Mitra</a>
        <a href="#peran">Akses Pengguna</a>
        <a href="{{ route('recruitment.public.create') }}">Daftar Mitra Driver</a>
        <a href="{{ route('recruitment.public.status') }}">Cek Status Lamaran</a>
        <a href="{{ route('register.public') }}">Pendaftaran Mandiri</a>
    </div>
</header>

<main>
    {{-- Hero --}}
    <section class="kb-lp-hero">
        <div class="kb-lp-container">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="kb-lp-eyebrow kb-lp-mono">
                        <span class="kb-lp-eyebrow-rule" aria-hidden="true"></span>
                        <span>PT Natyarzaav · Portal Operasional Outsourcing</span>
                    </div>

                    <h1 class="kb-lp-h1">
                        Operasional tertib untuk setiap trayek dan mitra driver.
                    </h1>

                    <p class="kb-lp-lead">
                        Sistem kerja terpadu {{ $orgName }} untuk pencatatan presensi lapangan berbasis lokasi dan wajah, pendaftaran rekrutmen calon mitra, hingga pengelolaan kontrak serta sertifikat resmi.
                    </p>

                    <div class="kb-lp-hero-actions">
                        <a href="{{ route('login') }}" class="kb-lp-btn kb-lp-btn-primary kb-lp-btn-lg">
                            Masuk ke Sistem <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        </a>
                        <a href="{{ route('recruitment.public.create') }}" class="kb-lp-btn kb-lp-btn-outline kb-lp-btn-lg">
                            Daftar Mitra Driver
                        </a>
                    </div>

                    <div class="kb-lp-hero-meta">
                        <span>Sudah mengajukan lamaran?</span>
                        <a href="{{ route('recruitment.public.status') }}" class="kb-lp-inline-link">
                            Cek status berkas &amp; seleksi <i class="bi bi-arrow-up-right small" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="kb-lp-preview-frame" aria-label="Gambaran antarmuka operasional PT Natyarzaav">
                        <div class="kb-lp-preview-topbar kb-lp-mono">
                            <span><span class="kb-lp-live-dot" aria-hidden="true"></span>OPERASIONAL HARIAN</span>
                            <span id="kbLpClock">{{ now()->timezone('Asia/Jakarta')->format('H:i') }} WIB</span>
                        </div>

                        <div class="kb-lp-sheet">
                            <div class="kb-lp-sheet-head">
                                <div>
                                    <div class="kb-lp-sheet-title">Presensi Lapangan Mitra</div>
                                    <div class="kb-lp-sheet-sub kb-lp-mono">Jadwal Harian · 06:00 – 15:00 WIB</div>
                                </div>
                                <span class="kb-lp-status-pill">Siap Absen</span>
                            </div>

                            <div class="kb-lp-check-list">
                                <div class="kb-lp-check-row">
                                    <div class="kb-lp-check-row-left">
                                        <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                                        <span>Zona Pangkalan</span>
                                    </div>
                                    <div class="kb-lp-check-row-val kb-lp-mono">Radius ≤ 100 m</div>
                                </div>
                                <div class="kb-lp-check-row">
                                    <div class="kb-lp-check-row-left">
                                        <i class="bi bi-person-bounding-box" aria-hidden="true"></i>
                                        <span>Verifikasi Wajah</span>
                                    </div>
                                    <div class="kb-lp-check-row-val kb-lp-mono">Pencocokan 1:1</div>
                                </div>
                                <div class="kb-lp-check-row">
                                    <div class="kb-lp-check-row-left">
                                        <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                                        <span>Status Kontrak</span>
                                    </div>
                                    <div class="kb-lp-check-row-val kb-lp-mono">Terdaftar Resmi</div>
                                </div>
                            </div>

                            <div class="kb-lp-sheet-foot">
                                <span>Tersinkron ke monitoring admin</span>
                                <span class="kb-lp-mono">NTZ-SYS</span>
                            </div>
                        </div>

                        <div class="kb-lp-cert-mini">
                            <div>
                                <div class="kb-lp-cert-kicker kb-lp-mono">Sertifikat Mitra Driver</div>
                                <div class="kb-lp-cert-title">Verifikasi QR Publik</div>
                                <div class="kb-lp-cert-sub">Validasi keaslian tanpa membuka NIK &amp; nomor HP.</div>
                            </div>
                            <div class="kb-lp-qr-box" aria-hidden="true">
                                <svg width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="2" y="2" width="10" height="10" rx="1.5" stroke="#0e2422" stroke-width="2.2"/>
                                    <rect x="5.5" y="5.5" width="3" height="3" fill="#0e2422"/>
                                    <rect x="24" y="2" width="10" height="10" rx="1.5" stroke="#0e2422" stroke-width="2.2"/>
                                    <rect x="27.5" y="5.5" width="3" height="3" fill="#0e2422"/>
                                    <rect x="2" y="24" width="10" height="10" rx="1.5" stroke="#0e2422" stroke-width="2.2"/>
                                    <rect x="5.5" y="27.5" width="3" height="3" fill="#0e2422"/>
                                    <rect x="16" y="3" width="3.5" height="3.5" fill="#134e4a"/>
                                    <rect x="16" y="10" width="3.5" height="3.5" fill="#0e2422"/>
                                    <rect x="16" y="16" width="4" height="4" fill="#0e2422"/>
                                    <rect x="3" y="16" width="3.5" height="3.5" fill="#0e2422"/>
                                    <rect x="10" y="16" width="3.5" height="3.5" fill="#134e4a"/>
                                    <rect x="23" y="16" width="4" height="4" fill="#0e2422"/>
                                    <rect x="30" y="16" width="4" height="4" fill="#134e4a"/>
                                    <rect x="16" y="24" width="3.5" height="3.5" fill="#0e2422"/>
                                    <rect x="22.5" y="24" width="4" height="4" fill="#134e4a"/>
                                    <rect x="29.5" y="24" width="4.5" height="4.5" fill="#0e2422"/>
                                    <rect x="16" y="30" width="5" height="4" fill="#0e2422"/>
                                    <rect x="24" y="30.5" width="3.5" height="3.5" fill="#0e2422"/>
                                    <rect x="30" y="30.5" width="4" height="3.5" fill="#b45309"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Elevated 3-Column Feature Pillars --}}
    <div class="kb-lp-strip">
        <div class="kb-lp-container">
            <div class="kb-lp-strip-grid">
                <div class="kb-lp-strip-item">
                    <div class="kb-lp-strip-icon" aria-hidden="true">
                        <i class="bi bi-phone"></i>
                    </div>
                    <div class="kb-lp-strip-label">Langsung dari Ponsel</div>
                    <p class="kb-lp-strip-desc">Antarmuka mobile khusus driver untuk absen masuk, absen pulang, dan cek jadwal harian.</p>
                </div>
                <div class="kb-lp-strip-item">
                    <div class="kb-lp-strip-icon kb-lp-strip-icon-gold" aria-hidden="true">
                        <i class="bi bi-folder-check"></i>
                    </div>
                    <div class="kb-lp-strip-label">Tertib Administrasi</div>
                    <p class="kb-lp-strip-desc">Alur seleksi berkas, penandatanganan kontrak, dan riwayat perpanjangan tercatat rapi.</p>
                </div>
                <div class="kb-lp-strip-item">
                    <div class="kb-lp-strip-icon" aria-hidden="true">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div class="kb-lp-strip-label">Privasi Dokumen Terjaga</div>
                    <p class="kb-lp-strip-desc">KTP, SIM, dan data biometrik disimpan terenkripsi dengan kontrol akses sesuai peran.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Section: Ruang Lingkup Sistem (Asymmetric Animated Bento Showcase) --}}
    <section class="kb-lp-section kb-mod-section" id="layanan">
        <div class="kb-lp-container">
            <div class="row align-items-end g-3 kb-mod-reveal">
                <div class="col-lg-7">
                    <div class="kb-lp-section-kicker kb-lp-mono">Ruang Lingkup Sistem</div>
                    <h2 class="kb-lp-h2">Dibangun mengikuti alur kerja harian di pangkalan dan kantor.</h2>
                </div>
                <div class="col-lg-5">
                    <p class="kb-lp-section-lead">
                        Setiap modul terhubung dalam satu basis data agar pencatatan driver, jadwal kerja, dan status kontrak tidak lagi terpisah di banyak berkas.
                    </p>
                </div>
            </div>

            <div class="kb-mod-bento">
                {{-- Module 01: Wide Card (7 cols) — GPS Geofence Radar + Face Scan --}}
                <article class="kb-mod-card kb-mod-span-7 kb-mod-reveal kb-mod-d1" data-mod-card>
                    <div class="kb-mod-split">
                        <div>
                            <div class="kb-mod-head">
                                <span class="kb-mod-num kb-lp-mono">MODUL 01</span>
                                <span class="kb-mod-icon" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
                            </div>
                            <h3 class="kb-mod-title">Presensi GPS &amp; Verifikasi Wajah</h3>
                            <p class="kb-mod-desc">
                                Driver melakukan check-in dan check-out pada titik lokasi yang ditugaskan. Sistem memeriksa radius geofence, akurasi GPS, serta kecocokan wajah 1:1 untuk menjaga keabsahan kehadiran.
                            </p>
                        </div>

                        <div class="kb-mod-vis-geo" aria-hidden="true">
                            <div class="kb-mod-radar-wrap">
                                <div class="kb-mod-radar">
                                    <span class="kb-mod-radar-pulse"></span>
                                    <span class="kb-mod-radar-pulse is-delay"></span>
                                    <span class="kb-mod-radar-pin"></span>
                                    <span class="kb-mod-radar-driver"></span>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="kb-lp-mono text-muted" style="font-size: 0.67rem;">ZONA PANGKALAN</div>
                                    <div class="fw-bold small text-dark">Dalam Radius</div>
                                    <div class="kb-lp-mono mt-1" style="font-size: 0.72rem; color: var(--lp-brand);">32 m / 100 m</div>
                                </div>
                            </div>
                            <div class="kb-mod-face-bar">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="kb-mod-face-frame">
                                        <i class="bi bi-person-bounding-box"></i>
                                        <span class="kb-mod-face-beam"></span>
                                    </span>
                                    <div>
                                        <div class="fw-semibold" style="font-size: 0.75rem;">Pencocokan 1:1</div>
                                        <div class="text-muted kb-lp-mono" style="font-size: 0.65rem;">Anti-spoof aktif</div>
                                    </div>
                                </div>
                                <span class="kb-lp-status-pill" style="font-size: 0.66rem;">Cocok ✓</span>
                            </div>
                        </div>
                    </div>

                    <div class="kb-mod-tags kb-lp-mono">
                        <span class="kb-lp-tag">Geofencing GPS</span>
                        <span class="kb-lp-tag">Face 1:1</span>
                        <span class="kb-lp-tag">Anti-Spoof Pasif</span>
                    </div>
                </article>

                {{-- Module 02: Compact Card (5 cols) — Fixed Daily Schedule Timeline --}}
                <article class="kb-mod-card kb-mod-span-5 kb-mod-reveal kb-mod-d2" data-mod-card>
                    <div>
                        <div class="kb-mod-head">
                            <span class="kb-mod-num kb-lp-mono">MODUL 02</span>
                            <span class="kb-mod-icon" aria-hidden="true"><i class="bi bi-calendar-week"></i></span>
                        </div>
                        <h3 class="kb-mod-title">Jadwal Kerja &amp; Monitoring Harian</h3>
                        <p class="kb-mod-desc">
                            Satu jadwal kerja tetap setiap hari dengan jam masuk dan pulang yang jelas, pemantauan kehadiran harian, tinjauan koreksi, hingga ekspor laporan berkala.
                        </p>

                        <div class="kb-mod-vis-shift mt-3" aria-hidden="true">
                            <div class="kb-mod-shift-row">
                                <div class="kb-mod-shift-meta">
                                    <span class="fw-semibold text-dark">Jadwal Kerja Tetap</span>
                                    <span class="kb-lp-mono text-muted">06:00 – 15:00 WIB</span>
                                </div>
                                <div class="kb-mod-shift-track">
                                    <span class="kb-mod-shift-fill" style="left: 0; width: 100%;"></span>
                                </div>
                                <div class="d-flex justify-content-between kb-lp-mono text-muted mt-1" style="font-size: 0.65rem;">
                                    <span>Absen Masuk</span>
                                    <span>Toleransi 15 mnt</span>
                                    <span>Absen Pulang</span>
                                </div>
                            </div>
                            <div class="kb-mod-shift-days kb-lp-mono">
                                <span class="kb-mod-shift-day is-on">Sen</span>
                                <span class="kb-mod-shift-day is-on">Sel</span>
                                <span class="kb-mod-shift-day is-on">Rab</span>
                                <span class="kb-mod-shift-day is-on">Kam</span>
                                <span class="kb-mod-shift-day is-on">Jum</span>
                                <span class="kb-mod-shift-day is-on">Sab</span>
                                <span class="kb-mod-shift-day">Min</span>
                            </div>
                        </div>
                    </div>

                    <div class="kb-mod-tags kb-lp-mono">
                        <span class="kb-lp-tag">Jadwal Tetap</span>
                        <span class="kb-lp-tag">Review Admin</span>
                        <span class="kb-lp-tag">Ekspor CSV</span>
                    </div>
                </article>

                {{-- Module 03: Compact Card (5 cols) — Animated Contract Pipeline --}}
                <article class="kb-mod-card kb-mod-span-5 kb-mod-reveal kb-mod-d3" data-mod-card>
                    <div>
                        <div class="kb-mod-head">
                            <span class="kb-mod-num kb-lp-mono">MODUL 03</span>
                            <span class="kb-mod-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
                        </div>
                        <h3 class="kb-mod-title">Rekrutmen &amp; Kontrak Mitra</h3>
                        <p class="kb-mod-desc">
                            Pendaftaran calon pengemudi, verifikasi KTP &amp; SIM, penyusunan draft perjanjian kemitraan, hingga pengingat perpanjangan kontrak.
                        </p>

                        <div class="kb-mod-vis-pipe mt-3" aria-hidden="true">
                            <div class="kb-mod-pipe-nodes">
                                <div class="kb-mod-pipe-line"><span class="kb-mod-pipe-pulse"></span></div>
                                <div class="kb-mod-pipe-step">
                                    <div class="kb-mod-pipe-dot"><i class="bi bi-person-plus"></i></div>
                                    <div class="kb-mod-pipe-label">Seleksi Berkas</div>
                                </div>
                                <div class="kb-mod-pipe-step">
                                    <div class="kb-mod-pipe-dot is-accent"><i class="bi bi-pen"></i></div>
                                    <div class="kb-mod-pipe-label">Kontrak Aktif</div>
                                </div>
                                <div class="kb-mod-pipe-step">
                                    <div class="kb-mod-pipe-dot"><i class="bi bi-bell"></i></div>
                                    <div class="kb-mod-pipe-label">Pengingat H-30</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="kb-mod-tags kb-lp-mono">
                        <span class="kb-lp-tag">Seleksi Berkas</span>
                        <span class="kb-lp-tag">Draft Kontrak</span>
                        <span class="kb-lp-tag">Perpanjangan</span>
                    </div>
                </article>

                {{-- Module 04: Wide Dark Anchor Card (7 cols) — Animated QR Privacy Scanner --}}
                <article class="kb-mod-card is-dark kb-mod-span-7 kb-mod-reveal kb-mod-d4" data-mod-card>
                    <div class="kb-mod-split">
                        <div>
                            <div class="kb-mod-head">
                                <span class="kb-mod-num kb-lp-mono">MODUL 04</span>
                                <span class="kb-mod-icon" aria-hidden="true"><i class="bi bi-award"></i></span>
                            </div>
                            <h3 class="kb-mod-title">Sertifikat Mitra &amp; Verifikasi QR</h3>
                            <p class="kb-mod-desc">
                                Mitra driver dengan kontrak aktif memperoleh Sertifikat Mitra Driver bernomor resmi. Pihak berkepentingan dapat memindai kode QR untuk memastikan keaslian status secara publik tanpa membuka data pribadi.
                            </p>
                        </div>

                        <div class="kb-mod-vis-qr" aria-hidden="true">
                            <div class="kb-mod-qr-scanner">
                                <svg width="52" height="52" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="2" y="2" width="10" height="10" rx="1.5" stroke="#0e2422" stroke-width="2.2"/>
                                    <rect x="5.5" y="5.5" width="3" height="3" fill="#0e2422"/>
                                    <rect x="24" y="2" width="10" height="10" rx="1.5" stroke="#0e2422" stroke-width="2.2"/>
                                    <rect x="27.5" y="5.5" width="3" height="3" fill="#0e2422"/>
                                    <rect x="2" y="24" width="10" height="10" rx="1.5" stroke="#0e2422" stroke-width="2.2"/>
                                    <rect x="5.5" y="27.5" width="3" height="3" fill="#0e2422"/>
                                    <rect x="16" y="4" width="4" height="4" fill="#134e4a"/>
                                    <rect x="16" y="14" width="5" height="5" fill="#0e2422"/>
                                    <rect x="24" y="16" width="4" height="4" fill="#134e4a"/>
                                    <rect x="29" y="24" width="5" height="5" fill="#0e2422"/>
                                    <rect x="16" y="25" width="4" height="4" fill="#0e2422"/>
                                    <rect x="23" y="29" width="4" height="4" fill="#b45309"/>
                                </svg>
                                <span class="kb-mod-qr-laser"></span>
                            </div>
                            <div class="flex-grow-1">
                                <span class="kb-mod-qr-pill kb-lp-mono"><i class="bi bi-patch-check-fill"></i> VALID &amp; AKTIF</span>
                                <div class="fw-semibold text-white mt-2" style="font-size: 0.82rem;">Verifikasi Publik Instan</div>
                                <div class="kb-lp-mono mt-1" style="font-size: 0.68rem; color: #9fc3be;">NIK &amp; No. HP tersembunyi (UU PDP)</div>
                            </div>
                        </div>
                    </div>

                    <div class="kb-mod-tags kb-lp-mono">
                        <span class="kb-lp-tag">Nomor Sertifikat Resmi</span>
                        <span class="kb-lp-tag">QR Verifikasi Publik</span>
                        <span class="kb-lp-tag">Prinsip UU PDP</span>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- Section: Pendaftaran Calon Pengemudi (Interactive Route Journey & Stage Preview) --}}
    <section class="kb-lp-section kb-rek-section" id="rekrutmen">
        <div class="kb-rek-bg-lines" aria-hidden="true"></div>
        <div class="kb-lp-container">
            <div class="row align-items-end justify-content-between g-3 mb-4 mb-lg-5 kb-rek-reveal">
                <div class="col-lg-7">
                    <div class="kb-lp-section-kicker kb-lp-mono">Pendaftaran Calon Pengemudi</div>
                    <h2 class="kb-lp-h2">Empat tahap terarah menuju kemitraan resmi PT Natyarzaav.</h2>
                    <p class="kb-lp-section-lead">
                        Mulai dari unggah berkas secara daring hingga penandatanganan kontrak di kantor — klik tiap tahap untuk melihat alurnya.
                    </p>
                </div>
                <div class="col-lg-auto">
                    <div class="kb-rek-open-pill kb-lp-mono">
                        <span class="kb-rek-beacon" aria-hidden="true"></span>
                        <span>REKRUTMEN MITRA · TERBUKA</span>
                    </div>
                </div>
            </div>

            <div class="row g-4 g-lg-5 align-items-start">
                {{-- Left: Interactive Route Stepper --}}
                <div class="col-lg-6">
                    <div class="kb-rek-stepper" id="kbRekStepper" role="tablist" aria-label="Tahapan Pendaftaran Mitra Driver">
                        <div class="kb-rek-rail" aria-hidden="true">
                            <div class="kb-rek-rail-fill" id="kbRekRailFill"></div>
                        </div>

                        <button type="button" class="kb-rek-step is-active kb-rek-reveal kb-rek-reveal-d1" data-rek-step="0" role="tab" aria-selected="true">
                            <span class="kb-rek-node-col">
                                <span class="kb-rek-node kb-lp-mono">01</span>
                            </span>
                            <span>
                                <span class="kb-rek-step-head">
                                    <span class="kb-rek-step-title">Kirim Biodata &amp; Unggah KTP / SIM</span>
                                    <span class="kb-rek-step-tag kb-lp-mono">Daring</span>
                                </span>
                                <span class="kb-rek-step-desc d-block">Lengkapi data diri dan unggah foto/scan KTP serta SIM aktif. Sistem langsung menerbitkan kode lamaran untuk pelacakan.</span>
                            </span>
                            <span class="kb-rek-step-progress" aria-hidden="true"></span>
                        </button>

                        <button type="button" class="kb-rek-step kb-rek-reveal kb-rek-reveal-d2" data-rek-step="1" role="tab" aria-selected="false">
                            <span class="kb-rek-node-col">
                                <span class="kb-rek-node kb-lp-mono">02</span>
                            </span>
                            <span>
                                <span class="kb-rek-step-head">
                                    <span class="kb-rek-step-title">Pemeriksaan Berkas oleh Admin</span>
                                    <span class="kb-rek-step-tag kb-lp-mono">Verifikasi</span>
                                </span>
                                <span class="kb-rek-step-desc d-block">Tim operasional memeriksa kelengkapan dokumen. Jika ada berkas perlu perbaikan, unggah ulang langsung dari menu Cek Status.</span>
                            </span>
                            <span class="kb-rek-step-progress" aria-hidden="true"></span>
                        </button>

                        <button type="button" class="kb-rek-step kb-rek-reveal kb-rek-reveal-d3" data-rek-step="2" role="tab" aria-selected="false">
                            <span class="kb-rek-node-col">
                                <span class="kb-rek-node kb-lp-mono">03</span>
                            </span>
                            <span>
                                <span class="kb-rek-step-head">
                                    <span class="kb-rek-step-title">Tanda Tangan Kontrak di Kantor</span>
                                    <span class="kb-rek-step-tag kb-lp-mono">Tatap Muka</span>
                                </span>
                                <span class="kb-rek-step-desc d-block">Pelamar yang lulus seleksi hadir ke kantor PT Natyarzaav membawa KTP &amp; SIM asli untuk pengesahan Perjanjian Kemitraan.</span>
                            </span>
                            <span class="kb-rek-step-progress" aria-hidden="true"></span>
                        </button>

                        <button type="button" class="kb-rek-step kb-rek-reveal kb-rek-reveal-d4" data-rek-step="3" role="tab" aria-selected="false">
                            <span class="kb-rek-node-col">
                                <span class="kb-rek-node kb-lp-mono">04</span>
                            </span>
                            <span>
                                <span class="kb-rek-step-head">
                                    <span class="kb-rek-step-title">Akun Aktif &amp; Sertifikat Diterbitkan</span>
                                    <span class="kb-rek-step-tag kb-lp-mono">Resmi</span>
                                </span>
                                <span class="kb-rek-step-desc d-block">Akun absensi driver diaktifkan lengkap dengan jadwal kerja, lokasi pangkalan, dan Sertifikat Mitra Driver ber-QR resmi.</span>
                            </span>
                            <span class="kb-rek-step-progress" aria-hidden="true"></span>
                        </button>
                    </div>
                </div>

                {{-- Right: Animated Live Stage Preview + Tabbed Action Hub --}}
                <div class="col-lg-6 kb-rek-reveal kb-rek-reveal-d2">
                    <div class="kb-rek-showcase">
                        <div class="kb-rek-showcase-bar kb-lp-mono">
                            <span id="kbRekStageLabel">TAHAP 01 / 04 · UNGGAH BERKAS</span>
                            <div class="kb-rek-stage-nav">
                                <button type="button" id="kbRekPrev" aria-label="Tahap sebelumnya"><i class="bi bi-chevron-left"></i></button>
                                <button type="button" id="kbRekNext" aria-label="Tahap berikutnya"><i class="bi bi-chevron-right"></i></button>
                            </div>
                        </div>

                        <div class="kb-rek-stage-viewport">
                            {{-- Scene 01 --}}
                            <div class="kb-rek-scene is-active" data-rek-scene="0">
                                <div class="kb-rek-doc-grid">
                                    <div class="kb-rek-doc-card">
                                        <div class="kb-rek-doc-name"><i class="bi bi-person-vcard"></i> KTP_Domisili.jpg</div>
                                        <div class="text-muted mt-1 kb-lp-mono" style="font-size: 0.68rem;">Terenkripsi · Private</div>
                                        <div class="kb-rek-doc-bar"><span></span></div>
                                    </div>
                                    <div class="kb-rek-doc-card">
                                        <div class="kb-rek-doc-name"><i class="bi bi-card-heading"></i> SIM_A_Umum.pdf</div>
                                        <div class="text-muted mt-1 kb-lp-mono" style="font-size: 0.68rem;">Masa berlaku aktif</div>
                                        <div class="kb-rek-doc-bar"><span></span></div>
                                    </div>
                                </div>
                                <div class="kb-rek-receipt">
                                    <div>
                                        <div class="text-muted" style="font-size: 0.68rem;">Kode Pelacakan Otomatis</div>
                                        <div class="fw-bold kb-lp-mono text-dark">REK-{{ date('Y') }}-0142</div>
                                    </div>
                                    <span class="kb-lp-status-pill"><i class="bi bi-check2 me-1"></i>Lamaran Masuk</span>
                                </div>
                            </div>

                            {{-- Scene 02 --}}
                            <div class="kb-rek-scene" data-rek-scene="1">
                                <div class="kb-rek-verify-card">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="fw-bold small text-dark">Pemeriksaan Dokumen Pelamar</span>
                                        <span class="kb-lp-status-pill">Lolos Verifikasi</span>
                                    </div>
                                    <div class="kb-rek-verify-list">
                                        <div class="kb-rek-verify-row">
                                            <span><i class="bi bi-check-circle-fill text-success me-2"></i>Kesesuaian identitas KTP</span>
                                            <span class="kb-lp-mono text-muted" style="font-size: 0.7rem;">VALID</span>
                                        </div>
                                        <div class="kb-rek-verify-row">
                                            <span><i class="bi bi-check-circle-fill text-success me-2"></i>SIM A Umum / B1 aktif</span>
                                            <span class="kb-lp-mono text-muted" style="font-size: 0.7rem;">VALID</span>
                                        </div>
                                        <div class="kb-rek-verify-row">
                                            <span><i class="bi bi-check-circle-fill text-success me-2"></i>Status revisi berkas</span>
                                            <span class="kb-lp-mono text-muted" style="font-size: 0.7rem;">LENGKAP</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Scene 03 --}}
                            <div class="kb-rek-scene" data-rek-scene="2">
                                <div class="kb-rek-contract-paper">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div>
                                            <div class="kb-lp-mono text-muted" style="font-size: 0.68rem;">PERJANJIAN KEMITRAAN MITRA DRIVER</div>
                                            <div class="fw-bold small text-dark">No. NTZ/KMD/{{ date('Y') }}/0142</div>
                                        </div>
                                        <i class="bi bi-file-earmark-text fs-5 text-primary"></i>
                                    </div>
                                    <div class="small text-secondary" style="font-size: 0.76rem;">
                                        Penandatanganan resmi di kantor PT Natyarzaav dengan verifikasi KTP &amp; SIM asli sebelum aktivasi operasional.
                                    </div>
                                    <div class="kb-rek-sig-box">
                                        <div>
                                            <svg width="136" height="38" viewBox="0 0 136 38" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <path class="kb-rek-sig-path" d="M6 29C14 14 23 6 26 24C28 33 38 11 47 16C52 19 49 28 57 26C65 24 72 13 79 22C84 28 94 18 103 20C112 22 120 19 130 16" stroke="#134e4a" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <div class="kb-lp-mono text-muted" style="font-size: 0.65rem;">Tanda Tangan Para Pihak</div>
                                        </div>
                                        <span class="kb-rek-stamp kb-lp-mono">DISAHKAN</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Scene 04 --}}
                            <div class="kb-rek-scene" data-rek-scene="3">
                                <div class="kb-rek-cert-card">
                                    <div class="d-flex align-items-start justify-content-between gap-3">
                                        <div>
                                            <div class="kb-lp-cert-kicker kb-lp-mono">Sertifikat Mitra Driver Resmi</div>
                                            <div class="fw-bold" style="font-size: 0.96rem;">PT Natyarzaav</div>
                                            <div class="kb-lp-mono mt-1" style="font-size: 0.74rem; color: #99d5ce;">CERT/NTZ/MD/{{ date('Y') }}/0142</div>
                                            <div class="d-inline-flex align-items-center gap-2 mt-3 px-2 py-1 rounded" style="background: rgba(255,255,255,0.1); font-size: 0.72rem;">
                                                <span class="kb-lp-live-dot m-0" style="background: #2dd4bf;"></span>
                                                <span>Akun Aktif · Siap Absensi Lapangan</span>
                                            </div>
                                        </div>
                                        <div class="kb-lp-qr-box" aria-hidden="true">
                                            <svg width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <rect x="2" y="2" width="10" height="10" rx="1.5" stroke="#0e2422" stroke-width="2.2"/>
                                                <rect x="5.5" y="5.5" width="3" height="3" fill="#0e2422"/>
                                                <rect x="24" y="2" width="10" height="10" rx="1.5" stroke="#0e2422" stroke-width="2.2"/>
                                                <rect x="27.5" y="5.5" width="3" height="3" fill="#0e2422"/>
                                                <rect x="2" y="24" width="10" height="10" rx="1.5" stroke="#0e2422" stroke-width="2.2"/>
                                                <rect x="5.5" y="27.5" width="3" height="3" fill="#0e2422"/>
                                                <rect x="16" y="4" width="4" height="4" fill="#134e4a"/>
                                                <rect x="16" y="14" width="5" height="5" fill="#0e2422"/>
                                                <rect x="24" y="16" width="4" height="4" fill="#134e4a"/>
                                                <rect x="29" y="24" width="5" height="5" fill="#0e2422"/>
                                                <rect x="16" y="25" width="4" height="4" fill="#0e2422"/>
                                                <rect x="23" y="29" width="4" height="4" fill="#b45309"/>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Interactive Tabbed Action Hub --}}
                        <div class="kb-rek-action-hub">
                            <div class="kb-rek-tabs" id="kbRekTabs" data-active-tab="register" role="tablist">
                                <span class="kb-rek-tab-slider" aria-hidden="true"></span>
                                <button type="button" class="kb-rek-tab-btn is-active" data-rek-tab="register" role="tab" aria-selected="true">
                                    <i class="bi bi-person-plus"></i> Daftar Mitra Baru
                                </button>
                                <button type="button" class="kb-rek-tab-btn" data-rek-tab="status" role="tab" aria-selected="false">
                                    <i class="bi bi-search"></i> Cek Status Lamaran
                                </button>
                            </div>

                            {{-- Tab Panel: Daftar Baru --}}
                            <div class="kb-rek-tab-panel is-active" data-rek-panel="register">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="small fw-semibold text-dark">Cek kesiapan berkas Anda:</span>
                                    <span class="kb-lp-mono small text-muted" id="kbRekReadyCount">0/3 siap</span>
                                </div>

                                <div class="kb-rek-ready-grid" id="kbRekReadyList">
                                    <button type="button" class="kb-rek-ready-chip" data-ready-chip aria-pressed="false">
                                        <i class="bi bi-circle"></i> Foto/Scan KTP
                                    </button>
                                    <button type="button" class="kb-rek-ready-chip" data-ready-chip aria-pressed="false">
                                        <i class="bi bi-circle"></i> SIM A / B1 Aktif
                                    </button>
                                    <button type="button" class="kb-rek-ready-chip" data-ready-chip aria-pressed="false">
                                        <i class="bi bi-circle"></i> No. WhatsApp Aktif
                                    </button>
                                </div>

                                <a href="{{ route('recruitment.public.create') }}" class="kb-lp-btn kb-lp-btn-primary kb-lp-btn-lg w-100">
                                    Mulai Formulir Rekrutmen <i class="bi bi-arrow-right kb-rek-cta-arrow" aria-hidden="true"></i>
                                </a>

                                <div class="d-flex align-items-center justify-content-between gap-2 small mt-3 pt-3 border-top" style="border-color: var(--lp-border) !important;">
                                    <span class="text-secondary">Kategori personel / lainnya?</span>
                                    <a href="{{ route('register.public') }}" class="kb-lp-inline-link flex-shrink-0">Daftar Mandiri</a>
                                </div>
                            </div>

                            {{-- Tab Panel: Cek Status --}}
                            <div class="kb-rek-tab-panel" data-rek-panel="status">
                                <p class="small text-secondary mb-2">
                                    Masukkan kode lamaran dan nomor HP yang Anda daftarkan untuk melihat progres verifikasi atau mengirim revisi berkas.
                                </p>
                                <form method="GET" action="{{ route('recruitment.public.status') }}" class="d-flex flex-column gap-2">
                                    <div>
                                        <label for="lpTrackCode" class="visually-hidden">Kode Lamaran</label>
                                        <input type="text" id="lpTrackCode" name="code" class="kb-lp-input kb-lp-mono" placeholder="Kode lamaran (mis. REK-{{ date('Y') }}-0001)" required>
                                    </div>
                                    <div>
                                        <label for="lpTrackPhone" class="visually-hidden">Nomor HP</label>
                                        <input type="text" id="lpTrackPhone" name="phone" class="kb-lp-input" placeholder="Nomor HP / WhatsApp terdaftar" required>
                                    </div>
                                    <button type="submit" class="kb-lp-btn kb-lp-btn-primary w-100 mt-1">
                                        <i class="bi bi-search" aria-hidden="true"></i> Lacak Status Lamaran
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section: Akses Berdasarkan Peran --}}
    <section class="kb-lp-section kb-lp-roles-section" id="peran">
        <div class="kb-lp-container">
            <div class="row align-items-end g-3">
                <div class="col-lg-7">
                    <div class="kb-lp-section-kicker kb-lp-mono">Akses Portal</div>
                    <h2 class="kb-lp-h2">Satu pintu masuk, menu menyesuaikan peran akun.</h2>
                </div>
                <div class="col-lg-5">
                    <p class="kb-lp-section-lead">
                        Masuk menggunakan username atau nomor identitas PT Natyarzaav Anda. Sistem menampilkan ruang kerja sesuai kewenangan masing-masing.
                    </p>
                </div>
            </div>

            <div class="kb-lp-roles-grid">
                <div class="kb-lp-role-card">
                    <div class="kb-lp-role-head">
                        <span class="kb-lp-role-dot" aria-hidden="true"></span>
                        <h3 class="kb-lp-role-title">Mitra Driver</h3>
                    </div>
                    <p class="small text-secondary mb-0">Dirancang ringkas untuk penggunaan harian di layar ponsel.</p>
                    <ul class="kb-lp-role-list">
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Absensi masuk &amp; pulang berbasis lokasi dan wajah</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Lihat jadwal kerja aktif &amp; riwayat kehadiran</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Akses kontrak dan Sertifikat Mitra Driver</span></li>
                    </ul>
                </div>

                <div class="kb-lp-role-card">
                    <div class="kb-lp-role-head">
                        <span class="kb-lp-role-dot is-ochre" aria-hidden="true"></span>
                        <h3 class="kb-lp-role-title">Admin Operasional</h3>
                    </div>
                    <p class="small text-secondary mb-0">Kendali administrasi harian dan verifikasi lapangan.</p>
                    <ul class="kb-lp-role-list">
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Kelola data driver, lokasi pangkalan, dan jadwal</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Proses rekrutmen, kontrak kerja, dan sertifikat</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Review antrean absensi, koreksi, dan audit log</span></li>
                    </ul>
                </div>

                <div class="kb-lp-role-card">
                    <div class="kb-lp-role-head">
                        <span class="kb-lp-role-dot is-slate" aria-hidden="true"></span>
                        <h3 class="kb-lp-role-title">Pengurus &amp; Pimpinan</h3>
                    </div>
                    <p class="small text-secondary mb-0">Visibilitas operasional perusahaan secara menyeluruh.</p>
                    <ul class="kb-lp-role-list">
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Pantau kehadiran driver harian secara real-time</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Rekapitulasi laporan kehadiran periodik</span></li>
                        <li><i class="bi bi-check2" aria-hidden="true"></i><span>Pantau status kontrak dan sertifikat mitra aktif</span></li>
                    </ul>
                </div>
            </div>

            {{-- Bottom CTA Band --}}
            <div class="kb-lp-cta-band mt-5">
                <div>
                    <h2 class="kb-lp-cta-title">Sudah memiliki akun PT Natyarzaav?</h2>
                    <p class="kb-lp-cta-desc">
                        Masuk ke portal menggunakan username atau nomor identitas resmi Anda untuk mulai bekerja atau mencatat kehadiran hari ini.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                    <a href="{{ route('login') }}" class="kb-lp-btn kb-lp-btn-light kb-lp-btn-lg">
                        Masuk ke Portal <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('recruitment.public.create') }}" class="kb-lp-btn kb-lp-btn-dark-outline kb-lp-btn-lg">
                        Daftar Mitra
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="kb-lp-footer">
    <div class="kb-lp-container">
        <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
            <div>
                <div class="fw-bold text-dark">{{ $orgName }}</div>
                <div>Sistem Informasi Operasional &amp; Kemitraan Driver · Kota Bandung</div>
            </div>

            <div class="kb-lp-footer-links">
                <a href="{{ route('login') }}">Masuk</a>
                <a href="{{ route('recruitment.public.create') }}">Rekrutmen Driver</a>
                <a href="{{ route('recruitment.public.status') }}">Cek Status Lamaran</a>
                <a href="{{ route('register.public') }}">Pendaftaran Mandiri</a>
            </div>
        </div>
        <div class="mt-3 pt-3 border-top d-flex flex-column flex-sm-row justify-content-between gap-2" style="border-color: var(--lp-border) !important;">
            <span>&copy; {{ date('Y') }} PT Natyarzaav. Seluruh hak cipta dilindungi.</span>
            <span class="kb-lp-mono" style="font-size: 0.76rem;">Natyarzaav Outsourcing</span>
        </div>
    </div>
</footer>

<script>
    (function () {
        const header = document.getElementById('kbLpHeader');
        const menuBtn = document.getElementById('kbLpMenuBtn');
        const mobileMenu = document.getElementById('kbLpMobileMenu');

        if (header) {
            const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 12);
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        }

        if (menuBtn && mobileMenu) {
            menuBtn.addEventListener('click', () => {
                const open = mobileMenu.classList.toggle('is-open');
                menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            mobileMenu.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => {
                    mobileMenu.classList.remove('is-open');
                    menuBtn.setAttribute('aria-expanded', 'false');
                });
            });
        }

        const clockEl = document.getElementById('kbLpClock');
        if (clockEl && typeof Intl !== 'undefined') {
            const updateClock = () => {
                try {
                    const formatted = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false,
                    }).format(new Date()).replace('.', ':');
                    clockEl.textContent = formatted + ' WIB';
                } catch (e) {}
            };
            updateClock();
            setInterval(updateClock, 30000);
        }

        // Ruang Lingkup Sistem: Scroll reveal + subtle cursor sheen on Bento cards
        const modSection = document.getElementById('layanan');
        if (modSection) {
            if ('IntersectionObserver' in window) {
                const modObserver = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            modSection.classList.add('is-visible');
                            modObserver.disconnect();
                        }
                    });
                }, { threshold: 0.14 });
                modObserver.observe(modSection);
            } else {
                modSection.classList.add('is-visible');
            }

            modSection.querySelectorAll('[data-mod-card]').forEach((card) => {
                card.addEventListener('pointermove', (e) => {
                    const rect = card.getBoundingClientRect();
                    card.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
                    card.style.setProperty('--my', (e.clientY - rect.top) + 'px');
                }, { passive: true });
            });
        }

        // Recruitment section: Scroll reveal + Interactive Route Stepper + Tabs + Readiness Checklist
        const rekSection = document.getElementById('rekrutmen');
        if (rekSection) {
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            rekSection.classList.add('is-visible');
                            observer.disconnect();
                        }
                    });
                }, { threshold: 0.14 });
                observer.observe(rekSection);
            } else {
                rekSection.classList.add('is-visible');
            }

            const stepper = document.getElementById('kbRekStepper');
            const steps = Array.from(rekSection.querySelectorAll('[data-rek-step]'));
            const scenes = Array.from(rekSection.querySelectorAll('[data-rek-scene]'));
            const railFill = document.getElementById('kbRekRailFill');
            const stageLabel = document.getElementById('kbRekStageLabel');
            const prevBtn = document.getElementById('kbRekPrev');
            const nextBtn = document.getElementById('kbRekNext');

            const stageLabels = [
                'TAHAP 01 / 04 · UNGGAH BERKAS',
                'TAHAP 02 / 04 · VERIFIKASI ADMIN',
                'TAHAP 03 / 04 · KONTRAK KANTOR',
                'TAHAP 04 / 04 · SERTIFIKAT AKTIF',
            ];

            let currentIdx = 0;
            let autoTimer = null;
            const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            const setStep = (index) => {
                currentIdx = (index + steps.length) % steps.length;

                steps.forEach((btn, i) => {
                    const isActive = i === currentIdx;
                    btn.classList.toggle('is-active', isActive);
                    btn.classList.toggle('is-done', i < currentIdx);
                    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });

                scenes.forEach((scene, i) => {
                    const isActive = i === currentIdx;
                    scene.classList.toggle('is-active', isActive);
                });

                if (railFill) {
                    const pct = steps.length > 1 ? (currentIdx / (steps.length - 1)) * 100 : 0;
                    railFill.style.height = pct + '%';
                }

                if (stageLabel && stageLabels[currentIdx]) {
                    stageLabel.textContent = stageLabels[currentIdx];
                }
            };

            const startAuto = () => {
                if (prefersReduced || autoTimer) return;
                stepper?.classList.remove('is-paused');
                autoTimer = setInterval(() => setStep(currentIdx + 1), 5200);
            };

            const stopAuto = (manual = false) => {
                if (autoTimer) {
                    clearInterval(autoTimer);
                    autoTimer = null;
                }
                stepper?.classList.add('is-paused');
                if (manual) stepper?.classList.add('is-manual');
            };

            steps.forEach((btn, idx) => {
                btn.addEventListener('click', () => {
                    stopAuto(true);
                    setStep(idx);
                });
            });

            prevBtn?.addEventListener('click', () => {
                stopAuto(true);
                setStep(currentIdx - 1);
            });

            nextBtn?.addEventListener('click', () => {
                stopAuto(true);
                setStep(currentIdx + 1);
            });

            stepper?.addEventListener('mouseenter', () => stopAuto(false));
            stepper?.addEventListener('mouseleave', () => {
                if (!stepper.classList.contains('is-manual')) startAuto();
            });

            setStep(0);
            startAuto();

            // Tabbed Action Hub
            const tabsWrap = document.getElementById('kbRekTabs');
            const tabBtns = Array.from(rekSection.querySelectorAll('[data-rek-tab]'));
            const tabPanels = Array.from(rekSection.querySelectorAll('[data-rek-panel]'));

            tabBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = btn.getAttribute('data-rek-tab');
                    if (tabsWrap) tabsWrap.setAttribute('data-active-tab', target);

                    tabBtns.forEach((b) => {
                        const active = b === btn;
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-selected', active ? 'true' : 'false');
                    });

                    tabPanels.forEach((p) => {
                        p.classList.toggle('is-active', p.getAttribute('data-rek-panel') === target);
                    });
                });
            });

            // Interactive Pre-Flight Readiness Chips
            const readyChips = Array.from(rekSection.querySelectorAll('[data-ready-chip]'));
            const readyCount = document.getElementById('kbRekReadyCount');

            const updateReadyCount = () => {
                const checked = readyChips.filter((c) => c.classList.contains('is-checked')).length;
                if (readyCount) {
                    readyCount.textContent = checked === readyChips.length
                        ? 'Semua siap (' + checked + '/' + readyChips.length + ')'
                        : checked + '/' + readyChips.length + ' siap';
                    readyCount.style.color = checked === readyChips.length ? '#134e4a' : '';
                }
            };

            readyChips.forEach((chip) => {
                chip.addEventListener('click', () => {
                    const isChecked = chip.classList.toggle('is-checked');
                    chip.setAttribute('aria-pressed', isChecked ? 'true' : 'false');
                    const icon = chip.querySelector('i');
                    if (icon) {
                        icon.className = isChecked ? 'bi bi-check-circle-fill' : 'bi bi-circle';
                    }
                    updateReadyCount();
                });
            });
        }
    })();
</script>
</body>
</html>
