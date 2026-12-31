<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @php $isNativeDriverApp = str_contains((string) request()->userAgent(), 'NatyarzaavDriverApp'); @endphp
    <meta name="viewport" content="width=device-width, initial-scale=1{{ $isNativeDriverApp ? ', maximum-scale=1, user-scalable=no' : '' }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Natyarzaav Outsourcing</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-nav-mark-dark.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
@php
    $authUser = auth()->user();
    $canUsersDriver = $authUser->can('drivers.manage') || $authUser->can('users.view') || $authUser->can('warnings.view') || $authUser->can('bpjs.view') || $authUser->can('training.view') || $authUser->can('equipment.view') || $authUser->can('kasuistis.view') || $authUser->can('helpdesk.view') || $authUser->can('announcements.view') || $authUser->can('leaves.view');
    $canRecruitment = $authUser->can('recruitment.view') || $authUser->can('contracts.view') || $authUser->can('certificates.view');
    $canLocations = $authUser->can('attendance.locations.manage');
    $canPresensiAdmin = $authUser->can('attendance.schedules.manage')
        || $authUser->can('attendance.monitor')
        || $authUser->can('attendance.review')
        || $authUser->can('attendance.reports')
        || $authUser->can('attendance.face.approve');
    $canSelfAttendance = $authUser->can('attendance.clock') || $authUser->can('attendance.face.enroll');
    $canSystem = $authUser->can('roles.manage') || $authUser->can('settings.manage') || $authUser->can('audit.view');
    $hasManagementAccess = $canUsersDriver || $canRecruitment || $canLocations || $canPresensiAdmin || $canSystem;
    $isPengguna = ! $hasManagementAccess && $canSelfAttendance;
    $orgName = \App\Support\SettingsRepository::get('organization_name', 'PT Natyarzaav');
@endphp
<body class="{{ $isPengguna ? 'kb-has-bottom-nav' : '' }}">

<div class="kb-sidebar-backdrop" id="kbSidebarBackdrop"></div>

