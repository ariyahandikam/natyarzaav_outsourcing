@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')
@section('page_subtitle', 'Kelola seluruh akun, kategori pengguna, dan pendaftaran mandiri')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('users.index') }}" class="btn btn-primary">Daftar Pengguna</a>
        @can('categories.manage')
            <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Kategori Pengguna</a>
        @endcan
        @can('registrations.view')
            <a href="{{ route('registrations.index') }}" class="btn btn-outline-secondary">
                Antrean Pendaftaran
                @if($pendingRegCount > 0)
                    <span class="badge bg-danger ms-1">{{ $pendingRegCount }}</span>
                @endif
            </a>
        @endcan
    </div>
    @can('users.create')
        <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Pengguna
        </a>
    @endcan
</div>

<div class="kb-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Pencarian</label>
            <input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Nama, username, no. identitas, HP">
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
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">BPJS</label>
            <select name="bpjs_filter" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="complete" @selected(request('bpjs_filter') === 'complete')>Lengkap</option>
                <option value="incomplete" @selected(request('bpjs_filter') === 'incomplete')>Belum Lengkap</option>
                <option value="health_unregistered" @selected(request('bpjs_filter') === 'health_unregistered')>Belum Kesehatan</option>
                <option value="employment_unregistered" @selected(request('bpjs_filter') === 'employment_unregistered')>Belum TK / JKK</option>
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label small mb-1">SP</label>
            <select name="warning_level" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="none" @selected(request('warning_level') === 'none')>Bersih</option>
                <option value="1" @selected(request('warning_level') === '1')>SP 1</option>
                <option value="2" @selected(request('warning_level') === '2')>SP 2</option>
                <option value="3" @selected(request('warning_level') === '3')>SP 3</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
            <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="kb-card">
    @if($users->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-people"></i>
            <div>Tidak ada pengguna yang sesuai dengan filter.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Nama &amp; Username</th>
                        <th>No. Identitas</th>
                        <th>Kategori</th>
                        <th>Role</th>
                        <th>BPJS (Kes &amp; TK)</th>
                        <th>Peringatan (SP)</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        @php
                            $activeUserSp = $u->highestActiveWarning();
                            $isMgmt = $u->isManagementAccount();
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('users.show', $u) }}" class="fw-semibold text-decoration-none">{{ $u->name }}</a>
                                <div class="small text-muted">{{ $u->username }} · {{ $u->phone ?? '-' }}</div>
                            </td>
                            <td class="font-monospace small">{{ $u->identity_number ?? '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $u->category?->name }}</span></td>
                            <td><span class="badge bg-primary-subtle text-primary">{{ $u->getRoleNames()->implode(', ') }}</span></td>
                            <td class="small">
                                @if($isMgmt)
                                    <span class="text-muted">—</span>
                                @else
                                    @php
                                        $uHStat = $u->bpjsHealthStatus();
                                        $uEStat = $u->bpjsEmploymentStatus();
                                    @endphp
                                    <div class="mb-1">
                                        <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($uHStat) }}" title="BPJS Kesehatan: {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($uHStat) }}">
                                            Kes: {{ \App\Modules\Core\Models\EmployeeBpjs::statusShortLabel($uHStat) }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($uEStat) }}" title="BPJS Ketenagakerjaan (JKK): {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($uEStat) }}">
                                            TK/JKK: {{ \App\Modules\Core\Models\EmployeeBpjs::statusShortLabel($uEStat) }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="small">
                                @if($isMgmt)
                                    <span class="text-muted">—</span>
                                @elseif($activeUserSp)
                                    <a href="{{ route('warnings.show', $activeUserSp) }}" class="badge {{ $activeUserSp->levelBadgeClass() }} text-decoration-none" title="{{ $activeUserSp->subject }}">
                                        {{ $activeUserSp->levelLabel() }}
                                    </a>
                                    <div class="text-muted" style="font-size: 0.72rem;">s/d {{ $activeUserSp->valid_until->format('d/m/Y') }}</div>
                                @else
                                    <span class="badge bg-light text-muted border fw-normal">Bersih</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $u->isActive() ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $u->isActive() ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                @if($u->must_change_password)
                                    <span class="badge bg-warning text-dark">Wajib Ganti PW</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('users.show', $u) }}" class="btn btn-outline-secondary">Detail</a>
                                    @can('users.update')
                                        <a href="{{ route('users.edit', $u) }}" class="btn btn-outline-primary">Edit</a>
                                    @endcan
                                    @if(! $isMgmt)
                                        @can('bpjs.manage')
                                            <a href="{{ route('bpjs.edit', $u) }}" class="btn btn-outline-success" title="Atur BPJS Kesehatan &amp; Ketenagakerjaan">BPJS</a>
                                        @endcan
                                        @can('warnings.manage')
                                            <a href="{{ route('warnings.create', ['user_id' => $u->id]) }}" class="btn btn-outline-danger" title="Terbitkan Surat Peringatan (SP 1–3)">SP</a>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $users->links() }}</div>
    @endif
</div>
@endsection
