@extends('layouts.app')

@section('title', 'Rekap Keaktifan Bimtek')
@section('page_title', 'Rekap Keaktifan Bimtek & Pembinaan')
@section('page_subtitle', 'Lihat pegawai/driver yang selalu ikut (100%), aktif, maupun yang perlu pembinaan lanjutan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('trainings.index') }}" class="btn btn-outline-primary">
            <i class="bi bi-calendar-event me-1"></i> Daftar Kegiatan
        </a>
        <a href="{{ route('trainings.recap') }}" class="btn btn-primary">
            <i class="bi bi-trophy me-1"></i> Rekap Keaktifan (Siapa yang Selalu Ikut)
        </a>
    </div>

    <a href="{{ route('trainings.recap.export', request()->query()) }}" class="btn btn-sm btn-outline-success">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV (Excel)
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <a href="{{ route('trainings.recap', request()->except('predicate')) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Pegawai</div>
                        <div class="h4 fw-bold mb-0">{{ $summary['total_employees'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-people"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('trainings.recap', array_merge(request()->query(), ['predicate' => 'always'])) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Selalu Ikut (100%)</div>
                        <div class="h4 fw-bold mb-0 text-success">{{ $summary['always_present'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-trophy-fill"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('trainings.recap', array_merge(request()->query(), ['predicate' => 'active'])) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Aktif (75%–99%)</div>
                        <div class="h4 fw-bold mb-0 text-primary">{{ $summary['active_participants'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-check-circle-fill"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('trainings.recap', array_merge(request()->query(), ['predicate' => 'needs_attention'])) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Perlu Pembinaan (&lt;75%)</div>
                        <div class="h4 fw-bold mb-0 text-danger">{{ $summary['needs_attention'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-exclamation-circle-fill"></i></span>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="kb-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Cari Pegawai / Driver</label>
            <input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Nama, no. identitas, HP...">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Dari Tanggal</label>
            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Sampai Tanggal</label>
            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Kategori</label>
            <select name="category" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Predikat</label>
            <select name="predicate" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="always" @selected(request('predicate') === 'always')>Selalu Ikut (100%)</option>
                <option value="active" @selected(request('predicate') === 'active')>Aktif (75%–99%)</option>
                <option value="needs_attention" @selected(request('predicate') === 'needs_attention')>Perlu Pembinaan (&lt;75%)</option>
                <option value="none" @selected(request('predicate') === 'none')>Belum Ada Kegiatan</option>
            </select>
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
        </div>
    </form>
</div>

<div class="kb-card">
    @if($rows->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-trophy"></i>
            <div>Tidak ada data pegawai sesuai filter.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 44px;">No</th>
                        <th>Pegawai / Driver</th>
                        <th class="text-center">Diundang</th>
                        <th class="text-center">Hadir</th>
                        <th class="text-center">Izin</th>
                        <th class="text-center">Tidak Hadir</th>
                        <th style="min-width: 150px;">Persentase</th>
                        <th>Predikat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $idx => $r)
                        <tr>
                            <td class="small text-muted">{{ $idx + 1 }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $r['user']->name }}</div>
                                <div class="text-muted" style="font-size: 0.74rem;">
                                    {{ $r['user']->category?->name ?? '-' }}
                                    @if($r['user']->identity_number) · <span class="font-monospace">{{ $r['user']->identity_number }}</span> @endif
                                </div>
                            </td>
                            <td class="text-center small fw-semibold">{{ $r['total_sessions'] }}</td>
                            <td class="text-center small fw-bold text-success">{{ $r['present_count'] }}</td>
                            <td class="text-center small text-warning-emphasis">{{ $r['excused_count'] }}</td>
                            <td class="text-center small text-danger">{{ $r['absent_count'] }}</td>
                            <td>
                                @if($r['rate'] !== null)
                                    <div class="d-flex align-items-center gap-2 small">
                                        <div class="progress flex-grow-1" style="height: 7px;">
                                            <div
                                                class="progress-bar {{ $r['rate'] === 100 ? 'bg-success' : ($r['rate'] >= 75 ? 'bg-primary' : 'bg-danger') }}"
                                                style="width: {{ $r['rate'] }}%"
                                            ></div>
                                        </div>
                                        <span class="fw-semibold" style="min-width: 38px;">{{ $r['rate'] }}%</span>
                                    </div>
                                @else
                                    <span class="small text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $r['predicate_class'] }}">{{ $r['predicate_label'] }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
