@extends('layouts.app')

@section('title', 'Helpdesk Driver')
@section('page_title', 'Helpdesk Driver')
@section('page_subtitle', 'Pelaporan kendala operasional, armada, penumpang, administrasi, dan tindak lanjut keluhan driver')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="kb-stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="text-muted small">Total Laporan</div>
                <div class="h4 fw-bold mb-0">{{ $stats['total'] }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Terbanyak: {{ $stats['top_category'] }}</div>
            </div>
            <span class="kb-stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-headset"></i></span>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="kb-stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="text-muted small">Laporan Baru</div>
                <div class="h4 fw-bold mb-0 {{ $stats['open'] > 0 ? 'text-danger' : 'text-success' }}">{{ $stats['open'] }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">
                    @if($stats['urgent_open'] > 0)
                        <span class="text-danger fw-semibold">{{ $stats['urgent_open'] }} mendesak</span>
                    @else
                        Menunggu respons kantor
                    @endif
                </div>
            </div>
            <span class="kb-stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-inbox-fill"></i></span>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="kb-stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="text-muted small">Sedang Diproses</div>
                <div class="h4 fw-bold mb-0 text-primary">{{ $stats['in_progress'] }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Dalam tindak lanjut tim</div>
            </div>
            <span class="kb-stat-icon bg-info bg-opacity-10 text-info-emphasis"><i class="bi bi-hourglass-split"></i></span>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="kb-stat-card d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="text-muted small">Selesai Ditangani</div>
                <div class="h4 fw-bold mb-0 text-success">{{ $stats['resolved'] }}</div>
                <div class="text-muted" style="font-size: 0.74rem;">Kendala telah teratasi</div>
            </div>
            <span class="kb-stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-check2-circle"></i></span>
        </div>
    </div>
</div>

<div class="kb-card p-3 mb-3">
    <form method="GET" action="{{ route('helpdesk.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Cari Tiket / Driver / Judul</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="No. tiket, nama driver, nopol, judul...">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach(\App\Modules\Core\Models\DriverTicket::STATUS_LABELS as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Kategori</label>
            <select name="category" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach(\App\Modules\Core\Models\DriverTicket::CATEGORY_LABELS as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('category') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Prioritas</label>
            <select name="priority" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach(\App\Modules\Core\Models\DriverTicket::PRIORITY_LABELS as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('priority') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 d-flex gap-2 flex-wrap justify-content-md-end">
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('helpdesk.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            <a href="{{ route('helpdesk.export', request()->query()) }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
            </a>
            @can('helpdesk.manage')
                <a href="{{ route('helpdesk.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>Catat Laporan
                </a>
            @endcan
        </div>
    </form>
</div>

<div class="kb-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>No. Tiket &amp; Waktu</th>
                    <th>Driver</th>
                    <th>Kategori &amp; Permasalahan</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $t)
                    <tr>
                        <td>
                            <div class="font-monospace fw-semibold text-dark">{{ $t->ticket_number }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $t->created_at?->translatedFormat('d M Y, H:i') }} WIB</div>
                            <div class="mt-1">
                                <span class="badge bg-light text-dark border">
                                    <i class="bi {{ $t->submitted_via === 'driver' ? 'bi-phone' : 'bi-person-workspace' }} me-1"></i>
                                    {{ $t->submitted_via === 'driver' ? 'Driver' : 'Admin' }}
                                </span>
                                @if($t->replies_count > 0)
                                    <span class="badge bg-info-subtle text-info-emphasis">{{ $t->replies_count }} balasan</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $t->user?->name ?? '-' }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $t->user?->identity_number ?? $t->user?->username }}</div>
                            @if($t->vehicle_plate)
                                <span class="badge bg-dark-subtle text-dark font-monospace mt-1">{{ $t->vehicle_plate }}</span>
                            @endif
                        </td>
                        <td style="max-width: 280px;">
                            <span class="badge bg-light text-dark border mb-1">{{ $t->categoryLabel() }}</span>
                            <div class="fw-semibold text-dark text-truncate" title="{{ $t->subject }}">{{ $t->subject }}</div>
                            @if($t->location)
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $t->location }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $t->priorityBadgeClass() }}">{{ $t->priorityLabel() }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $t->statusBadgeClass() }}">{{ $t->statusLabel() }}</span>
                            @if($t->assignee)
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">Oleh: {{ $t->assignee->name }}</div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('helpdesk.show', $t) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-chat-left-text me-1"></i>Tindak Lanjut
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-check2-circle fs-2 d-block mb-2 text-success opacity-75"></i>
                            Belum ada laporan permasalahan driver yang masuk.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($tickets->hasPages())
        <div class="p-3 border-top">
            {{ $tickets->links() }}
        </div>
    @endif
</div>
@endsection
