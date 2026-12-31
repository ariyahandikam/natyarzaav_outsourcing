@extends('layouts.app')

@section('title', 'Izin & Cuti')
@section('page_title', 'Izin & Cuti')
@section('page_subtitle', 'Pengajuan izin, sakit, dan cuti serta sisa kuota bulanan Anda')

@section('content')
<div class="kb-card p-3 p-sm-4 mb-3" style="background: linear-gradient(135deg, #f0fdfa 0%, #ffffff 100%); border-color: #99f6e4;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="small text-muted fw-semibold mb-1">
                Kuota Bulan {{ now()->copy()->locale('id')->translatedFormat('F Y') }}
            </div>
            <div class="d-flex align-items-baseline gap-2">
                <span class="h3 fw-bold text-primary mb-0">{{ $remaining }}</span>
                <span class="small text-muted">sisa dari <strong>{{ $quota }} kali</strong> pengajuan/bulan (terpakai {{ $usedThisMonth }})</span>
            </div>
            @if(($usedNextMonth ?? 0) > 0)
                <div class="mt-2">
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium px-2 py-1">
                        <i class="bi bi-calendar-event me-1"></i>
                        Bulan {{ $nextMonth->copy()->locale('id')->translatedFormat('F Y') }}:
                        sisa <strong>{{ $remainingNextMonth }} / {{ $quota }}</strong> kali (terpakai {{ $usedNextMonth }})
                    </span>
                </div>
            @endif
            <div class="text-muted mt-1" style="font-size: 0.76rem;">
                Kuota dihitung sesuai <strong>bulan tanggal izin</strong>. Pengajuan yang ditolak atau dibatalkan otomatis mengembalikan kuota.
            </div>
        </div>
        <div>
            <a href="{{ route('leaves.mine.create') }}" class="btn btn-primary fw-semibold px-4">
                <i class="bi bi-plus-circle me-1"></i> Ajukan Izin / Cuti
            </a>
        </div>
    </div>
</div>

<div class="kb-card">
    <div class="p-3 border-bottom fw-semibold small">Riwayat Pengajuan</div>
    @if($leaves->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-calendar2-minus"></i>
            <div class="fw-medium text-dark mb-1">Belum ada pengajuan izin atau cuti</div>
            <div class="small">Tekan tombol <strong>Ajukan Izin / Cuti</strong> bila Anda berhalangan hadir.</div>
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach($leaves as $lv)
                <a href="{{ route('leaves.mine.show', $lv) }}" class="list-group-item list-group-item-action p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge {{ $lv->typeBadgeClass() }}">{{ $lv->typeLabel() }}</span>
                            <span class="font-monospace small text-muted">{{ $lv->request_number }}</span>
                            <span class="badge {{ $lv->statusBadgeClass() }}">{{ $lv->statusLabel() }}</span>
                        </div>
                        <div class="fw-semibold text-dark small">
                            <i class="bi bi-calendar-event me-1 text-primary"></i>{{ $lv->formattedDateRange() }}
                            <span class="text-muted fw-normal">({{ $lv->total_days }} hari)</span>
                        </div>
                        <div class="text-muted small text-truncate" style="max-width: 480px;">{{ $lv->reason }}</div>
                    </div>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
            @endforeach
        </div>
        @if($leaves->hasPages())
            <div class="p-3">{{ $leaves->links() }}</div>
        @endif
    @endif
</div>
@endsection
