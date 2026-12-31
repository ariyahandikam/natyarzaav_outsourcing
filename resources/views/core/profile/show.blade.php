@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')

@push('styles')
<style>
    .kb-profile-accordion-card {
        overflow: hidden;
    }
    .kb-profile-collapse-trigger {
        width: 100%;
        border: 0;
        background: transparent;
        padding: 0.95rem 1.05rem;
        text-align: left;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        transition: background-color 0.15s ease;
    }
    @media (min-width: 576px) {
        .kb-profile-collapse-trigger {
            padding: 1.05rem 1.35rem;
        }
    }
    .kb-profile-collapse-trigger:hover {
        background-color: #f8fafc;
    }
    .kb-profile-collapse-trigger:focus-visible {
        outline: 2px solid var(--kb-primary);
        outline-offset: -2px;
    }
    .kb-profile-trigger-main {
        flex: 1 1 0%;
        min-width: 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .kb-profile-trigger-text {
        flex: 1 1 0%;
        min-width: 0;
    }
    .kb-profile-trigger-heading {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.25rem 0.5rem;
        margin-bottom: 0.15rem;
    }
    .kb-profile-trigger-sub {
        display: block;
        font-size: 0.79rem;
        line-height: 1.35;
        color: #64748b;
    }
    .kb-profile-section-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    .kb-collapse-chevron {
        color: #64748b;
        font-size: 1rem;
        flex-shrink: 0;
        transition: transform 0.22s ease, color 0.15s ease;
    }
    .kb-profile-collapse-trigger[aria-expanded="true"] .kb-collapse-chevron {
        transform: rotate(180deg);
        color: var(--kb-primary);
    }
    .kb-profile-collapse-body {
        padding: 1rem 1.05rem 1.2rem;
        border-top: 1px solid #f1f5f9;
    }
    @media (min-width: 576px) {
        .kb-profile-collapse-body {
            padding: 1.1rem 1.35rem 1.35rem;
        }
    }
</style>
@endpush

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="kb-card p-4 text-center">
            <div class="position-relative d-inline-block mb-3">
                @if($user->profile?->photo_path)
                    <img
                        id="kbProfilePhotoPreview"
                        src="{{ route('users.photo', $user) }}?v={{ $user->profile->updated_at?->timestamp }}"
                        alt="Foto Profil"
                        class="rounded-circle border shadow-sm"
                        style="width: 118px; height: 118px; object-fit: cover;"
                    >
                @else
                    <div
                        id="kbProfilePhotoPlaceholder"
                        class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center border"
                        style="width: 118px; height: 118px; font-size: 2.75rem;"
                    >
                        <i class="bi bi-person"></i>
                    </div>
                    <img
                        id="kbProfilePhotoPreview"
                        src=""
                        alt="Preview Foto Profil"
                        class="rounded-circle border shadow-sm d-none"
                        style="width: 118px; height: 118px; object-fit: cover;"
                    >
                @endif
                <label
                    for="kbProfilePhotoInput"
                    class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 shadow-sm d-inline-flex align-items-center justify-content-center"
                    style="width: 34px; height: 34px; cursor: pointer;"
                    title="Ganti Foto Profil"
                >
                    <i class="bi bi-camera-fill"></i>
                </label>
            </div>

            <h2 class="h6 fw-bold mb-1">{{ $user->name }}</h2>
            <div class="text-muted small mb-2">{{ $user->username }}</div>
            <span class="badge bg-primary-subtle text-primary">{{ $user->category?->name }}</span>
            <span class="badge bg-secondary-subtle text-secondary">{{ $user->getRoleNames()->implode(', ') }}</span>

            <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="mt-3 pt-3 border-top text-start">
                @csrf
                <input
                    type="file"
                    name="photo"
                    id="kbProfilePhotoInput"
                    class="d-none"
                    accept="image/jpeg,image/png,.jpg,.jpeg,.png"
                    required
                >
                <div class="d-grid gap-2">
                    <label for="kbProfilePhotoInput" class="btn btn-sm btn-outline-secondary mb-0" style="cursor: pointer;">
                        <i class="bi bi-image me-1"></i> {{ $user->profile?->photo_path ? 'Ganti Foto Profil' : 'Unggah Foto Profil' }}
                    </label>
                    <button type="submit" id="kbProfilePhotoSubmit" class="btn btn-sm btn-primary d-none">
                        <i class="bi bi-upload me-1"></i> Simpan Foto Baru
                    </button>
                    <a href="{{ route('password.change') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-key me-1"></i> Ganti Password
                    </a>
                </div>
                <div class="text-muted text-center mt-2" style="font-size: 0.72rem;">
                    Format JPG/PNG. Foto kamera HP otomatis dioptimalkan.
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const input = document.getElementById('kbProfilePhotoInput');
            const preview = document.getElementById('kbProfilePhotoPreview');
            const placeholder = document.getElementById('kbProfilePhotoPlaceholder');
            const submitBtn = document.getElementById('kbProfilePhotoSubmit');

            input?.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) return;
                const url = URL.createObjectURL(file);
                if (preview) {
                    preview.src = url;
                    preview.classList.remove('d-none');
                }
                placeholder?.classList.add('d-none');
                submitBtn?.classList.remove('d-none');
            });

            // Otomatis buka section accordion saat dibuka lewat link menu (#collapseBpjsSaya, #collapseKelengkapanSaya, dll.)
            const openHashSection = () => {
                const hash = window.location.hash;
                if (!hash || !hash.startsWith('#collapse')) return;
                const el = document.querySelector(hash);
                if (!el) return;
                const card = el.closest('.kb-profile-accordion-card');
                if (window.bootstrap && window.bootstrap.Collapse) {
                    window.bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).show();
                } else {
                    el.classList.add('show');
                    const btn = card?.querySelector('[data-bs-target="' + hash + '"]');
                    btn?.setAttribute('aria-expanded', 'true');
                }
                setTimeout(() => {
                    (card || el).scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 120);
            };
            openHashSection();
            window.addEventListener('hashchange', openHashSection);
        })();
    </script>
    @endpush
    <div class="col-lg-8">
        <div class="d-flex flex-column gap-3">
            {{-- Dropdown 1: Detail Akun --}}
            <div class="kb-card kb-profile-accordion-card">
                <button
                    type="button"
                    class="kb-profile-collapse-trigger"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapseDetailAkun"
                    aria-expanded="false"
                    aria-controls="collapseDetailAkun"
                >
                    <span class="kb-profile-trigger-main">
                        <span class="kb-profile-section-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-person-vcard"></i>
                        </span>
                        <span class="kb-profile-trigger-text">
                            <span class="kb-profile-trigger-heading">
                                <span class="fw-semibold text-dark">Detail Akun</span>
                                <span class="badge {{ $user->isActive() ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ $user->isActive() ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </span>
                            <span class="kb-profile-trigger-sub">Identitas, kontak, SIM &amp; info trayek</span>
                        </span>
                    </span>
                    <i class="bi bi-chevron-down kb-collapse-chevron"></i>
                </button>
                <div id="collapseDetailAkun" class="collapse">
                    <div class="kb-profile-collapse-body">
                        <dl class="row mb-0 small">
                            <dt class="col-sm-4 text-muted">Nomor Identitas PT Natyarzaav</dt>
                            <dd class="col-sm-8">{{ $user->identity_number ?? '—' }}</dd>
                            <dt class="col-sm-4 text-muted">Nomor HP</dt>
                            <dd class="col-sm-8">{{ $user->phone ?? '—' }}</dd>
                            <dt class="col-sm-4 text-muted">Email</dt>
                            <dd class="col-sm-8">{{ $user->email ?? '—' }}</dd>
                            <dt class="col-sm-4 text-muted">Status Akun</dt>
                            <dd class="col-sm-8"><span class="badge {{ $user->isActive() ? 'bg-success' : 'bg-danger' }}">{{ $user->isActive() ? 'Aktif' : 'Nonaktif' }}</span></dd>
                            <dt class="col-sm-4 text-muted">Nomor SIM</dt>
                            <dd class="col-sm-8">{{ $user->profile?->driver_license_number ?? '—' }}</dd>
                            <dt class="col-sm-4 text-muted">Info Trayek</dt>
                            <dd class="col-sm-8">{{ $user->profile?->route_info ?? '—' }}</dd>
                            <dt class="col-sm-4 text-muted mb-sm-0">Login Terakhir</dt>
                            <dd class="col-sm-8 mb-0">{{ $user->last_login_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
                        </dl>
                    </div>
                </div>
            </div>

            @if(! $user->isManagementAccount())
            @php
                $myBpjs = $user->bpjs;
                $myHStat = $user->bpjsHealthStatus();
                $myEStat = $user->bpjsEmploymentStatus();
                $myProgs = is_array($myBpjs?->employment_programs) ? $myBpjs->employment_programs : [];
                $bpjsRegisteredCount = ($myHStat === 'registered' ? 1 : 0) + ($myEStat === 'registered' ? 1 : 0);
                $bpjsBadgeClass = $bpjsRegisteredCount === 2
                    ? 'bg-success-subtle text-success'
                    : ($bpjsRegisteredCount === 1 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary');
            @endphp
            {{-- Dropdown 2: Kepesertaan BPJS Saya --}}
            <div class="kb-card kb-profile-accordion-card">
                <button
                    type="button"
                    class="kb-profile-collapse-trigger"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapseBpjsSaya"
                    aria-expanded="false"
                    aria-controls="collapseBpjsSaya"
                >
                    <span class="kb-profile-trigger-main">
                        <span class="kb-profile-section-icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-shield-check"></i>
                        </span>
                        <span class="kb-profile-trigger-text">
                            <span class="kb-profile-trigger-heading">
                                <span class="fw-semibold text-dark">Kepesertaan BPJS Saya</span>
                                <span class="badge {{ $bpjsBadgeClass }}">{{ $bpjsRegisteredCount }}/2 Terdaftar</span>
                            </span>
                            <span class="kb-profile-trigger-sub">BPJS Kesehatan &amp; Ketenagakerjaan (JKK)</span>
                        </span>
                    </span>
                    <i class="bi bi-chevron-down kb-collapse-chevron"></i>
                </button>
                <div id="collapseBpjsSaya" class="collapse">
                    <div class="kb-profile-collapse-body">
                        <div class="row g-3 small">
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-semibold">BPJS Kesehatan</span>
                                        <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($myHStat) }}">
                                            {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($myHStat) }}
                                        </span>
                                    </div>
                                    <div class="text-muted">No. Kartu: <span class="font-monospace text-dark">{{ $myBpjs?->health_number ?? '—' }}</span></div>
                                    <div class="text-muted">Kelas: <span class="text-dark">{{ $myBpjs?->health_class ?? '—' }}</span></div>
                                    @if($myBpjs?->health_card_path)
                                        <div class="mt-2">
                                            <a href="{{ route('bpjs.card', [$user, 'health']) }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2">
                                                <i class="bi bi-card-image me-1"></i>Lihat Kartu Digital
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-semibold">BPJS Ketenagakerjaan (JKK)</span>
                                        <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($myEStat) }}">
                                            {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($myEStat) }}
                                        </span>
                                    </div>
                                    <div class="text-muted">No. KPJ: <span class="font-monospace text-dark">{{ $myBpjs?->employment_number ?? '—' }}</span></div>
                                    <div class="text-muted">Program: <span class="text-dark">{{ !empty($myProgs) ? implode(', ', $myProgs) : '—' }}</span></div>
                                    @if($myBpjs?->employment_card_path)
                                        <div class="mt-2">
                                            <a href="{{ route('bpjs.card', [$user, 'employment']) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                                <i class="bi bi-card-image me-1"></i>Lihat Kartu Digital
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @php
                $myEqMap = $user->equipments->keyBy('equipment_item_id');
                $totalEq = $equipmentItems->count();
                $receivedEq = $equipmentItems->filter(fn ($i) => ($myEqMap->get($i->id)?->status ?? 'not_issued') === 'issued')->count();
                $eqBadgeClass = ($totalEq > 0 && $receivedEq === $totalEq)
                    ? 'bg-success-subtle text-success'
                    : ($receivedEq > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary');
            @endphp
            {{-- Dropdown 3: Kelengkapan Kerja Saya --}}
            <div class="kb-card kb-profile-accordion-card">
                <button
                    type="button"
                    class="kb-profile-collapse-trigger"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapseKelengkapanSaya"
                    aria-expanded="false"
                    aria-controls="collapseKelengkapanSaya"
                >
                    <span class="kb-profile-trigger-main">
                        <span class="kb-profile-section-icon bg-warning bg-opacity-10 text-warning-emphasis">
                            <i class="bi bi-bag-check"></i>
                        </span>
                        <span class="kb-profile-trigger-text">
                            <span class="kb-profile-trigger-heading">
                                <span class="fw-semibold text-dark">Kelengkapan Kerja Saya</span>
                                <span class="badge {{ $eqBadgeClass }}">{{ $receivedEq }}/{{ $totalEq }} Diterima</span>
                            </span>
                            <span class="kb-profile-trigger-sub">ID Card, seragam, KIP &amp; perlengkapan kerja</span>
                        </span>
                    </span>
                    <i class="bi bi-chevron-down kb-collapse-chevron"></i>
                </button>
                <div id="collapseKelengkapanSaya" class="collapse">
                    <div class="kb-profile-collapse-body">
                        <div class="d-flex justify-content-end mb-3">
                            <a href="{{ route('equipment.print', $user) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-1 px-2">
                                <i class="bi bi-printer me-1"></i> Cetak Tanda Terima
                            </a>
                        </div>
                        <div class="row g-2 small">
                            @foreach($equipmentItems as $item)
                                @php
                                    $eq = $myEqMap->get($item->id);
                                    $st = $eq?->status ?? 'not_issued';
                                @endphp
                                <div class="col-md-4">
                                    <div class="border rounded p-2 px-3 bg-light h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-1 gap-1">
                                            <span class="fw-semibold">{{ $item->shortName() }}</span>
                                            <span class="badge {{ \App\Modules\Core\Models\EmployeeEquipment::statusBadgeClass($st) }}">
                                                {{ \App\Modules\Core\Models\EmployeeEquipment::statusShortLabel($st) }}
                                            </span>
                                        </div>
                                        @if($eq?->item_number)
                                            <div class="text-muted font-monospace" style="font-size: 0.74rem;">No: {{ $eq->item_number }}</div>
                                        @endif
                                        @if($eq?->size)
                                            <div class="text-muted" style="font-size: 0.74rem;">Ukuran: {{ $eq->size }} ({{ $eq->quantity }} pcs)</div>
                                        @endif
                                        @if($eq?->expires_at)
                                            <div class="text-muted" style="font-size: 0.74rem;">s/d {{ $eq->expires_at->format('d/m/Y') }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @php
                $myAccidents = $user->accidentCases;
                $myAccRemaining = $user->activeAccidentAdvanceTotal();
                $myAccBadgeClass = $myAccRemaining > 0
                    ? 'bg-danger-subtle text-danger'
                    : ($myAccidents->isNotEmpty() ? 'bg-info-subtle text-info-emphasis' : 'bg-success-subtle text-success');
                $myAccBadgeText = $myAccRemaining > 0
                    ? 'Sisa ' . \App\Modules\Core\Models\AccidentCase::formatRupiah($myAccRemaining)
                    : ($myAccidents->count() . ' Kasus');
            @endphp
            {{-- Dropdown 4: Kasuistis & Status Talangan --}}
            <div class="kb-card kb-profile-accordion-card">
                <button
                    type="button"
                    class="kb-profile-collapse-trigger"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapseKasuistisSaya"
                    aria-expanded="false"
                    aria-controls="collapseKasuistisSaya"
                >
                    <span class="kb-profile-trigger-main">
                        <span class="kb-profile-section-icon bg-danger bg-opacity-10 text-danger">
                            <i class="bi bi-car-front"></i>
                        </span>
                        <span class="kb-profile-trigger-text">
                            <span class="kb-profile-trigger-heading">
                                <span class="fw-semibold text-dark">Kasuistis &amp; Talangan Saya</span>
                                <span class="badge {{ $myAccBadgeClass }}">{{ $myAccBadgeText }}</span>
                            </span>
                            <span class="kb-profile-trigger-sub">Laporan kecelakaan, biaya kerusakan &amp; cicilan talangan</span>
                        </span>
                    </span>
                    <i class="bi bi-chevron-down kb-collapse-chevron"></i>
                </button>
                <div id="collapseKasuistisSaya" class="collapse">
                    <div class="kb-profile-collapse-body">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <a href="{{ route('kasuistis.mine') }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                                <i class="bi bi-list-ul me-1"></i> Lihat Semua Kasuistis
                            </a>
                            <a href="{{ route('kasuistis.mine.create') }}" class="btn btn-sm btn-danger py-1 px-2">
                                <i class="bi bi-plus-circle me-1"></i> Laporkan Kecelakaan
                            </a>
                        </div>
                        @if($myAccidents->isEmpty())
                            <div class="small text-muted">Belum ada catatan kasus kecelakaan.</div>
                        @else
                            <div class="d-flex flex-column gap-2 small">
                                @foreach($myAccidents->take(3) as $acc)
                                    <a href="{{ route('kasuistis.mine.show', $acc) }}" class="border rounded p-2 px-3 bg-light text-decoration-none text-dark d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                        <div>
                                            <div class="fw-semibold">{{ $acc->summary }}</div>
                                            <div class="text-muted" style="font-size: 0.74rem;">
                                                {{ $acc->case_number }} · {{ $acc->incident_at?->format('d/m/Y') }}
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 align-items-center">
                                            <span class="badge {{ $acc->statusBadgeClass() }}">{{ $acc->statusLabel() }}</span>
                                            @if($acc->remainingAdvance() > 0)
                                                <span class="badge bg-danger-subtle text-danger">Sisa {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($acc->remainingAdvance()) }}</span>
                                            @endif
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            @php
                $myTickets = $user->helpdeskTickets;
                $myOpenTickets = $myTickets->whereIn('status', ['open', 'in_progress'])->count();
                $myTktBadgeClass = $myOpenTickets > 0
                    ? 'bg-primary-subtle text-primary'
                    : ($myTickets->isNotEmpty() ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary');
                $myTktBadgeText = $myOpenTickets > 0
                    ? $myOpenTickets . ' Diproses'
                    : ($myTickets->count() . ' Laporan');
            @endphp
            {{-- Dropdown 5: Helpdesk Driver --}}
            <div class="kb-card kb-profile-accordion-card">
                <button
                    type="button"
                    class="kb-profile-collapse-trigger"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapseHelpdeskSaya"
                    aria-expanded="false"
                    aria-controls="collapseHelpdeskSaya"
                >
                    <span class="kb-profile-trigger-main">
                        <span class="kb-profile-section-icon bg-info bg-opacity-10 text-info-emphasis">
                            <i class="bi bi-headset"></i>
                        </span>
                        <span class="kb-profile-trigger-text">
                            <span class="kb-profile-trigger-heading">
                                <span class="fw-semibold text-dark">Helpdesk Driver Saya</span>
                                <span class="badge {{ $myTktBadgeClass }}">{{ $myTktBadgeText }}</span>
                            </span>
                            <span class="kb-profile-trigger-sub">Laporan kendala armada, lapangan, administrasi &amp; respons kantor</span>
                        </span>
                    </span>
                    <i class="bi bi-chevron-down kb-collapse-chevron"></i>
                </button>
                <div id="collapseHelpdeskSaya" class="collapse">
                    <div class="kb-profile-collapse-body">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <a href="{{ route('helpdesk.mine') }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                                <i class="bi bi-list-ul me-1"></i> Lihat Semua Laporan
                            </a>
                            <a href="{{ route('helpdesk.mine.create') }}" class="btn btn-sm btn-primary py-1 px-2">
                                <i class="bi bi-plus-circle me-1"></i> Buat Laporan Kendala
                            </a>
                        </div>
                        @if($myTickets->isEmpty())
                            <div class="small text-muted">Belum ada laporan kendala yang dikirim.</div>
                        @else
                            <div class="d-flex flex-column gap-2 small">
                                @foreach($myTickets->take(3) as $tkt)
                                    <a href="{{ route('helpdesk.mine.show', $tkt) }}" class="border rounded p-2 px-3 bg-light text-decoration-none text-dark d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                        <div>
                                            <div class="fw-semibold">{{ $tkt->subject }}</div>
                                            <div class="text-muted" style="font-size: 0.74rem;">
                                                {{ $tkt->ticket_number }} · {{ $tkt->categoryLabel() }}
                                            </div>
                                        </div>
                                        <span class="badge {{ $tkt->statusBadgeClass() }}">{{ $tkt->statusLabel() }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
