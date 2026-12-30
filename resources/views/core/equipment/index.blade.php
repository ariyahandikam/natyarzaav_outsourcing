@extends('layouts.app')

@section('title', 'Kelengkapan Driver')
@section('page_title', 'Daftar Kelengkapan Driver')
@section('page_subtitle', 'Pantau penyerahan ID Card, Seragam Kerja, KIP, dan atribut operasional lainnya')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('equipment.index') }}" class="btn btn-primary">
            <i class="bi bi-bag-check me-1"></i> Daftar Kelengkapan
        </a>
        @can('equipment.manage')
            <a href="{{ route('equipment.items.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-sliders me-1"></i> Kelola Jenis Kelengkapan
            </a>
        @endcan
    </div>

    <a href="{{ route('equipment.export', request()->query()) }}" class="btn btn-sm btn-outline-success">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV (Excel)
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <a href="{{ route('equipment.index') }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Driver / Pegawai Aktif</div>
                        <div class="h4 fw-bold mb-0">{{ $summary['total_active'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-people"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('equipment.index', ['equipment_filter' => 'complete']) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Lengkap Semua Wajib</div>
                        <div class="h4 fw-bold mb-0 text-success">{{ $summary['complete'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-check-circle-fill"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('equipment.index', ['equipment_filter' => 'incomplete']) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Belum Lengkap</div>
                        <div class="h4 fw-bold mb-0 text-danger">{{ $summary['incomplete'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-exclamation-circle"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('equipment.index', ['equipment_filter' => 'damaged_lost']) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Rusak / Hilang</div>
                        <div class="h4 fw-bold mb-0 text-warning-emphasis">{{ $summary['damaged_lost'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-warning bg-opacity-25 text-warning-emphasis"><i class="bi bi-tools"></i></span>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="kb-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Pencarian</label>
            <input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Nama, no. identitas, HP, no. KIP...">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Kategori</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status Kelengkapan</label>
            <select name="equipment_filter" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="complete" @selected(request('equipment_filter') === 'complete')>Lengkap Semua Item Wajib</option>
                <option value="incomplete" @selected(request('equipment_filter') === 'incomplete')>Belum Lengkap</option>
                <option value="damaged_lost" @selected(request('equipment_filter') === 'damaged_lost')>Ada Item Rusak / Hilang</option>
                @foreach($items as $it)
                    <option value="missing:{{ $it->id }}" @selected(request('equipment_filter') === 'missing:'.$it->id)>Belum Terima {{ $it->shortName() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status Akun</label>
            <select name="account_status" class="form-select form-select-sm">
                <option value="active" @selected(request('account_status', 'active') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('account_status') === 'inactive')>Nonaktif</option>
                <option value="all" @selected(request('account_status') === 'all')>Semua</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Filter</button>
            <a href="{{ route('equipment.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="kb-card">
    @if($employees->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-bag-check"></i>
            <div>Tidak ada driver/pegawai yang sesuai dengan filter.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Driver / Pegawai</th>
                        @foreach($items as $item)
                            <th>
                                {{ $item->shortName() }}
                                @if(! $item->is_required)
                                    <span class="text-muted fw-normal" style="font-size: 0.68rem;">(Ops)</span>
                                @endif
                            </th>
                        @endforeach
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($employees as $emp)
                        @php $eqMap = $emp->equipments->keyBy('equipment_item_id'); @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold small">{{ $emp->name }}</div>
                                <div class="text-muted" style="font-size: 0.74rem;">
                                    {{ $emp->category?->name ?? '-' }}
                                    @if($emp->identity_number) · <span class="font-monospace">{{ $emp->identity_number }}</span> @endif
                                </div>
                            </td>
                            @foreach($items as $item)
                                @php
                                    $eq = $eqMap->get($item->id);
                                    $st = $eq?->status ?? 'not_issued';
                                @endphp
                                <td class="small">
                                    <span class="badge {{ \App\Modules\Core\Models\EmployeeEquipment::statusBadgeClass($st) }}">
                                        {{ \App\Modules\Core\Models\EmployeeEquipment::statusShortLabel($st) }}
                                    </span>
                                    @if($eq?->size)
                                        <div class="text-muted" style="font-size: 0.72rem;">Uk. <strong>{{ $eq->size }}</strong>{{ $eq->quantity > 1 ? ' ('.$eq->quantity.')' : '' }}</div>
                                    @elseif($eq && $eq->status === 'issued' && $eq->quantity > 1)
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $eq->quantity }} pcs</div>
                                    @endif
                                    @if($eq?->item_number)
                                        <div class="font-monospace text-muted" style="font-size: 0.71rem;">{{ $eq->item_number }}</div>
                                    @endif
                                    @if($eq?->expires_at)
                                        <div class="text-muted" style="font-size: 0.7rem;">s/d {{ $eq->expires_at->format('d/m/Y') }}</div>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    @can('equipment.manage')
                                        <a href="{{ route('equipment.edit', $emp) }}" class="btn btn-outline-primary">Atur</a>
                                    @endcan
                                    <a href="{{ route('equipment.print', $emp) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak Tanda Terima A4">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $employees->links() }}</div>
    @endif
</div>
@endsection
