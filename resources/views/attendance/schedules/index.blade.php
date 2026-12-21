@extends('layouts.app')

@section('title', 'Jadwal Kerja')
@section('page_title', 'Jadwal Kerja Driver')
@section('page_subtitle', 'Jadwal kerja bersifat fleksibel berdasarkan penugasan masing-masing driver')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('attendance.schedules.index') }}" class="btn btn-primary">Master Jadwal</a>
        <a href="{{ route('attendance.schedule-assignments.index') }}" class="btn btn-outline-secondary">Penugasan &amp; Riwayat Jadwal</a>
    </div>
    <a href="{{ route('attendance.schedules.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Buat Jadwal Baru
    </a>
</div>

<div class="kb-card">
    @if($schedules->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-calendar-week"></i>
            <div>Belum ada master jadwal kerja.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Nama Jadwal</th>
                        <th>Tipe</th>
                        <th>Toleransi</th>
                        <th>Driver Aktif</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($schedules as $sched)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $sched->name }}</div>
                                <div class="small text-muted">{{ $sched->description ?? '—' }}</div>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $sched->type === 'flexible' ? 'Fleksibel' : 'Tetap' }}</span></td>
                            <td>{{ $sched->late_tolerance_minutes }} menit</td>
                            <td>{{ $sched->active_users_count }} driver</td>
                            <td><span class="badge {{ $sched->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $sched->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <a href="{{ route('attendance.schedules.edit', $sched) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form method="POST" action="{{ route('attendance.schedules.toggle-status', $sched) }}" class="d-inline" onsubmit="return confirm('Ubah status aktif jadwal kerja ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $sched->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                            {{ $sched->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('attendance.schedules.destroy', $sched) }}" class="d-inline" onsubmit="return confirm('Hapus jadwal kerja ini? Riwayat absensi &amp; penugasan sebelumnya tetap tersimpan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" @if($sched->ongoing_assignments_count > 0) title="Masih memiliki {{ $sched->ongoing_assignments_count }} penugasan driver aktif/terjadwal" @endif>
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">{{ $schedules->links() }}</div>
    @endif
</div>
@endsection
