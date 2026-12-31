@extends('layouts.app')

@section('title', 'Dashboard Driver')
@section('page_title', 'Halo, ' . $user->name)
@section('page_subtitle', \Illuminate\Support\Carbon::parse($today)->translatedFormat('l, d F Y'))

@push('styles')
<style>
    /* ===== Driver Hero Card ===== */
    .kb-drv-hero {
        background: linear-gradient(135deg, #0f172a 0%, #134e4a 100%);
        color: #ffffff;
        border-radius: 18px;
        padding: 1.35rem;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.16);
        position: relative;
        overflow: hidden;
    }
    .kb-drv-hero::after {
        content: "";
        position: absolute;
        right: -46px;
        top: -46px;
        width: 150px;
        height: 150px;
        border-radius: 50%;
        background: rgba(45, 212, 191, 0.12);
        pointer-events: none;
    }
    .kb-drv-hero .kb-drv-hero-status {
        font-size: 0.78rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #99f6e4;
        font-weight: 600;
    }
    .kb-drv-hero .kb-drv-hero-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.14);
        color: #5eead4;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }
    .kb-drv-hero .kb-drv-hero-cta {
        border-radius: 12px;
        font-weight: 700;
        padding: 0.78rem 1rem;
        font-size: 1rem;
    }
    .kb-drv-hero .kb-drv-hero-sub {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.16);
        color: #f0fdfa;
        border-radius: 12px;
        font-size: 0.86rem;
    }
    .kb-drv-hero .kb-countdown-box,
    .kb-drv-hero [data-kb-countdown] {
        color: #0f172a;
    }
    .kb-drv-hero-ghost {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.24);
        color: #ffffff;
        border-radius: 12px;
        font-weight: 600;
        padding: 0.62rem 1rem;
        font-size: 0.92rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        transition: background 0.15s ease;
    }
    .kb-drv-hero-ghost:hover {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
    }

    /* ===== Layanan Driver Icon Grid ===== */
    .kb-drv-menu-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.75rem;
    }
    @media (min-width: 992px) {
        .kb-drv-menu-grid {
            gap: 0.9rem;
        }
    }
    .kb-drv-tile {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        text-align: center;
        gap: 0.55rem;
        padding: 0.95rem 0.5rem 0.85rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        text-decoration: none;
        color: #0f172a;
        transition: transform 0.14s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        height: 100%;
    }
    .kb-drv-tile:hover {
        transform: translateY(-2px);
        border-color: #99f6e4;
        box-shadow: 0 8px 20px rgba(19, 78, 74, 0.1);
        color: #0f172a;
    }
    .kb-drv-tile:active {
        transform: scale(0.97);
    }
    .kb-drv-tile-icon {
        width: 52px;
        height: 52px;
        border-radius: 15px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        flex-shrink: 0;
        transition: transform 0.16s ease;
    }
    .kb-drv-tile:hover .kb-drv-tile-icon {
        transform: scale(1.06);
    }
    .kb-drv-tile-body {
        min-width: 0;
        width: 100%;
    }
    .kb-drv-tile-title {
        font-size: 0.82rem;
        font-weight: 700;
        line-height: 1.25;
        color: #1e293b;
        margin: 0;
    }
    .kb-drv-tile-desc {
        display: none;
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 0.15rem;
        line-height: 1.3;
    }
    .kb-drv-tile-arrow {
        display: none;
        color: #94a3b8;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .kb-drv-tile-badge {
        position: absolute;
        top: 8px;
        right: 8px;
        font-size: 0.65rem;
        font-weight: 700;
        padding: 0.18rem 0.48rem;
        border-radius: 999px;
        line-height: 1.2;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
    }
    .kb-drv-tile-badge.is-pulse {
        animation: kbPulseBadge 1.8s infinite;
    }
    @keyframes kbPulseBadge {
        0%, 100% { box-shadow: 0 0 0 0 rgba(79, 70, 229, 0.45); }
        50% { box-shadow: 0 0 0 6px rgba(79, 70, 229, 0); }
    }

    /* Desktop: horizontal spacious cards in 3x2 grid */
    @media (min-width: 992px) {
        .kb-drv-tile {
            flex-direction: row;
            text-align: left;
            align-items: center;
            padding: 1.05rem 1.15rem;
            gap: 0.9rem;
        }
        .kb-drv-tile-icon {
            width: 54px;
            height: 54px;
            font-size: 1.5rem;
        }
        .kb-drv-tile-body {
            flex: 1 1 0%;
        }
        .kb-drv-tile-title {
            font-size: 0.94rem;
        }
        .kb-drv-tile-desc {
            display: block;
        }
        .kb-drv-tile-arrow {
            display: inline-flex;
        }
        .kb-drv-tile-badge {
            top: 10px;
            right: 34px;
        }
    }

    @media (max-width: 359.98px) {
        .kb-drv-menu-grid {
            gap: 0.5rem;
        }
        .kb-drv-tile {
            padding: 0.8rem 0.35rem 0.7rem;
        }
        .kb-drv-tile-icon {
            width: 44px;
            height: 44px;
            font-size: 1.25rem;
        }
        .kb-drv-tile-title {
            font-size: 0.76rem;
        }
    }

    /* Harmonious pastel icon palettes */
    .kb-ico-teal   { background: linear-gradient(135deg, #ccfbf1 0%, #f0fdfa 100%); color: #0f766e; border: 1px solid #99f6e4; }
    .kb-ico-amber  { background: linear-gradient(135deg, #fef3c7 0%, #fffbeb 100%); color: #b45309; border: 1px solid #fcd34d; }
    .kb-ico-danger { background: linear-gradient(135deg, #fee2e2 0%, #fef2f2 100%); color: #b91c1c; border: 1px solid #fca5a5; }
    .kb-ico-indigo { background: linear-gradient(135deg, #e0e7ff 0%, #eef2ff 100%); color: #4338ca; border: 1px solid #c7d2fe; }
    .kb-ico-rose   { background: linear-gradient(135deg, #ffe4e6 0%, #fff1f2 100%); color: #be123c; border: 1px solid #fecdd3; }
    .kb-ico-sky    { background: linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 100%); color: #0369a1; border: 1px solid #bae6fd; }
    .kb-ico-slate  { background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 100%); color: #065f46; border: 1px solid #6ee7b7; }

    /* Highlight ring saat kartu Informasi Penugasan dibuka dari menu */
    .kb-assignment-highlight {
        animation: kbAssignFlash 1.4s ease;
    }
    @keyframes kbAssignFlash {
        0%   { box-shadow: 0 0 0 0 rgba(15, 118, 110, 0.45); border-color: #0f766e; }
        50%  { box-shadow: 0 0 0 8px rgba(15, 118, 110, 0.16); border-color: #0f766e; }
        100% { box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04); }
    }

    /* Info rows in Assignment card */
    .kb-assign-item {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.85rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        height: 100%;
    }
    .kb-assign-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    .kb-assign-body {
        min-width: 0;
        flex: 1 1 0%;
    }
</style>
@endpush

@section('content')
@if(isset($activeWarnings) && $activeWarnings->isNotEmpty())
    @php $topSp = $activeWarnings->first(); @endphp
    <div class="alert {{ $topSp->level >= 3 ? 'alert-danger' : 'alert-warning' }} border-0 shadow-sm rounded-4 d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="small">
            <div class="fw-bold mb-1">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Surat Peringatan Aktif: <span class="badge {{ $topSp->levelBadgeClass() }} ms-1">{{ $topSp->levelLabel() }}</span>
                @if($activeWarnings->count() > 1)
                    <span class="text-muted fw-normal">({{ $activeWarnings->count() }} SP aktif)</span>
                @endif
            </div>
            <div>{{ $topSp->subject }} — berlaku s/d <strong>{{ $topSp->valid_until->format('d/m/Y') }}</strong>.</div>
        </div>
        <a href="{{ route('warnings.mine') }}" class="btn btn-sm {{ $topSp->level >= 3 ? 'btn-danger' : 'btn-dark' }} rounded-pill px-3 fw-semibold">
            Lihat Surat Peringatan
        </a>
    </div>
@endif

{{-- ===== 1. HERO STATUS ABSENSI ===== --}}
<div class="kb-drv-hero mb-4">
    <div class="d-flex justify-content-between align-items-start gap-3 mb-3 position-relative" style="z-index: 1;">
        <div style="min-width: 0; flex: 1 1 0%;">
            <div class="kb-drv-hero-status mb-1">Status Absensi Saat Ini</div>
            @if($openSession)
                <div class="h4 fw-bold mb-1">Sesi Kerja Terbuka</div>
                <div class="small" style="color: #cbd5e1;">
                    <i class="bi bi-clock me-1"></i>Masuk pukul <strong>{{ $openSession->check_in_at->format('H:i') }} WIB</strong> · {{ $openSession->checkInLocation?->name ?? '-' }}
                </div>
            @elseif($todaySessions->isNotEmpty())
                <div class="h4 fw-bold mb-1">Absensi Hari Ini Selesai</div>
                <div class="small" style="color: #bbf7d0;">
                    <i class="bi bi-check-circle-fill me-1"></i>{{ $todaySessions->count() }} sesi tercatat hari ini
                </div>
            @else
                <div class="h4 fw-bold mb-1">Belum Absen Masuk</div>
                <div class="small" style="color: #cbd5e1;">Silakan lakukan absensi saat berada di lokasi tugas Anda.</div>
            @endif
        </div>
        <span class="kb-drv-hero-icon">
            @if($openSession)
                <i class="bi bi-briefcase-fill"></i>
            @elseif($todaySessions->isNotEmpty())
                <i class="bi bi-check-circle-fill"></i>
            @else
                <i class="bi bi-geo-alt-fill"></i>
            @endif
        </span>
    </div>

    <div class="position-relative" style="z-index: 1;">
        @include('attendance.partials.schedule-countdown', ['countdown' => $countdown ?? null])

        <div class="row g-2 align-items-stretch">
            <div class="col-12 col-sm-7 col-lg-5">
                @if(($statusInfo['action'] ?? null) === 'waiting_checkin')
                    <a href="{{ route('attendance.clock.index') }}" class="btn btn-light w-100 kb-drv-hero-cta text-dark">
                        <i class="bi bi-lock-fill me-1 text-secondary"></i>
                        Masuk Dibuka {{ $statusInfo['opens_at']?->format('H:i') ?? '' }} WIB
                    </a>
                @elseif(($statusInfo['action'] ?? null) === 'waiting_checkout')
                    <a href="{{ route('attendance.clock.index') }}" class="btn btn-light w-100 kb-drv-hero-cta text-dark">
                        <i class="bi bi-lock-fill me-1 text-secondary"></i>
                        Pulang Dibuka {{ $statusInfo['opens_at']?->format('H:i') ?? '' }} WIB
                    </a>
                @elseif(($statusInfo['action'] ?? null) === 'blocked')
                    <a href="{{ route('recruitment.certificates.mine') }}" class="btn btn-danger w-100 kb-drv-hero-cta">
                        <i class="bi bi-lock-fill me-1"></i> Absensi Diblokir (Cek Kontrak)
                    </a>
                @else
                    <a href="{{ route('attendance.clock.index') }}" class="btn {{ $openSession ? 'btn-warning text-dark' : 'btn-light text-dark' }} w-100 kb-drv-hero-cta">
                        <i class="bi bi-fingerprint me-1"></i>
                        {{ $openSession ? 'Lakukan Absen Pulang' : 'Buka Halaman Absensi' }}
                    </a>
                @endif
            </div>
            <div class="col-12 col-sm-5 col-lg-3">
                <a href="{{ route('attendance.history.index') }}" class="kb-drv-hero-ghost w-100 h-100">
                    <i class="bi bi-clock-history"></i> Riwayat &amp; Koreksi
                </a>
            </div>
        </div>

        @if(in_array($statusInfo['action'] ?? null, ['waiting_checkin', 'waiting_checkout', 'blocked'], true))
            <div class="kb-drv-hero-sub px-3 py-2 mt-2">
                <i class="bi {{ ($statusInfo['action'] ?? null) === 'blocked' ? 'bi-exclamation-octagon-fill text-warning' : 'bi-info-circle-fill text-info' }} me-1"></i>
                {{ $statusInfo['message'] }}
                @if(($statusInfo['action'] ?? null) === 'waiting_checkout')
                    Jika darurat (mogok/sakit), hubungi Admin atau ajukan Koreksi.
                @endif
            </div>
        @endif
    </div>
</div>

{{-- ===== 2. MENU LAYANAN DRIVER (ICON GRID) ===== --}}
@php
    $spCount = isset($activeWarnings) ? $activeWarnings->count() : 0;
    $ongoingTraining = $ongoingTrainingsCount ?? 0;
    $upcomingTraining = $upcomingTrainingsCount ?? 0;
    $accidentCount = $activeAccidentCasesCount ?? 0;
    $ticketCount = $activeTicketsCount ?? 0;
@endphp
<div class="mb-4">
    <div class="d-flex justify-content-between align-items-end mb-2 px-1">
        <div>
            <h2 class="h6 fw-bold mb-0 text-dark">Layanan Driver</h2>
            <div class="text-muted" style="font-size: 0.78rem;">Pilih menu di bawah untuk membuka layanan Anda</div>
        </div>
    </div>

    <div class="kb-drv-menu-grid">
        {{-- 1. Sertifikat & Kontrak Saya --}}
        <a href="{{ route('recruitment.certificates.mine') }}" class="kb-drv-tile">
            @if($latestCertificate && $latestCertificate->status === 'active')
                <span class="kb-drv-tile-badge bg-success text-white">Aktif</span>
            @endif
            <span class="kb-drv-tile-icon kb-ico-teal">
                <i class="bi bi-award-fill"></i>
            </span>
            <span class="kb-drv-tile-body">
                <span class="kb-drv-tile-title d-block">Sertifikat &amp; Kontrak Saya</span>
                <span class="kb-drv-tile-desc">Kontrak kerja &amp; sertifikat resmi QR</span>
            </span>
            <i class="bi bi-chevron-right kb-drv-tile-arrow"></i>
        </a>

        {{-- 2. Surat Peringatan Saya --}}
        <a href="{{ route('warnings.mine') }}" class="kb-drv-tile">
            @if($spCount > 0)
                <span class="kb-drv-tile-badge bg-danger text-white">{{ $spCount }}</span>
            @endif
            <span class="kb-drv-tile-icon {{ $spCount > 0 ? 'kb-ico-danger' : 'kb-ico-amber' }}">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </span>
            <span class="kb-drv-tile-body">
                <span class="kb-drv-tile-title d-block">Surat Peringatan Saya</span>
                <span class="kb-drv-tile-desc">Riwayat &amp; status pembinaan SP</span>
            </span>
            <i class="bi bi-chevron-right kb-drv-tile-arrow"></i>
        </a>

        {{-- 3. Bimtek & Pembinaan --}}
        <a href="{{ route('trainings.mine') }}" class="kb-drv-tile">
            @if($ongoingTraining > 0)
                <span class="kb-drv-tile-badge bg-primary text-white is-pulse">Buka</span>
            @elseif($upcomingTraining > 0)
                <span class="kb-drv-tile-badge bg-info text-dark">{{ $upcomingTraining }}</span>
            @endif
            <span class="kb-drv-tile-icon kb-ico-indigo">
                <i class="bi bi-mortarboard-fill"></i>
            </span>
            <span class="kb-drv-tile-body">
                <span class="kb-drv-tile-title d-block">Bimtek &amp; Pembinaan</span>
                <span class="kb-drv-tile-desc">Jadwal kegiatan &amp; scan absen QR</span>
            </span>
            <i class="bi bi-chevron-right kb-drv-tile-arrow"></i>
        </a>

        {{-- 4. Kasuistis --}}
        <a href="{{ route('kasuistis.mine') }}" class="kb-drv-tile">
            @if($accidentCount > 0)
                <span class="kb-drv-tile-badge bg-danger text-white">{{ $accidentCount }}</span>
            @endif
            <span class="kb-drv-tile-icon kb-ico-rose">
                <i class="bi bi-car-front-fill"></i>
            </span>
            <span class="kb-drv-tile-body">
                <span class="kb-drv-tile-title d-block">Kasuistis</span>
                <span class="kb-drv-tile-desc">Laporan kecelakaan &amp; status talangan</span>
            </span>
            <i class="bi bi-chevron-right kb-drv-tile-arrow"></i>
        </a>

        {{-- 5. Helpdesk Driver --}}
        <a href="{{ route('helpdesk.mine') }}" class="kb-drv-tile">
            @if($ticketCount > 0)
                <span class="kb-drv-tile-badge bg-info text-dark">{{ $ticketCount }}</span>
            @endif
            <span class="kb-drv-tile-icon kb-ico-sky">
                <i class="bi bi-headset"></i>
            </span>
            <span class="kb-drv-tile-body">
                <span class="kb-drv-tile-title d-block">Helpdesk Driver</span>
                <span class="kb-drv-tile-desc">Laporkan kendala &amp; hubungi Admin</span>
            </span>
            <i class="bi bi-chevron-right kb-drv-tile-arrow"></i>
        </a>

        {{-- 6. Informasi Penugasan --}}
        <a href="#informasiPenugasan" class="kb-drv-tile" id="kbJumpAssignment">
            <span class="kb-drv-tile-icon kb-ico-slate">
                <i class="bi bi-pin-map-fill"></i>
            </span>
            <span class="kb-drv-tile-body">
                <span class="kb-drv-tile-title d-block">Informasi Penugasan</span>
                <span class="kb-drv-tile-desc">Lokasi tugas, jadwal &amp; status wajah</span>
            </span>
            <i class="bi bi-chevron-right kb-drv-tile-arrow"></i>
        </a>
    </div>
</div>

{{-- ===== 3. INFORMASI PENUGASAN ANDA ===== --}}
<div class="kb-card p-3 p-sm-4" id="informasiPenugasan">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="kb-assign-icon kb-ico-slate"><i class="bi bi-pin-map-fill"></i></span>
            <div>
                <h2 class="h6 fw-bold mb-0">Informasi Penugasan Anda</h2>
                <div class="text-muted" style="font-size: 0.76rem;">Ringkasan lokasi, jadwal kerja, wajah &amp; kontrak aktif</div>
            </div>
        </div>
        <a href="{{ route('attendance.my-schedule') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="bi bi-calendar-week me-1"></i> Jadwal Lengkap
        </a>
    </div>

    <div class="row g-3">
        {{-- Lokasi Absensi Aktif --}}
        <div class="col-md-6">
            <div class="kb-assign-item">
                <span class="kb-assign-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-geo-alt-fill"></i></span>
                <div class="kb-assign-body">
                    <div class="small text-muted fw-medium mb-1">Lokasi Absensi Aktif</div>
                    @if($activeLocations->isEmpty())
                        <div class="text-danger small fw-medium"><i class="bi bi-exclamation-circle me-1"></i>Belum ada lokasi yang ditugaskan. Hubungi Admin.</div>
                    @else
                        <ul class="list-unstyled mb-0 small">
                            @foreach($activeLocations as $assign)
                                <li class="mb-1">
                                    <strong>{{ $assign->location?->name }}</strong>
                                    <span class="text-muted">(Radius {{ $assign->location?->radius_meters }} m)</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>

        {{-- Status Wajah & Sertifikat --}}
        <div class="col-md-6">
            <div class="kb-assign-item">
                <span class="kb-assign-icon bg-success bg-opacity-10 text-success"><i class="bi bi-person-check-fill"></i></span>
                <div class="kb-assign-body">
                    <div class="small text-muted fw-medium mb-1">Status Registrasi Wajah</div>
                    <div class="mb-2">
                        @if($latestFaceProfile?->status === 'approved')
                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Disetujui</span>
                        @elseif($latestFaceProfile?->status === 'pending')
                            <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu Persetujuan Admin</span>
                        @else
                            <span class="badge bg-secondary">Belum Terdaftar</span>
                            <a href="{{ route('attendance.face.enroll') }}" class="ms-2 small fw-semibold text-decoration-none">Daftar Wajah</a>
                        @endif
                    </div>

                    <div class="small text-muted fw-medium mb-1 pt-2 border-top">Kontrak &amp; Sertifikat</div>
                    @if($latestCertificate)
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="small">
                                <span class="badge {{ $latestCertificate->statusBadgeClass() }}">{{ $latestCertificate->statusLabel() }}</span>
                                <span class="font-monospace ms-1">{{ $latestCertificate->certificate_number }}</span>
                                <div class="text-muted" style="font-size: 0.76rem;">Berlaku s/d {{ $latestCertificate->valid_until->format('d/m/Y') }}</div>
                            </div>
                            <a href="{{ route('recruitment.certificates.show', $latestCertificate) }}" class="btn btn-sm btn-outline-primary py-1 px-2" style="font-size: 0.76rem;">
                                <i class="bi bi-award me-1"></i> Lihat
                            </a>
                        </div>
                    @elseif($latestContract)
                        <span class="badge {{ $latestContract->statusBadgeClass() }}">{{ $latestContract->statusLabel() }}</span>
                        <span class="small text-muted ms-1">{{ $latestContract->contract_number }}</span>
                    @else
                        <div class="small text-muted">Belum ada kontrak &amp; sertifikat aktif. <a href="{{ route('recruitment.certificates.mine') }}" class="text-decoration-none fw-medium">Lihat detail</a></div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Jadwal Absensi Hari Ini --}}
        <div class="col-12">
            <div class="kb-assign-item">
                <span class="kb-assign-icon bg-info bg-opacity-10 text-info"><i class="bi bi-calendar2-check-fill"></i></span>
                <div class="kb-assign-body">
                    <div class="small text-muted fw-medium mb-1">Jadwal Absensi Hari Ini</div>
                    @if($activeSchedule && $activeSchedule->schedule)
                        @php
                            $sch = $activeSchedule->schedule;
                            $todaySch = $sch->todaySummary();
                        @endphp
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                            <span class="fw-semibold">{{ $sch->name }}</span>
                            <span class="badge {{ $sch->type === 'flexible' ? 'bg-info text-dark' : 'bg-primary' }}">
                                {{ $sch->type === 'flexible' ? 'Fleksibel' : 'Tetap' }}
                            </span>
                        </div>

                        @if($todaySch['is_working_day'])
                            <div class="row g-2 small">
                                <div class="col-6 col-sm-4">
                                    <div class="text-muted" style="font-size: 0.75rem;">Jam Masuk ({{ $todaySch['day_name'] }})</div>
                                    <div class="fw-bold text-primary">
                                        @if($todaySch['type'] === 'flexible' && $todaySch['latest_check_in'])
                                            {{ $todaySch['start_time'] }} – {{ $todaySch['latest_check_in'] }} WIB
                                        @else
                                            {{ $todaySch['start_time'] }} WIB
                                        @endif
                                    </div>
                                </div>
                                <div class="col-6 col-sm-4">
                                    <div class="text-muted" style="font-size: 0.75rem;">Jam Pulang</div>
                                    <div class="fw-bold text-dark">{{ $todaySch['end_time'] ? $todaySch['end_time'].' WIB' : 'Fleksibel' }}</div>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <div class="text-muted" style="font-size: 0.75rem;">Batas Tepat Waktu</div>
                                    <div class="fw-semibold text-dark">
                                        <i class="bi bi-alarm text-warning me-1"></i>{{ $todaySch['on_time_deadline'] }} WIB
                                        <span class="text-muted fw-normal">(tol. {{ $todaySch['tolerance_minutes'] }} mnt)</span>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="small text-success fw-medium">
                                <i class="bi bi-calendar-check me-1"></i> Hari {{ $todaySch['day_name'] }} adalah <strong>Hari Libur</strong> pada jadwal Anda.
                            </div>
                        @endif

                        @if($sch->rules->isNotEmpty())
                            <details class="mt-2 pt-2 border-top">
                                <summary class="small text-primary fw-medium" style="cursor: pointer; font-size: 0.8rem;">Lihat jadwal lengkap Senin–Minggu</summary>
                                <div class="table-responsive mt-2">
                                    <table class="table table-sm mb-0 bg-white rounded border" style="font-size: 0.78rem;">
                                        <tbody>
                                            @foreach($sch->rules->where('sequence', 1) as $rule)
                                                <tr>
                                                    <td class="fw-medium">{{ \App\Modules\Attendance\Models\AttendanceScheduleRule::dayName($rule->day_of_week) }}</td>
                                                    @if($rule->is_working_day && $rule->start_time)
                                                        <td>
                                                            @if($sch->type === 'flexible' && $rule->latest_check_in)
                                                                Masuk {{ substr($rule->start_time, 0, 5) }}–{{ substr($rule->latest_check_in, 0, 5) }}
                                                            @else
                                                                Masuk {{ substr($rule->start_time, 0, 5) }}
                                                            @endif
                                                            · Pulang {{ $rule->end_time ? substr($rule->end_time, 0, 5) : '-' }} WIB
                                                        </td>
                                                    @else
                                                        <td class="text-muted">Libur</td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        @endif
                    @else
                        <div class="small text-muted">Belum ada jadwal khusus yang ditugaskan. Hubungi Admin.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const jumpBtn = document.getElementById('kbJumpAssignment');
    const target = document.getElementById('informasiPenugasan');
    if (jumpBtn && target) {
        jumpBtn.addEventListener('click', (e) => {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            target.classList.remove('kb-assignment-highlight');
            void target.offsetWidth;
            target.classList.add('kb-assignment-highlight');
        });
    }
});
</script>
@endpush
