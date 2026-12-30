@extends('layouts.app')

@section('title', 'BPJS Kesehatan & Ketenagakerjaan')
@section('page_title', 'BPJS Kesehatan & Ketenagakerjaan (JKK)')
@section('page_subtitle', 'Pantau pegawai dan mitra driver yang sudah terdaftar maupun belum terdaftar BPJS')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <a href="{{ route('bpjs.index') }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Pegawai Aktif</div>
                        <div class="h4 fw-bold mb-0">{{ $summary['total_active'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-people"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('bpjs.index', ['bpjs_filter' => 'complete']) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Lengkap (Kes &amp; TK)</div>
                        <div class="h4 fw-bold mb-0 text-success">{{ $summary['complete'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-shield-check"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('bpjs.index', ['bpjs_filter' => 'health_unregistered']) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Belum BPJS Kesehatan</div>
                        <div class="h4 fw-bold mb-0 text-danger">{{ $summary['health_unregistered'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-heart-pulse"></i></span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('bpjs.index', ['bpjs_filter' => 'employment_unregistered']) }}" class="text-decoration-none text-dark d-block h-100">
            <div class="kb-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Belum BPJS TK / JKK</div>
                        <div class="h4 fw-bold mb-0 text-warning-emphasis">{{ $summary['employment_unregistered'] }}</div>
                    </div>
                    <span class="kb-stat-icon bg-warning bg-opacity-25 text-warning-emphasis"><i class="bi bi-bandaid"></i></span>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="kb-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Pencarian</label>
            <input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Nama, no. identitas, HP, no. kartu...">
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
            <label class="form-label small mb-1">Status BPJS</label>
            <select name="bpjs_filter" class="form-select form-select-sm">
                <option value="">Semua Status BPJS</option>
                <option value="complete" @selected(request('bpjs_filter') === 'complete')>Lengkap (Keduanya Terdaftar Aktif)</option>
                <option value="incomplete" @selected(request('bpjs_filter') === 'incomplete')>Belum Lengkap (Salah Satu / Keduanya)</option>
                <option value="health_unregistered" @selected(request('bpjs_filter') === 'health_unregistered')>Belum BPJS Kesehatan</option>
                <option value="employment_unregistered" @selected(request('bpjs_filter') === 'employment_unregistered')>Belum BPJS Ketenagakerjaan (JKK)</option>
                <option value="in_progress" @selected(request('bpjs_filter') === 'in_progress')>Sedang Dalam Proses Pendaftaran</option>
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
        <div class="col-md-2 d-flex gap-1 flex-wrap">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
            <a href="{{ route('bpjs.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top flex-wrap gap-2">
        <div class="small text-muted">
            Menampilkan <strong>{{ $employees->total() }}</strong> pegawai sesuai filter.
        </div>
        <a href="{{ route('bpjs.export', request()->query()) }}" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV (Excel)
        </a>
    </div>
</div>

<div class="kb-card">
    @if($employees->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-heart-pulse"></i>
            <div class="fw-medium text-dark mb-1">Tidak ada pegawai yang sesuai filter</div>
            <div class="small">Ubah kata kunci pencarian atau filter status BPJS di atas.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Pegawai / Driver</th>
                        <th>Kategori</th>
                        <th>BPJS Kesehatan</th>
                        <th>BPJS Ketenagakerjaan (JKK)</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($employees as $emp)
                        @php
                            $b = $emp->bpjs;
                            $hStatus = $emp->bpjsHealthStatus();
                            $eStatus = $emp->bpjsEmploymentStatus();
                            $progs = is_array($b?->employment_programs) ? $b->employment_programs : [];
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $emp->name }}</div>
                                <div class="small text-muted">
                                    <span class="font-monospace">{{ $emp->identity_number ?? $emp->username }}</span>
                                    @if($emp->phone) · {{ $emp->phone }} @endif
                                </div>
                            </td>
                            <td class="small">
                                <span class="badge bg-light text-dark border">{{ $emp->category?->name ?? '-' }}</span>
                                @if(! $emp->isActive())
                                    <span class="badge bg-secondary ms-1">Nonaktif</span>
                                @endif
                            </td>
                            <td class="small">
                                <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($hStatus) }}">
                                    {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($hStatus) }}
                                </span>
                                @if($b?->health_number)
                                    <div class="font-monospace text-dark mt-1" style="font-size: 0.76rem;">
                                        {{ $b->health_number }}
                                        @if($b->health_class) <span class="text-muted">({{ $b->health_class }})</span> @endif
                                    </div>
                                @endif
                                @if($b?->health_card_path)
                                    <div>
                                        <a href="{{ route('bpjs.card', [$emp, 'health']) }}" target="_blank" class="text-decoration-none" style="font-size: 0.75rem;">
                                            <i class="bi bi-card-image me-1"></i>Lihat Kartu
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="small">
                                <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($eStatus) }}">
                                    {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($eStatus) }}
                                </span>
                                @if($b?->employment_number)
                                    <div class="font-monospace text-dark mt-1" style="font-size: 0.76rem;">{{ $b->employment_number }}</div>
                                @endif
                                @if(! empty($progs))
                                    <div class="mt-1 d-flex flex-wrap gap-1">
                                        @foreach($progs as $p)
                                            <span class="badge bg-primary-subtle text-primary" style="font-size: 0.68rem;">{{ $p }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                @if($b?->employment_card_path)
                                    <div>
                                        <a href="{{ route('bpjs.card', [$emp, 'employment']) }}" target="_blank" class="text-decoration-none" style="font-size: 0.75rem;">
                                            <i class="bi bi-card-image me-1"></i>Lihat Kartu
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="text-end">
                                @can('bpjs.manage')
                                    <a href="{{ route('bpjs.edit', $emp) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square me-1"></i> Atur BPJS
                                    </a>
                                @else
                                    <span class="text-muted small">Lihat Saja</span>
                                @endcan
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
