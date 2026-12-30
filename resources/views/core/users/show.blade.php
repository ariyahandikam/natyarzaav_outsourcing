@extends('layouts.app')

@section('title', 'Detail Pengguna')
@section('page_title', 'Detail Pengguna')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="kb-card p-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">{{ $user->name }}</h2>
                    <div class="text-muted small">{{ $user->username }} · {{ $user->category?->name }}</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @if($activeUserSp = $user->highestActiveWarning())
                        <a href="{{ route('warnings.show', $activeUserSp) }}" class="badge {{ $activeUserSp->levelBadgeClass() }} text-decoration-none fs-6">
                            {{ $activeUserSp->levelLabel() }}
                        </a>
                    @endif
                    <span class="badge {{ $user->isActive() ? 'bg-success' : 'bg-secondary' }} fs-6">
                        {{ $user->isActive() ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
            </div>

            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">Nomor Identitas PT Natyarzaav</dt>
                <dd class="col-sm-8 font-monospace">{{ $user->identity_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Role Sistem</dt>
                <dd class="col-sm-8">{{ $user->getRoleNames()->implode(', ') }}</dd>
                <dt class="col-sm-4 text-muted">Nomor HP</dt>
                <dd class="col-sm-8">{{ $user->phone ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Email</dt>
                <dd class="col-sm-8">{{ $user->email ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Wajib Ganti Password</dt>
                <dd class="col-sm-8">{{ $user->must_change_password ? 'Ya (kadaluwarsa: '.($user->temp_password_expires_at?->format('d/m/Y H:i') ?? '-').')' : 'Tidak' }}</dd>
                <dt class="col-sm-4 text-muted">Login Terakhir</dt>
                <dd class="col-sm-8">{{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah login' }}</dd>
                @if($user->deactivated_at)
                    <dt class="col-sm-4 text-muted">Dinonaktifkan Pada</dt>
                    <dd class="col-sm-8">{{ $user->deactivated_at->format('d/m/Y H:i') }} oleh {{ $user->deactivatedByUser?->name ?? '-' }}</dd>
                @endif
            </dl>
        </div>

        @can('warnings.view')
        <div class="kb-card p-4 mt-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 class="h6 fw-semibold mb-0">Riwayat Surat Peringatan (SP 1–3)</h3>
                @can('warnings.manage')
                    <a href="{{ route('warnings.create', ['user_id' => $user->id]) }}" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-plus-lg me-1"></i> Terbitkan SP
                    </a>
                @endcan
            </div>

            @if($user->warnings->isEmpty())
                <p class="text-muted small mb-0">Pengguna ini belum memiliki catatan Surat Peringatan (Bersih).</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Tingkat &amp; No. Surat</th>
                                <th>Perihal</th>
                                <th>Berlaku s/d</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($user->warnings as $w)
                                <tr>
                                    <td class="small">
                                        <span class="badge {{ $w->levelBadgeClass() }} me-1">{{ $w->levelLabel() }}</span>
                                        <span class="font-monospace">{{ $w->warning_number }}</span>
                                    </td>
                                    <td class="small">{{ $w->subject }}</td>
                                    <td class="small">{{ $w->valid_until->format('d/m/Y') }}</td>
                                    <td><span class="badge {{ $w->effectiveStatusBadgeClass() }}">{{ $w->effectiveStatusLabel() }}</span></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('warnings.show', $w) }}" class="btn btn-outline-primary">Detail</a>
                                            <a href="{{ route('warnings.print', $w) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak A4"><i class="bi bi-printer"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @endcan
    </div>

    <div class="col-lg-4">
        <div class="kb-card p-3 d-grid gap-2">
            @can('users.update')
                <a href="{{ route('users.edit', $user) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Edit Data Pengguna
                </a>
            @endcan

            @can('warnings.manage')
                <a href="{{ route('warnings.create', ['user_id' => $user->id]) }}" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-exclamation-triangle me-1"></i> Beri Surat Peringatan (SP)
                </a>
            @endcan

            @if($user->isDriver() && auth()->user()->can('drivers.manage'))
                <a href="{{ route('drivers.show', $user) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-truck-front me-1"></i> Buka Profil Driver &amp; Penugasan
                </a>
            @endif

            @can('users.reset-password')
                <form method="POST" action="{{ route('users.reset-password', $user) }}" onsubmit="return confirm('Terbitkan password sementara baru untuk pengguna ini?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning btn-sm w-100">
                        <i class="bi bi-key me-1"></i> Terbitkan Password Sementara
                    </button>
                </form>
            @endcan

            @can('users.toggle-status')
                @if($user->id !== auth()->id())
                    <form method="POST" action="{{ route('users.toggle-status', $user) }}" onsubmit="return confirm('Ubah status aktif akun ini?')">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm w-100 {{ $user->isActive() ? 'btn-outline-danger' : 'btn-outline-success' }}">
                            <i class="bi {{ $user->isActive() ? 'bi-person-slash' : 'bi-person-check' }} me-1"></i>
                            {{ $user->isActive() ? 'Nonaktifkan Akun' : 'Aktifkan Kembali Akun' }}
                        </button>
                    </form>
                @endif
            @endcan

            <a href="{{ route('users.index') }}" class="btn btn-light btn-sm border">Kembali ke Daftar</a>
        </div>
    </div>
</div>
@endsection
