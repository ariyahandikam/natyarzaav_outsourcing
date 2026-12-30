@extends('layouts.app')

@section('title', 'Kasuistis — Penanganan Kecelakaan')
@section('page_title', 'Kasuistis (Penanganan Kecelakaan)')
@section('page_subtitle', 'Pencatatan insiden kecelakaan armada, rincian biaya kerusakan, mekanisme pembiayaan & status talangan')

@section('content')
{{-- Ringkasan Statistik --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="kb-stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="text-muted small">Total Kasus</div>
                <div class="h4 fw-bold mb-0">{{ $stats['total'] }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">
                    {{ $stats['active'] }} masih aktif
                    @if($stats['reported'] > 0)
                        · <span class="text-danger fw-semibold">{{ $stats['reported'] }} baru</span>
                    @endif
                </div>
            </div>
            <span class="kb-stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-car-front-fill"></i></span>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="kb-stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="text-muted small">Laporan Baru</div>
                <div class="h4 fw-bold mb-0 {{ $stats['reported'] > 0 ? 'text-danger' : 'text-success' }}">{{ $stats['reported'] }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Menunggu verifikasi Admin</div>
            </div>
            <span class="kb-stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-exclamation-octagon"></i></span>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="kb-stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="text-muted small">Total Biaya Kerusakan</div>
                <div class="h5 fw-bold mb-0 text-dark">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($stats['total_cost']) }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Akumulasi seluruh kasus</div>
            </div>
            <span class="kb-stat-icon bg-warning bg-opacity-10 text-warning-emphasis"><i class="bi bi-wrench-adjustable"></i></span>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="kb-stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="text-muted small">Sisa Talangan Aktif</div>
                <div class="h5 fw-bold mb-0 {{ $stats['outstanding_advance'] > 0 ? 'text-danger' : 'text-success' }}">
                    {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($stats['outstanding_advance']) }}
                </div>
                <div class="text-muted" style="font-size: 0.74rem;">Dari {{ $stats['active_advance_cases'] }} kasus berjalan</div>
            </div>
            <span class="kb-stat-icon bg-info bg-opacity-10 text-info-emphasis"><i class="bi bi-cash-coin"></i></span>
        </div>
    </div>
</div>

{{-- Filter & Aksi --}}
<div class="kb-card p-3 mb-3">
    <form method="GET" action="{{ route('kasuistis.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Cari Kasus / Driver / Nopol</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="No. kasus, nama driver, nopol, lokasi...">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Status Penanganan</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach(\App\Modules\Core\Models\AccidentCase::STATUS_LABELS as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Keparahan</label>
            <select name="severity" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach(\App\Modules\Core\Models\AccidentCase::SEVERITY_LABELS as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('severity') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Status Talangan</label>
            <select name="advance_status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="active_debt" @selected(request('advance_status') === 'active_debt')>Talangan Belum Lunas</option>
                @foreach(\App\Modules\Core\Models\AccidentCase::ADVANCE_STATUS_LABELS as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('advance_status') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 d-flex gap-2 flex-wrap justify-content-md-end">
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('kasuistis.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            <a href="{{ route('kasuistis.export', request()->query()) }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
            </a>
            @can('kasuistis.manage')
                <a href="{{ route('kasuistis.create') }}" class="btn btn-sm btn-danger">
                    <i class="bi bi-plus-circle me-1"></i>Catat Kasus
                </a>
            @endcan
        </div>
    </form>
</div>

{{-- Tabel Daftar Kasus --}}
<div class="kb-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>No. Kasus &amp; Waktu</th>
                    <th>Driver &amp; Armada</th>
                    <th>Kejadian &amp; Lokasi</th>
                    <th>Biaya Kerusakan</th>
                    <th>Pembiayaan &amp; Talangan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cases as $c)
                    <tr>
                        <td>
                            <div class="font-monospace fw-semibold text-dark">{{ $c->case_number }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">
                                {{ $c->incident_at?->translatedFormat('d M Y, H:i') }} WIB
                            </div>
                            <div class="mt-1">
                                <span class="badge {{ $c->severityBadgeClass() }}">{{ $c->severityLabel() }}</span>
                                @if($c->reported_via === 'driver')
                                    <span class="badge bg-light text-dark border" title="Dilaporkan langsung oleh driver dari HP">
                                        <i class="bi bi-phone me-1"></i>Driver
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $c->user?->name ?? '-' }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                {{ $c->user?->identity_number ?? $c->user?->username }}
                            </div>
                            @if($c->vehicle_plate)
                                <span class="badge bg-dark-subtle text-dark font-monospace mt-1">{{ $c->vehicle_plate }}</span>
                            @endif
                        </td>
                        <td style="max-width: 240px;">
                            <div class="fw-medium text-dark text-truncate" title="{{ $c->summary }}">{{ $c->summary }}</div>
                            <div class="text-muted text-truncate" style="font-size: 0.75rem;" title="{{ $c->location }}">
                                <i class="bi bi-geo-alt me-1"></i>{{ $c->location }}
                            </div>
                            @if($c->bpjs_jkk_claimed)
                                <span class="badge bg-success-subtle text-success mt-1"><i class="bi bi-shield-check me-1"></i>Klaim JKK</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($c->total_cost) }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $c->cost_items_count }} item biaya</div>
                        </td>
                        <td>
                            <div class="fw-medium text-dark">{{ $c->financingLabel() }}</div>
                            <div class="mt-1">
                                <span class="badge {{ $c->advanceBadgeClass() }}">{{ $c->advanceStatusLabel() }}</span>
                            </div>
                            @if($c->advance_amount > 0)
                                <div class="text-muted mt-1" style="font-size: 0.74rem;">
                                    Talangan: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($c->advance_amount) }}
                                    @if($c->remainingAdvance() > 0)
                                        · <span class="text-danger fw-semibold">Sisa {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($c->remainingAdvance()) }}</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $c->statusBadgeClass() }}">{{ $c->statusLabel() }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('kasuistis.show', $c) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-folder2-open me-1"></i>Kelola
                            </a>
                            <a href="{{ route('kasuistis.print', $c) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak Berita Acara A4">
                                <i class="bi bi-printer"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-shield-check fs-2 d-block mb-2 text-success opacity-75"></i>
                            Belum ada data kasus kecelakaan yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($cases->hasPages())
        <div class="p-3 border-top">
            {{ $cases->links() }}
        </div>
    @endif
</div>
@endsection
