@extends('layouts.app')

@section('title', 'Kasuistis Saya')
@section('page_title', 'Kasuistis (Kecelakaan)')
@section('page_subtitle', 'Laporkan kejadian kecelakaan & pantau status penanganan, biaya, serta cicilan talangan Anda')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-4">
        <div class="kb-card p-3 text-center h-100">
            <div class="text-muted" style="font-size: 0.72rem;">Total Kasus</div>
            <div class="h5 fw-bold mb-0">{{ $summary['total'] }}</div>
        </div>
    </div>
    <div class="col-4">
        <div class="kb-card p-3 text-center h-100">
            <div class="text-muted" style="font-size: 0.72rem;">Aktif</div>
            <div class="h5 fw-bold mb-0 {{ $summary['active'] > 0 ? 'text-warning-emphasis' : 'text-success' }}">{{ $summary['active'] }}</div>
        </div>
    </div>
    <div class="col-4">
        <div class="kb-card p-3 text-center h-100">
            <div class="text-muted" style="font-size: 0.72rem;">Sisa Talangan</div>
            <div class="fw-bold mb-0 {{ $summary['remaining_advance'] > 0 ? 'text-danger' : 'text-success' }}" style="font-size: 0.92rem;">
                {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($summary['remaining_advance']) }}
            </div>
        </div>
    </div>
</div>

<div class="kb-card p-3 p-sm-4 mb-3 bg-danger bg-opacity-10 border-danger-subtle">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <div class="fw-bold text-danger small"><i class="bi bi-exclamation-octagon-fill me-1"></i>Mengalami Kecelakaan / Insiden di Jalan?</div>
            <div class="text-muted small">Segera kirim laporan awal beserta foto TKP agar tim operasional &amp; BPJS JKK dapat segera menindaklanjuti.</div>
        </div>
        <a href="{{ route('kasuistis.mine.create') }}" class="btn btn-danger btn-sm flex-shrink-0">
            <i class="bi bi-plus-circle me-1"></i> Laporkan Kecelakaan
        </a>
    </div>
</div>

@if($cases->isEmpty())
    <div class="kb-card p-5 text-center text-muted">
        <i class="bi bi-shield-check fs-1 text-success d-block mb-2"></i>
        <div class="fw-semibold text-dark">Tidak Ada Riwayat Kecelakaan</div>
        <div class="small mt-1">Utamakan keselamatan berkendara. Jika sewaktu-waktu terjadi insiden, gunakan tombol <strong>Laporkan Kecelakaan</strong> di atas.</div>
    </div>
@else
    <div class="d-flex flex-column gap-3">
        @foreach($cases as $c)
            @php $rem = $c->remainingAdvance(); @endphp
            <div class="kb-card p-3 p-sm-4">
                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-2">
                    <div>
                        <span class="font-monospace small fw-bold text-primary">{{ $c->case_number }}</span>
                        <div class="fw-semibold text-dark">{{ $c->summary }}</div>
                        <div class="text-muted small">
                            <i class="bi bi-clock me-1"></i>{{ $c->incident_at?->translatedFormat('d M Y, H:i') }} WIB
                            · <i class="bi bi-geo-alt me-1"></i>{{ $c->location }}
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <span class="badge {{ $c->severityBadgeClass() }}">{{ $c->severityLabel() }}</span>
                        <span class="badge {{ $c->statusBadgeClass() }}">{{ $c->statusLabel() }}</span>
                    </div>
                </div>

                <div class="row g-2 small border-top pt-2 mt-2">
                    <div class="col-6 col-sm-4">
                        <div class="text-muted" style="font-size: 0.72rem;">Total Biaya Kerusakan</div>
                        <div class="fw-semibold">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($c->total_cost) }}</div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="text-muted" style="font-size: 0.72rem;">Skema Pembiayaan</div>
                        <div class="fw-medium">{{ $c->financingLabel() }}</div>
                    </div>
                    <div class="col-12 col-sm-4">
                        <div class="text-muted" style="font-size: 0.72rem;">Status Talangan</div>
                        <span class="badge {{ $c->advanceBadgeClass() }}">{{ $c->advanceStatusLabel() }}</span>
                        @if($rem > 0)
                            <span class="text-danger fw-semibold ms-1">Sisa {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($rem) }}</span>
                        @endif
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3 pt-2 border-top">
                    <a href="{{ route('kasuistis.print', $c) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-printer me-1"></i> Berita Acara
                    </a>
                    <a href="{{ route('kasuistis.mine.show', $c) }}" class="btn btn-sm btn-primary">
                        Lihat Detail &amp; Cicilan <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
