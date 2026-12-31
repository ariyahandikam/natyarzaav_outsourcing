@extends('layouts.app')

@section('title', 'Detail Pengajuan ' . $leave->request_number)
@section('page_title', 'Detail Izin / Cuti: ' . ($leave->user?->name ?? '-'))
@section('page_subtitle', $leave->request_number)

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="{{ route('leaves.admin.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
    <span class="badge {{ $leave->statusBadgeClass() }} fs-6">{{ $leave->statusLabel() }}</span>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="kb-card p-4">
            <h2 class="h6 fw-bold mb-3">Informasi Pengajuan</h2>
            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">No. Pengajuan</dt>
                <dd class="col-sm-8 font-monospace">{{ $leave->request_number }}</dd>
                <dt class="col-sm-4 text-muted">Tgl Pengajuan Dibuat</dt>
                <dd class="col-sm-8 fw-medium">{{ $leave->created_at?->copy()->locale('id')->translatedFormat('d F Y, H:i') ?? '—' }} WIB</dd>
                <dt class="col-sm-4 text-muted">Nama Driver</dt>
                <dd class="col-sm-8 fw-semibold">{{ $leave->user?->name ?? '-' }} <span class="text-muted fw-normal">({{ $leave->user?->phone ?? '-' }})</span></dd>
                <dt class="col-sm-4 text-muted">Jenis</dt>
                <dd class="col-sm-8"><span class="badge {{ $leave->typeBadgeClass() }}">{{ $leave->typeLabel() }}</span></dd>
                <dt class="col-sm-4 text-muted">Tanggal Izin / Cuti</dt>
                <dd class="col-sm-8 fw-semibold">{{ $leave->formattedDateRange() }} ({{ $leave->total_days }} hari)</dd>
                <dt class="col-sm-4 text-muted">Pemakaian Kuota Bulan Itu</dt>
                <dd class="col-sm-8">
                    <span class="badge {{ $usedMonth > $quota ? 'bg-danger' : 'bg-info-subtle text-info-emphasis border' }}">
                        {{ $usedMonth }} / {{ $quota }} kali
                    </span>
                </dd>
                <dt class="col-sm-4 text-muted">Alasan</dt>
                <dd class="col-sm-8">{{ $leave->reason }}</dd>
                <dt class="col-sm-4 text-muted">Sumber Input</dt>
                <dd class="col-sm-8">{{ $leave->submitted_via === 'admin' ? 'Input Admin di Kantor' : 'Mandiri oleh Driver' }}</dd>
                <dt class="col-sm-4 text-muted">Bukti Lampiran</dt>
                <dd class="col-sm-8">
                    @if($leave->attachment_path)
                        <a href="{{ route('leaves.admin.attachment', $leave) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-paperclip me-1"></i> Lihat / Unduh Bukti ({{ $leave->attachment_name ?? 'Berkas' }})
                        </a>
                    @else
                        <span class="text-muted">Tidak ada lampiran</span>
                    @endif
                </dd>
                @if($leave->decision_note)
                    <dt class="col-sm-4 text-muted">Catatan Keputusan</dt>
                    <dd class="col-sm-8 fw-medium">{{ $leave->decision_note }}</dd>
                @endif
                @if($leave->decider)
                    <dt class="col-sm-4 text-muted">Diproses Oleh</dt>
                    <dd class="col-sm-8">{{ $leave->decider->name }} · {{ $leave->decided_at?->format('d/m/Y H:i') }} WIB</dd>
                @endif
                @if($leave->canceller)
                    <dt class="col-sm-4 text-muted">Dibatalkan Oleh</dt>
                    <dd class="col-sm-8">{{ $leave->canceller->name }} · {{ $leave->cancelled_at?->format('d/m/Y H:i') }} WIB</dd>
                @endif
            </dl>
        </div>
    </div>

    <div class="col-lg-5">
        @can('leaves.manage')
            @if($leave->status === 'pending')
                <div class="kb-card p-4 border-warning mb-3">
                    <h2 class="h6 fw-bold mb-2">Tindakan Persetujuan</h2>
                    <p class="small text-muted mb-3">
                        Jika <strong>Disetujui</strong>, tombol absensi driver otomatis dikunci pada tanggal izin dan driver tidak masuk daftar Alfa di Monitoring Absensi.
                    </p>
                    <form method="POST" action="{{ route('leaves.admin.approve', $leave) }}" class="mb-3">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-medium">Catatan Persetujuan (opsional)</label>
                            <textarea name="decision_note" rows="2" class="form-control form-control-sm" placeholder="Contoh: Disetujui, jaga kesehatan."></textarea>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Setujui Pengajuan
                        </button>
                    </form>
                    <hr>
                    <form method="POST" action="{{ route('leaves.admin.reject', $leave) }}" onsubmit="return confirm('Tolak pengajuan ini? Kuota driver akan kembali.')">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-medium">Alasan Penolakan <span class="text-danger">*</span></label>
                            <textarea name="decision_note" rows="2" class="form-control form-control-sm" required placeholder="Contoh: Bukti kurang jelas, mohon ajukan ulang."></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-semibold">
                            <i class="bi bi-x-circle me-1"></i> Tolak Pengajuan
                        </button>
                    </form>
                </div>
            @elseif($leave->status === 'approved')
                <div class="kb-card p-4 border-danger">
                    <h2 class="h6 fw-bold text-danger mb-2">Batalkan / Cabut Izin</h2>
                    <p class="small text-muted mb-3">
                        Gunakan jika driver ternyata <strong>jadi masuk kerja</strong> atau terjadi perubahan jadwal. Tombol absensi driver langsung aktif kembali dan kuota bulanannya dipulihkan.
                    </p>
                    <form method="POST" action="{{ route('leaves.admin.revoke', $leave) }}" onsubmit="return confirm('Batalkan izin/cuti yang sudah disetujui ini?')">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-medium">Alasan Pembatalan <span class="text-danger">*</span></label>
                            <textarea name="decision_note" rows="2" class="form-control form-control-sm" required placeholder="Contoh: Driver mengkonfirmasi masuk kerja normal."></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger btn-sm w-100 fw-semibold">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Batalkan Izin &amp; Pulihkan Kuota
                        </button>
                    </form>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection
