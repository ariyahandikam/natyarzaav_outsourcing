@extends('layouts.app')

@section('title', 'Surat Peringatan (SP 1–3)')
@section('page_title', 'Surat Peringatan (SP 1, SP 2, SP 3)')
@section('page_subtitle', 'Pembinaan disiplin dan pencatatan riwayat Surat Peringatan pegawai & mitra driver')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="kb-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-muted small">SP 1 Aktif</div>
                    <div class="h4 fw-bold mb-0">{{ $summary['active_sp1'] }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Peringatan pertama</div>
                </div>
                <span class="kb-stat-icon bg-warning bg-opacity-25 text-warning-emphasis">
                    <i class="bi bi-exclamation-circle"></i>
                </span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kb-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-muted small">SP 2 Aktif</div>
                    <div class="h4 fw-bold mb-0">{{ $summary['active_sp2'] }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Peringatan kedua</div>
                </div>
                <span class="kb-stat-icon" style="background: #ffedd5; color: #c2410c;">
                    <i class="bi bi-exclamation-triangle"></i>
                </span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kb-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-muted small">SP 3 Aktif (Terakhir)</div>
                    <div class="h4 fw-bold mb-0 text-danger">{{ $summary['active_sp3'] }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Peringatan terakhir</div>
                </div>
                <span class="kb-stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-exclamation-octagon"></i>
                </span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kb-stat-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-muted small">Total Riwayat SP</div>
                    <div class="h4 fw-bold mb-0">{{ $summary['total_all'] }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Aktif, dicabut &amp; kedaluwarsa</div>
                </div>
                <span class="kb-stat-icon bg-secondary bg-opacity-10 text-secondary">
                    <i class="bi bi-file-earmark-text"></i>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2 flex-wrap">
        <input type="text" name="q" class="form-control form-control-sm" style="width: 240px;" value="{{ request('q') }}" placeholder="Cari nama, no. surat, perihal...">
        <select name="level" class="form-select form-select-sm" style="width: 135px;">
            <option value="">Semua Tingkat</option>
            <option value="1" @selected(request('level') === '1')>SP 1</option>
            <option value="2" @selected(request('level') === '2')>SP 2</option>
            <option value="3" @selected(request('level') === '3')>SP 3 (Terakhir)</option>
        </select>
        <select name="status" class="form-select form-select-sm" style="width: 145px;">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="expired" @selected(request('status') === 'expired')>Kedaluwarsa</option>
            <option value="revoked" @selected(request('status') === 'revoked')>Dicabut</option>
        </select>
        <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
        <a href="{{ route('warnings.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
    </form>

    @can('warnings.manage')
        <a href="{{ route('warnings.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Terbitkan Surat Peringatan
        </a>
    @endcan
</div>

<div class="kb-card">
    @if($warnings->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-exclamation-triangle"></i>
            <div class="fw-medium text-dark mb-1">Belum ada Surat Peringatan</div>
            <div class="small">Seluruh pegawai dan mitra driver saat ini bersih dari catatan Surat Peringatan.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>No. Surat &amp; Tingkat</th>
                        <th>Pegawai / Driver</th>
                        <th>Kategori &amp; Perihal</th>
                        <th>Masa Berlaku</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($warnings as $w)
                        <tr>
                            <td>
                                <span class="badge {{ $w->levelBadgeClass() }} me-1">{{ $w->levelLabel() }}</span>
                                <span class="font-monospace small fw-semibold">{{ $w->warning_number }}</span>
                                <div class="small text-muted">Terbit: {{ $w->issued_date->format('d/m/Y') }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $w->user?->name ?? '-' }}</div>
                                <div class="small text-muted">
                                    {{ $w->user?->category?->name ?? '-' }}
                                    @if($w->user?->identity_number) · {{ $w->user->identity_number }} @endif
                                </div>
                            </td>
                            <td class="small">
                                <span class="badge bg-light text-dark border mb-1">{{ $w->categoryLabel() }}</span>
                                <div class="fw-medium text-dark">{{ $w->subject }}</div>
                            </td>
                            <td class="small">
                                <div>s/d <strong>{{ $w->valid_until->format('d/m/Y') }}</strong></div>
                                @if($w->signed_document_path)
                                    <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>TTD Diunggah</span>
                                @else
                                    <span class="text-muted">Belum unggah TTD</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $w->effectiveStatusBadgeClass() }}">{{ $w->effectiveStatusLabel() }}</span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('warnings.show', $w) }}" class="btn btn-outline-primary">Detail</a>
                                    <a href="{{ route('warnings.print', $w) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak A4">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $warnings->links() }}</div>
    @endif
</div>
@endsection
