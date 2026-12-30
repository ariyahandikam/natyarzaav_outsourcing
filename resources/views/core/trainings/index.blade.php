@extends('layouts.app')

@section('title', 'Bimtek & Pembinaan')
@section('page_title', 'Bimtek & Pembinaan Pegawai')
@section('page_subtitle', 'Kelola jadwal kegiatan pembinaan/bimtek, absensi peserta, dan rekap siapa yang selalu ikut')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('trainings.index') }}" class="btn btn-primary">
            <i class="bi bi-calendar-event me-1"></i> Daftar Kegiatan
        </a>
        <a href="{{ route('trainings.recap') }}" class="btn btn-outline-primary">
            <i class="bi bi-trophy me-1"></i> Rekap Keaktifan (Siapa yang Selalu Ikut)
        </a>
    </div>

    @can('training.manage')
        <a href="{{ route('trainings.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Buat Agenda Bimtek
        </a>
    @endcan
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="kb-stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Total Kegiatan</div>
                    <div class="h4 fw-bold mb-0">{{ $summary['total_sessions'] }}</div>
                </div>
                <span class="kb-stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-mortarboard"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Absensi Dibuka</div>
                    <div class="h4 fw-bold mb-0 text-success">{{ $summary['ongoing'] }}</div>
                </div>
                <span class="kb-stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-broadcast"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Selesai</div>
                    <div class="h4 fw-bold mb-0">{{ $summary['completed'] }}</div>
                </div>
                <span class="kb-stat-icon bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-check2-circle"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Total Kehadiran</div>
                    <div class="h4 fw-bold mb-0 text-primary">{{ $summary['total_present'] }}</div>
                </div>
                <span class="kb-stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-people-fill"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="kb-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Pencarian</label>
            <input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Judul kegiatan, kode, lokasi, pembina...">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Kategori</label>
            <select name="category" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Filter</button>
            <a href="{{ route('trainings.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="kb-card">
    @if($sessions->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-mortarboard"></i>
            <div class="fw-medium text-dark mb-1">Belum ada agenda Bimtek &amp; Pembinaan</div>
            <div class="small">Buat agenda pembinaan atau bimtek pertama untuk mulai mencatat kehadiran pegawai/driver.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Kegiatan</th>
                        <th>Jadwal &amp; Lokasi</th>
                        <th>Kehadiran Peserta</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sessions as $s)
                        @php
                            $pct = $s->attendances_count > 0 ? (int) round(($s->present_count / $s->attendances_count) * 100) : 0;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('trainings.show', $s) }}" class="fw-semibold text-decoration-none">{{ $s->title }}</a>
                                <div class="small text-muted">
                                    <span class="font-monospace">{{ $s->code }}</span>
                                    · <span class="badge bg-light text-dark border fw-normal">{{ $s->categoryLabel() }}</span>
                                </div>
                            </td>
                            <td class="small">
                                <div class="fw-medium">{{ $s->session_date->translatedFormat('d M Y') }} · {{ $s->timeRangeLabel() }}</div>
                                <div class="text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $s->location }}</div>
                            </td>
                            <td class="small" style="min-width: 170px;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span><strong>{{ $s->present_count }}</strong> / {{ $s->attendances_count }} Hadir</span>
                                    <span class="fw-semibold text-primary">{{ $pct }}%</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-success" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $s->statusBadgeClass() }}">{{ $s->statusLabel() }}</span>
                                @if($s->isCheckinOpen())
                                    <div class="small text-success mt-1"><i class="bi bi-qr-code me-1"></i>QR Dinamis Aktif</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('trainings.show', $s) }}" class="btn btn-outline-primary">Kelola / Absen</a>
                                    <a href="{{ route('trainings.print', $s) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak Daftar Hadir A4">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $sessions->links() }}</div>
    @endif
</div>
@endsection
