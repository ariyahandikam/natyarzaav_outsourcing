@extends('layouts.app')

@section('title', 'Helpdesk Driver')
@section('page_title', 'Helpdesk Driver')
@section('page_subtitle', 'Laporkan kendala armada, lapangan, administrasi, atau aplikasi & pantau respons kantor')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-4">
        <div class="kb-card p-3 text-center h-100">
            <div class="text-muted" style="font-size: 0.72rem;">Total Laporan</div>
            <div class="h5 fw-bold mb-0">{{ $summary['total'] }}</div>
        </div>
    </div>
    <div class="col-4">
        <div class="kb-card p-3 text-center h-100">
            <div class="text-muted" style="font-size: 0.72rem;">Aktif / Diproses</div>
            <div class="h5 fw-bold mb-0 {{ $summary['active'] > 0 ? 'text-primary' : 'text-muted' }}">{{ $summary['active'] }}</div>
        </div>
    </div>
    <div class="col-4">
        <div class="kb-card p-3 text-center h-100">
            <div class="text-muted" style="font-size: 0.72rem;">Selesai</div>
            <div class="h5 fw-bold mb-0 text-success">{{ $summary['resolved'] }}</div>
        </div>
    </div>
</div>

<div class="kb-card p-3 p-sm-4 mb-3 bg-primary bg-opacity-10 border-primary-subtle">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <div class="fw-bold text-primary small"><i class="bi bi-headset me-1"></i>Ada Kendala di Lapangan atau Armada?</div>
            <div class="text-muted small">Laporkan langsung dari HP agar tim operasional kantor dapat segera membantu menangani.</div>
        </div>
        <a href="{{ route('helpdesk.mine.create') }}" class="btn btn-primary btn-sm flex-shrink-0">
            <i class="bi bi-plus-circle me-1"></i> Buat Laporan Kendala
        </a>
    </div>
</div>

@if($tickets->isEmpty())
    <div class="kb-card p-5 text-center text-muted">
        <i class="bi bi-chat-square-heart fs-1 text-primary opacity-75 d-block mb-2"></i>
        <div class="fw-semibold text-dark">Belum Ada Laporan Kendala</div>
        <div class="small mt-1">Gunakan tombol <strong>Buat Laporan Kendala</strong> di atas jika Anda mengalami masalah armada, penumpang, absensi, atau administrasi.</div>
    </div>
@else
    <div class="d-flex flex-column gap-3">
        @foreach($tickets as $t)
            <a href="{{ route('helpdesk.mine.show', $t) }}" class="kb-card p-3 p-sm-4 text-decoration-none text-dark d-block">
                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-2">
                    <div style="min-width: 0; flex: 1;">
                        <span class="font-monospace small fw-bold text-primary">{{ $t->ticket_number }}</span>
                        <div class="fw-semibold text-dark">{{ $t->subject }}</div>
                        <div class="text-muted small mt-1">
                            <span class="badge bg-light text-dark border me-1">{{ $t->categoryLabel() }}</span>
                            <span>{{ $t->created_at?->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1 flex-shrink-0">
                        <span class="badge {{ $t->priorityBadgeClass() }}">{{ $t->priorityLabel() }}</span>
                        <span class="badge {{ $t->statusBadgeClass() }}">{{ $t->statusLabel() }}</span>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center small text-muted border-top pt-2 mt-2">
                    <span>
                        <i class="bi bi-chat-left-text me-1"></i>{{ $t->replies_count }} tanggapan
                    </span>
                    <span class="text-primary fw-semibold">Lihat Detail &rarr;</span>
                </div>
            </a>
        @endforeach
    </div>
@endif
@endsection
