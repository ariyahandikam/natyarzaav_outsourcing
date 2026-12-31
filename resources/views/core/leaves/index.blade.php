@extends('layouts.app')

@section('title', 'Perizinan & Cuti')
@section('page_title', 'Perizinan & Cuti Driver')
@section('page_subtitle', 'Kelola pengajuan Izin, Sakit, dan Cuti driver · kuota saat ini ' . $stats['quota'] . 'x/bulan')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="kb-card p-3">
            <div class="text-muted small">Menunggu Persetujuan</div>
            <div class="h4 fw-bold text-warning-emphasis mb-0">{{ $stats['pending'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-card p-3">
            <div class="text-muted small">Sedang Izin/Cuti Hari Ini</div>
            <div class="h4 fw-bold text-primary mb-0">{{ $stats['active_today'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-card p-3">
            <div class="text-muted small">Disetujui Bulan Ini</div>
            <div class="h4 fw-bold text-success mb-0">{{ $stats['approved_month'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-card p-3">
            <div class="text-muted small">Kuota Default / Bulan</div>
            <div class="h4 fw-bold mb-0">
                {{ $stats['quota'] }}x
                @can('settings.manage')
                    <a href="{{ route('settings.index') }}" class="small fw-normal fs-6 ms-1 text-decoration-none">Ubah</a>
                @endcan
            </div>
        </div>
    </div>
</div>

<div class="kb-card p-3 p-sm-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="q" class="form-control form-control-sm" style="width: 210px;" value="{{ $search }}" placeholder="Cari nama, kode, alasan...">
            <input type="month" name="month" class="form-control form-control-sm" style="width: auto;" value="{{ $month }}" title="Filter berdasarkan bulan pengajuan dibuat">
            <select name="type" class="form-select form-select-sm" style="width: auto;">
                <option value="all">Semua Jenis</option>
                @foreach(\App\Modules\Core\Models\LeaveRequest::TYPE_LABELS as $k => $label)
                    <option value="{{ $k }}" @selected($type === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="form-select form-select-sm" style="width: auto;">
                <option value="all" @selected($status === 'all')>Semua Status</option>
                @foreach(\App\Modules\Core\Models\LeaveRequest::STATUS_LABELS as $k => $label)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            <a href="{{ route('leaves.admin.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </form>

        <div class="d-flex gap-2">
            <a href="{{ route('leaves.admin.export', ['status' => $status, 'type' => $type, 'month' => $month]) }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </a>
            @can('leaves.manage')
                <a href="{{ route('leaves.admin.create') }}" class="btn btn-sm btn-primary fw-semibold">
                    <i class="bi bi-plus-lg me-1"></i> Input Izin / Cuti
                </a>
            @endcan
        </div>
    </div>

    @if($leaves->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-calendar2-minus"></i>
            <div class="fw-medium text-dark mb-1">Belum ada pengajuan izin atau cuti pada filter ini</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Kode &amp; Driver</th>
                        <th>Tgl Pengajuan</th>
                        <th>Jenis</th>
                        <th>Tgl Izin &amp; Durasi</th>
                        <th>Alasan</th>
                        <th>Bukti</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($leaves as $lv)
                        <tr>
                            <td>
                                <a href="{{ route('leaves.admin.show', $lv) }}" class="fw-semibold text-decoration-none">{{ $lv->user?->name ?? '-' }}</a>
                                <div class="text-muted font-monospace" style="font-size: 0.74rem;">{{ $lv->request_number }}</div>
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-medium">{{ $lv->created_at?->copy()->locale('id')->translatedFormat('d M Y') ?? '—' }}</div>
                                <div class="text-muted" style="font-size: 0.74rem;">{{ $lv->created_at?->format('H:i') ?? '' }} WIB</div>
                            </td>
                            <td><span class="badge {{ $lv->typeBadgeClass() }}">{{ $lv->typeLabel() }}</span></td>
                            <td>
                                <div class="fw-medium">{{ $lv->formattedDateRange() }}</div>
                                <div class="text-muted">{{ $lv->total_days }} hari</div>
                            </td>
                            <td style="max-width: 220px;"><div class="text-truncate">{{ $lv->reason }}</div></td>
                            <td>
                                @if($lv->attachment_path)
                                    <a href="{{ route('leaves.admin.attachment', $lv) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                        <i class="bi bi-paperclip"></i> Lihat
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $lv->statusBadgeClass() }}">{{ $lv->statusLabel() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('leaves.admin.show', $lv) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($leaves->hasPages())
            <div class="mt-3">{{ $leaves->links() }}</div>
        @endif
    @endif
</div>
@endsection
