@extends('layouts.app')

@section('title', 'Detail Pengajuan ' . $leave->request_number)
@section('page_title', 'Detail Pengajuan Izin / Cuti')
@section('page_subtitle', $leave->request_number)

@section('content')
<div class="mb-3">
    <a href="{{ route('leaves.mine') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="kb-card p-3 p-sm-4" style="max-width: 700px;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
        <div>
            <span class="font-monospace fw-bold fs-6">{{ $leave->request_number }}</span>
            <div class="small text-muted">Diajukan {{ $leave->created_at?->copy()->locale('id')->translatedFormat('d M Y, H:i') }} WIB</div>
        </div>
        <div class="d-flex gap-2">
            <span class="badge {{ $leave->typeBadgeClass() }} px-3 py-2">{{ $leave->typeLabel() }}</span>
            <span class="badge {{ $leave->statusBadgeClass() }} px-3 py-2">{{ $leave->statusLabel() }}</span>
        </div>
    </div>

    <dl class="row small mb-3">
        <dt class="col-sm-4 text-muted">Tanggal</dt>
        <dd class="col-sm-8 fw-semibold">{{ $leave->formattedDateRange() }} ({{ $leave->total_days }} hari)</dd>
        <dt class="col-sm-4 text-muted">Alasan</dt>
        <dd class="col-sm-8">{{ $leave->reason }}</dd>
        <dt class="col-sm-4 text-muted">Bukti Lampiran</dt>
        <dd class="col-sm-8">
            @if($leave->attachment_path)
                <a href="{{ route('leaves.admin.attachment', $leave) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-paperclip me-1"></i> Lihat Bukti ({{ $leave->attachment_name ?? 'Berkas' }})
                </a>
            @else
                <span class="text-muted">—</span>
            @endif
        </dd>
        @if($leave->decision_note)
            <dt class="col-sm-4 text-muted">Catatan Admin</dt>
            <dd class="col-sm-8 fw-medium">{{ $leave->decision_note }}</dd>
        @endif
        @if($leave->decider)
            <dt class="col-sm-4 text-muted">Diproses Oleh</dt>
            <dd class="col-sm-8">{{ $leave->decider->name }} · {{ $leave->decided_at?->format('d/m/Y H:i') }} WIB</dd>
        @endif
    </dl>

    @if($leave->status === 'approved')
        <div class="alert alert-success small mb-0">
            <i class="bi bi-check-circle-fill me-1"></i>
            Pengajuan telah <strong>Disetujui</strong>. Pada tanggal tersebut absensi otomatis dinonaktifkan. Bila ada perubahan (mendadak masuk kerja), silakan hubungi Admin.
        </div>
    @elseif($leave->status === 'pending')
        <form method="POST" action="{{ route('leaves.mine.cancel', $leave) }}" class="pt-3 border-top"
              onsubmit="return confirm('Batalkan pengajuan ini? Kuota bulanan Anda akan kembali tersedia.')">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-danger">
                <i class="bi bi-x-circle me-1"></i> Batalkan Pengajuan
            </button>
        </form>
    @endif
</div>
@endsection