<div class="kb-shell">
    <aside class="kb-sidebar" id="kbSidebar">
        <a href="{{ route('dashboard') }}" class="kb-sidebar-brand">
            <img src="{{ asset('images/logo-nav-light.png') }}" alt="PT. Natyarza Artha Vardhana" style="height: 38px; width: auto; max-width: 210px; object-fit: contain;">
        </a>

        <nav class="py-2 flex-grow-1">
            <div class="kb-nav-section">Utama</div>
            <a href="{{ route('dashboard') }}" class="kb-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>

            @if($canUsersDriver)
                <div class="kb-nav-section">Pengguna &amp; Driver</div>
                @can('drivers.manage')
                <a href="{{ route('drivers.index') }}" class="kb-nav-link {{ request()->routeIs('drivers.*') ? 'active' : '' }}">
                    <i class="bi bi-truck-front"></i> Manajemen Driver
                </a>
                @endcan
                @can('users.view')
                <a href="{{ route('users.index') }}" class="kb-nav-link {{ request()->routeIs('users.*', 'categories.*', 'registrations.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> Manajemen Pengguna
                </a>
                @endcan
                @can('warnings.view')
                <a href="{{ route('warnings.index') }}" class="kb-nav-link {{ request()->routeIs('warnings.*') ? 'active' : '' }}">
                    <i class="bi bi-exclamation-triangle"></i> Surat Peringatan
                </a>
                @endcan
                @can('bpjs.view')
                <a href="{{ route('bpjs.index') }}" class="kb-nav-link {{ request()->routeIs('bpjs.*') ? 'active' : '' }}">
                    <i class="bi bi-heart-pulse"></i> BPJS Driver
                </a>
                @endcan
                @can('training.view')
                <a href="{{ route('trainings.index') }}" class="kb-nav-link {{ request()->routeIs('trainings.*') ? 'active' : '' }}">
                    <i class="bi bi-mortarboard"></i> Bimtek &amp; Pembinaan
                </a>
                @endcan
                @can('equipment.view')
                <a href="{{ route('equipment.index') }}" class="kb-nav-link {{ request()->routeIs('equipment.*') ? 'active' : '' }}">
                    <i class="bi bi-bag-check"></i> Kelengkapan Driver
                </a>
                @endcan
                @can('kasuistis.view')
                <a href="{{ route('kasuistis.index') }}" class="kb-nav-link {{ request()->routeIs('kasuistis.*') && !request()->routeIs('kasuistis.mine*') ? 'active' : '' }}">
                    <i class="bi bi-car-front"></i>
                    <span class="flex-grow-1">Kasuistis</span>
                    @if(($pendingKasuistisCount ?? 0) > 0)
                        <span class="badge rounded-pill bg-danger ms-auto" data-kb-kasuistis-badge title="{{ $pendingKasuistisCount }} laporan kecelakaan baru menunggu penanganan">
                            {{ $pendingKasuistisCount }}
                        </span>
                    @endif
                </a>
                @endcan
                @can('helpdesk.view')
                <a href="{{ route('helpdesk.index') }}" class="kb-nav-link {{ request()->routeIs('helpdesk.*') && !request()->routeIs('helpdesk.mine*') ? 'active' : '' }}">
                    <i class="bi bi-headset"></i>
                    <span class="flex-grow-1">Helpdesk Driver</span>
                    @if(($pendingHelpdeskCount ?? 0) > 0)
                        <span class="badge rounded-pill bg-info text-dark ms-auto" data-kb-helpdesk-badge title="{{ $pendingHelpdeskCount }} laporan kendala driver baru menunggu respons">
                            {{ $pendingHelpdeskCount }}
                        </span>
                    @endif
                </a>
                @endcan
                @can('announcements.view')
                <a href="{{ route('announcements.admin.index') }}" class="kb-nav-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}">
                    <i class="bi bi-megaphone"></i> Berita &amp; Acara
                </a>
                @endcan
                @can('leaves.view')
                <a href="{{ route('leaves.admin.index') }}" class="kb-nav-link {{ request()->routeIs('leaves.admin.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar2-minus"></i>
                    <span class="flex-grow-1">Izin &amp; Cuti</span>
                    @if(($pendingLeavesCount ?? 0) > 0)
                        <span class="badge rounded-pill bg-warning text-dark ms-auto" data-kb-leaves-badge title="{{ $pendingLeavesCount }} pengajuan izin/cuti menunggu persetujuan">
                            {{ $pendingLeavesCount }}
                        </span>
                    @endif
                </a>
                @endcan
            @endif

            @if($canRecruitment)
                <div class="kb-nav-section">Recruitment &amp; Kontrak Mitra</div>
                @can('recruitment.view')
                <a href="{{ route('recruitment.applications.index') }}" class="kb-nav-link {{ request()->routeIs('recruitment.applications.*') ? 'active' : '' }}">
                    <i class="bi bi-person-plus"></i>
                    <span class="flex-grow-1">Recruitment Driver</span>
                    @if(($pendingRecruitmentCount ?? 0) > 0)
                        <span class="badge rounded-pill bg-warning text-dark ms-auto" data-kb-recruitment-badge title="{{ $pendingRecruitmentCount }} pendaftaran calon driver perlu ditindaklanjuti">
                            {{ $pendingRecruitmentCount }}
                        </span>
                    @endif
                </a>
                @endcan
                @can('contracts.view')
                <a href="{{ route('recruitment.contracts.index') }}" class="kb-nav-link {{ request()->routeIs('recruitment.contracts.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-text"></i> Kontrak Mitra
                </a>
                @endcan
                @can('certificates.view')
                <a href="{{ route('recruitment.certificates.index') }}" class="kb-nav-link {{ request()->routeIs('recruitment.certificates.*') ? 'active' : '' }}">
                    <i class="bi bi-award"></i> Sertifikat Mitra
                </a>
                @endcan
            @endif

            @if($canLocations)
                <div class="kb-nav-section">Lokasi &amp; Penugasan</div>
                <a href="{{ route('attendance.locations.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.locations.*') ? 'active' : '' }}">
                    <i class="bi bi-geo-alt"></i> Lokasi Absensi
                </a>
                <a href="{{ route('attendance.location-assignments.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.location-assignments.*') ? 'active' : '' }}">
                    <i class="bi bi-pin-map"></i> Penugasan Lokasi
                </a>
            @endif

            @if($canPresensiAdmin)
                <div class="kb-nav-section">Presensi &amp; Monitoring</div>
                @can('attendance.schedules.manage')
                <a href="{{ route('attendance.schedules.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.schedules.*', 'attendance.schedule-assignments.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar-week"></i> Jadwal Kerja
                </a>
                @endcan
                @can('attendance.monitor')
                <a href="{{ route('attendance.monitoring.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.monitoring.*') ? 'active' : '' }}">
                    <i class="bi bi-activity"></i> Monitoring Absensi
                </a>
                @endcan
                @can('attendance.review')
                <a href="{{ route('attendance.review.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.review.*', 'attendance.corrections.*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard-check"></i> Review Absensi
                </a>
                @endcan
                @can('attendance.reports')
                <a href="{{ route('attendance.reports.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> Laporan
                </a>
                @endcan
                @can('attendance.face.approve')
                <a href="{{ route('attendance.face.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.face.*') ? 'active' : '' }}">
                    <i class="bi bi-person-bounding-box"></i>
                    <span class="flex-grow-1">Verifikasi Wajah</span>
                    @if(($pendingFaceApprovalCount ?? 0) > 0)
                        <span class="badge rounded-pill bg-warning text-dark ms-auto" title="{{ $pendingFaceApprovalCount }} pendaftaran wajah menunggu persetujuan">
                            {{ $pendingFaceApprovalCount }}
                        </span>
                    @endif
                </a>
                @endcan
            @endif

            @if($isPengguna && $canSelfAttendance)
                <div class="kb-nav-section">Absensi Driver</div>
                @can('attendance.clock')
                <a href="{{ route('attendance.clock.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.clock.*') ? 'active' : '' }}">
                    <i class="bi bi-person-bounding-box"></i> Absensi
                </a>
                <a href="{{ route('attendance.my-schedule') }}" class="kb-nav-link {{ request()->routeIs('attendance.my-schedule') ? 'active' : '' }}">
                    <i class="bi bi-calendar-week"></i> Jadwal Kerja
                </a>
                <a href="{{ route('attendance.history.index') }}" class="kb-nav-link {{ request()->routeIs('attendance.history.*', 'attendance.corrections.*') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i> Riwayat Absensi
                </a>
                @endcan
                @can('attendance.face.enroll')
                <a href="{{ route('attendance.face.enroll') }}" class="kb-nav-link {{ request()->routeIs('attendance.face.*') ? 'active' : '' }}">
                    <i class="bi bi-person-bounding-box"></i> Registrasi Wajah
                </a>
                @endcan
                <a href="{{ route('recruitment.certificates.mine') }}" class="kb-nav-link {{ request()->routeIs('recruitment.certificates.*') ? 'active' : '' }}">
                    <i class="bi bi-award"></i> Sertifikat &amp; Kontrak
                </a>
                <a href="{{ route('warnings.mine') }}" class="kb-nav-link {{ request()->routeIs('warnings.mine') ? 'active' : '' }}">
                    <i class="bi bi-exclamation-triangle"></i> Surat Peringatan
                </a>
                <a href="{{ route('trainings.mine') }}" class="kb-nav-link {{ request()->routeIs('trainings.mine') ? 'active' : '' }}">
                    <i class="bi bi-mortarboard"></i> Bimtek &amp; Pembinaan
                </a>
                <a href="{{ route('kasuistis.mine') }}" class="kb-nav-link {{ request()->routeIs('kasuistis.mine*') ? 'active' : '' }}">
                    <i class="bi bi-car-front"></i> Kasuistis (Kecelakaan)
                </a>
                <a href="{{ route('helpdesk.mine') }}" class="kb-nav-link {{ request()->routeIs('helpdesk.mine*') ? 'active' : '' }}">
                    <i class="bi bi-headset"></i> Helpdesk Driver
                </a>
                <a href="{{ route('bpjs.mine') }}" class="kb-nav-link {{ request()->routeIs('bpjs.mine') ? 'active' : '' }}">
                    <i class="bi bi-heart-pulse"></i> BPJS
                </a>
                <a href="{{ route('equipment.mine') }}" class="kb-nav-link {{ request()->routeIs('equipment.mine') ? 'active' : '' }}">
                    <i class="bi bi-bag-check"></i> Kelengkapan Kerja
                </a>
                <a href="{{ route('announcements.feed') }}" class="kb-nav-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}">
                    <i class="bi bi-megaphone"></i> Berita &amp; Acara
                </a>
                <a href="{{ route('leaves.mine') }}" class="kb-nav-link {{ request()->routeIs('leaves.mine*') ? 'active' : '' }}">
                    <i class="bi bi-calendar2-minus"></i> Izin &amp; Cuti
                </a>
            @endif

            @if($canSystem)
                <div class="kb-nav-section">Sistem</div>
                @can('roles.manage')
                <a href="{{ route('roles.index') }}" class="kb-nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i> Hak Akses Role
                </a>
                @endcan
                @can('settings.manage')
                <a href="{{ route('settings.index') }}" class="kb-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i class="bi bi-sliders"></i> Pengaturan
                </a>
                @endcan
                @can('audit.view')
                <a href="{{ route('audit-logs.index') }}" class="kb-nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i> Audit Log
                </a>
                @endcan
            @endif

            @if($isPengguna)
                <div class="kb-nav-section">Akun</div>
                <a href="{{ route('profile.show') }}" class="kb-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <i class="bi bi-person-circle"></i> Profil
                </a>
                <a href="{{ route('password.change') }}" class="kb-nav-link {{ request()->routeIs('password.change*') ? 'active' : '' }}">
                    <i class="bi bi-key"></i> Pengaturan Password
                </a>
            @endif
        </nav>

        <div class="p-3 border-top border-secondary border-opacity-25 small text-secondary">
            <div class="text-truncate text-white fw-medium">{{ $authUser->name }}</div>
            <div class="text-truncate">{{ $authUser->getRoleNames()->implode(', ') }} · {{ $authUser->category?->name }}</div>
        </div>
    </aside>

    <div class="kb-main">
        <header class="kb-topbar">
            <div class="d-flex align-items-center gap-2">
                @if(! $isPengguna)
                    <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" data-kb-sidebar-toggle aria-label="Menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                @else
                    <img src="{{ asset('images/logo-nav-mark-dark.png') }}" alt="NAV" class="d-lg-none flex-shrink-0" style="height: 24px; width: auto;">
                @endif
                <div>
                    <h1 class="h6 mb-0 fw-semibold">@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <div class="text-muted" style="font-size: 0.78rem;">@yield('page_subtitle')</div>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-light border position-relative d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" aria-label="Notifikasi" title="Notifikasi">
                    <i class="bi {{ ($unreadNotificationsCount ?? 0) > 0 ? 'bi-bell-fill text-primary' : 'bi-bell text-secondary' }}"></i>
                    @if(($unreadNotificationsCount ?? 0) > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.62rem; padding: 0.2em 0.45em;" data-kb-notif-badge>
                            {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
                        </span>
                    @endif
                </a>
                @if(($pendingLeavesCount ?? 0) > 0)
                    <a href="{{ route('leaves.admin.index', ['status' => 'pending', 'month' => '']) }}" class="btn btn-sm btn-warning text-dark d-inline-flex align-items-center gap-1 fw-semibold" title="{{ $pendingLeavesCount }} pengajuan izin/cuti menunggu persetujuan">
                        <i class="bi bi-calendar2-minus"></i>
                        <span class="d-none d-sm-inline">Izin &amp; Cuti</span>
                        <span class="badge rounded-pill bg-dark text-warning">{{ $pendingLeavesCount }}</span>
                    </a>
                @endif
                @if(($pendingKasuistisCount ?? 0) > 0)
                    <a href="{{ route('kasuistis.index', ['status' => 'reported']) }}" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1 fw-semibold" title="{{ $pendingKasuistisCount }} laporan kecelakaan baru menunggu penanganan">
                        <i class="bi bi-car-front-fill"></i>
                        <span class="d-none d-sm-inline">Kasuistis</span>
                        <span class="badge rounded-pill bg-white text-danger">{{ $pendingKasuistisCount }}</span>
                    </a>
                @endif
                @if(($pendingHelpdeskCount ?? 0) > 0)
                    <a href="{{ route('helpdesk.index', ['status' => 'open']) }}" class="btn btn-sm btn-info text-dark d-inline-flex align-items-center gap-1 fw-semibold" title="{{ $pendingHelpdeskCount }} laporan kendala driver baru menunggu respons">
                        <i class="bi bi-headset"></i>
                        <span class="d-none d-sm-inline">Helpdesk</span>
                        <span class="badge rounded-pill bg-dark text-info">{{ $pendingHelpdeskCount }}</span>
                    </a>
                @endif
                @if(($pendingRecruitmentCount ?? 0) > 0)
                    <a href="{{ route('recruitment.applications.index') }}" class="btn btn-sm btn-warning text-dark d-inline-flex align-items-center gap-1 fw-semibold" title="{{ $pendingRecruitmentCount }} pendaftaran calon driver perlu ditindaklanjuti">
                        <i class="bi bi-person-plus-fill"></i>
                        <span class="d-none d-sm-inline">Recruitment</span>
                        <span class="badge rounded-pill bg-dark text-warning">{{ $pendingRecruitmentCount }}</span>
                    </a>
                @endif
                @if(($pendingFaceApprovalCount ?? 0) > 0)
                    <a href="{{ route('attendance.face.index') }}" class="btn btn-sm btn-warning text-dark d-inline-flex align-items-center gap-1 fw-semibold" title="{{ $pendingFaceApprovalCount }} pendaftaran wajah menunggu persetujuan Admin">
                        <i class="bi bi-bell-fill"></i>
                        <span class="d-none d-sm-inline">Verifikasi Wajah</span>
                        <span class="badge rounded-pill bg-dark text-warning">{{ $pendingFaceApprovalCount }}</span>
                    </a>
                @endif
                <span class="badge bg-light text-dark border d-none d-md-inline-flex align-items-center gap-1 fw-normal">
                    <i class="bi bi-clock text-primary"></i>
                    <span>{{ now()->translatedFormat('d M Y, H:i') }} WIB</span>
                </span>

                <div class="dropdown">
                    <button class="btn btn-sm btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        @if($authUser->profile?->photo_path)
                            <img src="{{ route('users.photo', $authUser) }}?v={{ $authUser->profile->updated_at?->timestamp }}" alt="Foto" class="rounded-circle" style="width: 22px; height: 22px; object-fit: cover;">
                        @else
                            <i class="bi bi-person-circle text-primary"></i>
                        @endif
                        <span class="d-none d-sm-inline">{{ $authUser->username }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold small">{{ $authUser->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $authUser->identity_number ?? 'Tanpa Nomor Identitas' }}</div>
                        </li>
                        <li><a class="dropdown-item small" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>Profil</a></li>
                        @if($isPengguna)
                            <li><a class="dropdown-item small" href="{{ route('recruitment.certificates.mine') }}"><i class="bi bi-award me-2"></i>Sertifikat &amp; Kontrak</a></li>
                            <li><a class="dropdown-item small" href="{{ route('warnings.mine') }}"><i class="bi bi-exclamation-triangle me-2"></i>Surat Peringatan</a></li>
                            <li><a class="dropdown-item small" href="{{ route('trainings.mine') }}"><i class="bi bi-mortarboard me-2"></i>Bimtek &amp; Pembinaan</a></li>
                            <li><a class="dropdown-item small" href="{{ route('kasuistis.mine') }}"><i class="bi bi-car-front me-2"></i>Kasuistis (Kecelakaan)</a></li>
                            <li><a class="dropdown-item small" href="{{ route('helpdesk.mine') }}"><i class="bi bi-headset me-2"></i>Helpdesk Driver</a></li>
                            <li><a class="dropdown-item small" href="{{ route('bpjs.mine') }}"><i class="bi bi-heart-pulse me-2"></i>BPJS</a></li>
                            <li><a class="dropdown-item small" href="{{ route('equipment.mine') }}"><i class="bi bi-bag-check me-2"></i>Kelengkapan Kerja</a></li>
                            <li><a class="dropdown-item small" href="{{ route('announcements.feed') }}"><i class="bi bi-megaphone me-2"></i>Berita &amp; Acara</a></li>
                            <li><a class="dropdown-item small" href="{{ route('leaves.mine') }}"><i class="bi bi-calendar2-minus me-2"></i>Izin &amp; Cuti</a></li>
                            <li><a class="dropdown-item small" href="{{ route('attendance.face.enroll') }}"><i class="bi bi-person-bounding-box me-2"></i>Registrasi Wajah</a></li>
                        @endif
                        <li><a class="dropdown-item small" href="{{ route('password.change') }}"><i class="bi bi-key me-2"></i>Ganti Password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item small text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="kb-content">
            @if(session('temp_password_once'))
                @php
                    $tpInfo = session('temp_password_info') ?? [
                        'name' => session('temp_password_user'),
                        'username' => null,
                        'identity_number' => null,
                        'phone' => null,
                        'password' => session('temp_password_once'),
                        'expires_at' => null,
                    ];
                    $loginUrl = route('login');
                    $copyLines = [
                        'Halo ' . ($tpInfo['name'] ?? 'Mitra PT Natyarzaav') . ', akun Natyarzaav Outsourcing Anda sudah aktif.',
                        'Link Login: ' . $loginUrl,
                    ];
                    if (! empty($tpInfo['username'])) {
                        $copyLines[] = 'Username: ' . $tpInfo['username'];
                    }
                    if (! empty($tpInfo['identity_number'])) {
                        $copyLines[] = 'No. Identitas: ' . $tpInfo['identity_number'];
                    }
                    $copyLines[] = 'Password Sementara: ' . ($tpInfo['password'] ?? session('temp_password_once'));
                    $copyLines[] = 'Catatan: Saat login pertama, Anda dapat memilih mengganti password atau tetap memakai password sementara ini' . (! empty($tpInfo['expires_at']) ? ' (berlaku untuk login pertama s/d ' . $tpInfo['expires_at'] . ').' : '.');
                    $copyMessage = implode("\n", $copyLines);

                    $waUrl = null;
                    if (! empty($tpInfo['phone'])) {
                        $digits = preg_replace('/\D+/', '', (string) $tpInfo['phone']);
                        if (str_starts_with($digits, '0')) {
                            $digits = '62' . substr($digits, 1);
                        }
                        if (strlen($digits) >= 9) {
                            $waUrl = 'https://wa.me/' . $digits . '?text=' . rawurlencode($copyMessage);
                        }
                    }
                @endphp
                <div class="alert alert-warning border-warning shadow-sm d-flex align-items-start gap-2" role="alert">
                    <i class="bi bi-shield-exclamation fs-5 mt-1"></i>
                    <div class="flex-grow-1">
                        <div class="fw-bold mb-1">Informasi Login Awal (Hanya Ditampilkan Sekali)</div>
                        <div class="small mb-2">
                            Serahkan langsung kepada <strong>{{ $tpInfo['name'] ?? session('temp_password_user') }}</strong>. Saat login pertama, pengguna dapat memilih mengganti password atau tetap memakai password sementara
                            @if(! empty($tpInfo['expires_at']))
                                (login pertama berlaku s/d <strong>{{ $tpInfo['expires_at'] }}</strong>).
                            @else
                                .
                            @endif
                        </div>

                        <div class="bg-white border rounded p-3 mb-2 small" style="max-width: 520px;">
                            <div class="row g-1">
                                @if(! empty($tpInfo['username']))
                                    <div class="col-5 text-muted">Username</div>
                                    <div class="col-7 font-monospace fw-bold user-select-all">{{ $tpInfo['username'] }}</div>
                                @endif
                                @if(! empty($tpInfo['identity_number']))
                                    <div class="col-5 text-muted">No. Identitas (Alternatif Login)</div>
                                    <div class="col-7 font-monospace fw-bold user-select-all">{{ $tpInfo['identity_number'] }}</div>
                                @endif
                                <div class="col-5 text-muted">Password Sementara</div>
                                <div class="col-7 font-monospace fw-bold fs-6 text-dark user-select-all">{{ $tpInfo['password'] ?? session('temp_password_once') }}</div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-dark" id="kbCopyLoginBtn"
                                    data-copy-text="{{ $copyMessage }}">
                                <i class="bi bi-clipboard me-1"></i> Salin Info Login
                            </button>
                            @if($waUrl)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-success">
                                    <i class="bi bi-whatsapp me-1"></i> Kirim via WhatsApp
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <script>
                    (function () {
                        const btn = document.getElementById('kbCopyLoginBtn');
                        if (!btn) return;
                        btn.addEventListener('click', async function () {
                            const text = btn.getAttribute('data-copy-text') || '';
                            try {
                                if (navigator.clipboard && window.isSecureContext) {
                                    await navigator.clipboard.writeText(text);
                                } else {
                                    const ta = document.createElement('textarea');
                                    ta.value = text;
                                    document.body.appendChild(ta);
                                    ta.select();
                                    document.execCommand('copy');
                                    ta.remove();
                                }
                                btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin!';
                                setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard me-1"></i> Salin Info Login'; }, 2500);
                            } catch (e) {}
                        });
                    })();
                </script>
            @endif

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>{{ session('warning') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-x-circle-fill"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon me-1"></i> Terdapat kesalahan pada input:</div>
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-2 border-top bg-white text-muted small d-flex justify-content-between no-print">
            <span>&copy; {{ date('Y') }} {{ $orgName }}</span>
            <span>Natyarzaav Outsourcing</span>
        </footer>
    </div>
</div>

@if($isPengguna)
    <style>
        .kb-bottom-nav-cta-badge {
            width: 52px;
            height: 52px;
            margin-top: -22px;
            border: 3px solid #ffffff;
            background: linear-gradient(145deg, #0d9488 0%, #134e4a 100%);
            box-shadow: 0 6px 18px rgba(13, 148, 136, 0.38);
            transition: transform 0.14s ease, box-shadow 0.16s ease;
        }
        .kb-bottom-nav-item.kb-bottom-nav-cta:active .kb-bottom-nav-cta-badge {
            transform: scale(0.93);
        }
        .kb-bottom-nav-item.kb-bottom-nav-cta.active .kb-bottom-nav-cta-badge {
            background: linear-gradient(145deg, #14b8a6 0%, #0f766e 100%);
            box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.28), 0 8px 20px rgba(15, 118, 110, 0.42);
        }
    </style>
    <nav class="kb-bottom-nav d-lg-none no-print" aria-label="Navigasi Driver">
        <a href="{{ route('dashboard') }}" class="kb-bottom-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('dashboard') ? 'bi-house-door-fill' : 'bi-house-door' }}"></i>
            <span>Beranda</span>
        </a>
        <a href="{{ route('attendance.history.index') }}" class="kb-bottom-nav-item {{ request()->routeIs('attendance.history.*', 'attendance.corrections.*') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('attendance.history.*', 'attendance.corrections.*') ? 'bi-clock-fill' : 'bi-clock-history' }}"></i>
            <span>Riwayat</span>
        </a>
        <a href="{{ route('attendance.clock.index') }}" class="kb-bottom-nav-item kb-bottom-nav-cta {{ request()->routeIs('attendance.clock.*') ? 'active' : '' }}">
            <span class="kb-bottom-nav-cta-badge" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7 3H5a2 2 0 0 0-2 2v2" />
                    <path d="M17 3h2a2 2 0 0 1 2 2v2" />
                    <path d="M21 17v2a2 2 0 0 1-2 2h-2" />
                    <path d="M7 21H5a2 2 0 0 1-2-2v-2" />
                    <path d="M9 10v.5" />
                    <path d="M15 10v.5" />
                    <path d="M12 10v2.5h-1" />
                    <path d="M9 15.5c.85.85 1.85 1.25 3 1.25s2.15-.4 3-1.25" />
                </svg>
            </span>
            <span>Absensi</span>
        </a>
        <a href="{{ route('leaves.mine') }}" class="kb-bottom-nav-item {{ request()->routeIs('leaves.mine*') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('leaves.mine*') ? 'bi-calendar2-minus-fill' : 'bi-calendar2-minus' }}"></i>
            <span>Izin</span>
        </a>
        <a href="{{ route('attendance.my-schedule') }}" class="kb-bottom-nav-item {{ request()->routeIs('attendance.my-schedule') ? 'active' : '' }}">
            <i class="bi {{ request()->routeIs('attendance.my-schedule') ? 'bi-calendar-week-fill' : 'bi-calendar-week' }}"></i>
            <span>Jadwal</span>
        </a>
    </nav>
@endif

@stack('scripts')
<script>
    // Registrasi token Push Notification (FCM) otomatis saat dibuka di APK Android
    (function () {
        window.__kbOpenNotificationUrl = function (targetUrl) {
            if (typeof targetUrl === 'string' && targetUrl.startsWith('/')) {
                window.location.href = targetUrl;
            } else if (typeof targetUrl === 'string' && targetUrl.startsWith(window.location.origin)) {
                window.location.href = targetUrl;
            }
        };

        const registerToken = async () => {
            if (!window.flutter_inappwebview || typeof window.flutter_inappwebview.callHandler !== 'function') {
                return;
            }
            if (sessionStorage.getItem('kb_fcm_registered') === '1') {
                return;
            }
            try {
                const res = await window.flutter_inappwebview.callHandler('getFcmToken');
                if (!res || !res.token) return;
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const resp = await fetch('{{ route('notifications.device-token.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        token: String(res.token),
                        platform: String(res.platform || 'android'),
                        app_version: String(res.app_version || ''),
                    }),
                });
                if (resp.ok) {
                    sessionStorage.setItem('kb_fcm_registered', '1');
                }
            } catch (e) {}
        };

        window.addEventListener('flutterInAppWebViewPlatformReady', registerToken);
        setTimeout(registerToken, 1200);
    })();
</script>
</body>
</html>
