@extends('layouts.app')

@section('title', 'BPJS')
@section('page_title', 'BPJS')
@section('page_subtitle', 'Status kepesertaan BPJS Kesehatan & BPJS Ketenagakerjaan (JKK)')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Beranda
    </a>
    <span class="badge px-3 py-2 fs-6 {{ $activeCount === 2 ? 'bg-success' : ($activeCount === 1 ? 'bg-warning text-dark' : 'bg-secondary') }}">
        {{ $activeCount }}/2 Terdaftar Aktif
    </span>
</div>

<div class="row g-3" style="max-width: 920px;">
    {{-- BPJS Kesehatan --}}
    <div class="col-md-6">
        <div class="kb-card p-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-3 bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px; font-size: 1.35rem;">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </span>
                    <div>
                        <h2 class="h6 fw-bold mb-0">BPJS Kesehatan</h2>
                        <div class="small text-muted">Jaminan Kesehatan Nasional</div>
                    </div>
                </div>
                <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($healthStatus) }}">
                    {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($healthStatus) }}
                </span>
            </div>

            <dl class="row small mb-3 flex-grow-1">
                <dt class="col-5 text-muted">No. Kartu</dt>
                <dd class="col-7 font-monospace fw-semibold">{{ $bpjs?->health_number ?: '—' }}</dd>
                <dt class="col-5 text-muted">Kelas</dt>
                <dd class="col-7">{{ $bpjs?->health_class ?: '—' }}</dd>
                <dt class="col-5 text-muted">Aktif Sejak</dt>
                <dd class="col-7">{{ $bpjs?->health_active_since?->copy()->locale('id')->translatedFormat('d M Y') ?? '—' }}</dd>
            </dl>

            @if($bpjs?->health_card_path)
                <a href="{{ route('bpjs.card', [$user, 'health']) }}" target="_blank" class="btn btn-outline-success btn-sm w-100 fw-semibold">
                    <i class="bi bi-card-image me-1"></i> Lihat Kartu Digital
                </a>
            @else
                <div class="small text-muted text-center bg-light border rounded py-2">
                    Kartu digital belum diunggah oleh Admin.
                </div>
            @endif
        </div>
    </div>

    {{-- BPJS Ketenagakerjaan (JKK) --}}
    <div class="col-md-6">
        <div class="kb-card p-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-3 bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px; font-size: 1.35rem;">
                        <i class="bi bi-shield-check"></i>
                    </span>
                    <div>
                        <h2 class="h6 fw-bold mb-0">BPJS Ketenagakerjaan</h2>
                        <div class="small text-muted">Kecelakaan Kerja (JKK) &amp; lainnya</div>
                    </div>
                </div>
                <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($employmentStatus) }}">
                    {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($employmentStatus) }}
                </span>
            </div>

            <dl class="row small mb-3 flex-grow-1">
                <dt class="col-5 text-muted">No. KPJ</dt>
                <dd class="col-7 font-monospace fw-semibold">{{ $bpjs?->employment_number ?: '—' }}</dd>
                <dt class="col-5 text-muted">Program</dt>
                <dd class="col-7">
                    @if(! empty($programs))
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($programs as $p)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $p }}</span>
                            @endforeach
                        </div>
                    @else
                        —
                    @endif
                </dd>
                <dt class="col-5 text-muted">Aktif Sejak</dt>
                <dd class="col-7">{{ $bpjs?->employment_active_since?->copy()->locale('id')->translatedFormat('d M Y') ?? '—' }}</dd>
            </dl>

            @if($bpjs?->employment_card_path)
                <a href="{{ route('bpjs.card', [$user, 'employment']) }}" target="_blank" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                    <i class="bi bi-card-image me-1"></i> Lihat Kartu Digital
                </a>
            @else
                <div class="small text-muted text-center bg-light border rounded py-2">
                    Kartu digital belum diunggah oleh Admin.
                </div>
            @endif
        </div>
    </div>

    @if($bpjs?->notes)
        <div class="col-12">
            <div class="kb-card p-3 small">
                <div class="fw-semibold mb-1 text-muted"><i class="bi bi-sticky me-1"></i>Catatan Admin</div>
                <div>{{ $bpjs->notes }}</div>
            </div>
        </div>
    @endif

    <div class="col-12">
        <div class="small text-muted">
            <i class="bi bi-info-circle me-1"></i>
            Data &amp; kartu digital BPJS dikelola oleh Admin PT Natyarzaav. Bila terdapat ketidaksesuaian nomor atau status, silakan hubungi kantor atau buat laporan di menu <a href="{{ route('helpdesk.mine.create') }}" class="text-decoration-none fw-medium">Helpdesk Driver</a>.
        </div>
    </div>
</div>
@endsection
