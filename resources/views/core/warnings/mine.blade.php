@extends('layouts.app')

@section('title', 'Surat Peringatan Saya')
@section('page_title', 'Surat Peringatan Saya')
@section('page_subtitle', 'Daftar riwayat Surat Peringatan (SP 1, SP 2, SP 3) yang tercatat pada akun Anda')

@section('content')
<div class="kb-card">
    @if($warnings->isEmpty())
        <div class="kb-empty-state">
            <i class="bi bi-check-circle text-success"></i>
            <div class="fw-medium text-dark mb-1">Tidak Ada Surat Peringatan</div>
            <div class="small">Catatan disiplin Anda bersih. Pertahankan kinerja dan kedisiplinan kerja Anda!</div>
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach($warnings as $w)
                <div class="list-group-item p-3">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                        <div>
                            <span class="badge {{ $w->levelBadgeClass() }} me-1">{{ $w->levelLabel() }}</span>
                            <span class="badge {{ $w->effectiveStatusBadgeClass() }}">{{ $w->effectiveStatusLabel() }}</span>
                            <span class="font-monospace small text-muted ms-1">{{ $w->warning_number }}</span>
                        </div>
                        <a href="{{ route('warnings.print', $w) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-printer me-1"></i> Lihat / Cetak Surat
                        </a>
                    </div>

                    <div class="fw-semibold mb-1">{{ $w->subject }}</div>
                    <div class="small text-muted mb-2">
                        Kategori: {{ $w->categoryLabel() }} · Terbit: {{ $w->issued_date->format('d/m/Y') }} · Berlaku s/d <strong>{{ $w->valid_until->format('d/m/Y') }}</strong>
                    </div>
                    <div class="small bg-light border rounded p-2 mb-2" style="white-space: pre-line;">{{ $w->description }}</div>

                    @if($w->isRevoked())
                        <div class="small text-muted">
                            <i class="bi bi-info-circle me-1"></i>Dicabut pada {{ $w->revoked_at?->format('d/m/Y') }} — {{ $w->revoke_reason }}
                        </div>
                    @elseif($w->isCurrentlyActive())
                        <div class="small text-danger">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $w->consequenceText() }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
