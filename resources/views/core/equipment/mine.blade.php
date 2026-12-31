@extends('layouts.app')

@section('title', 'Kelengkapan Kerja')
@section('page_title', 'Kelengkapan Kerja')
@section('page_subtitle', 'Daftar ID Card, Seragam Kerja, KIP & perlengkapan kerja yang diterima')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Beranda
    </a>
    <div class="d-flex align-items-center gap-2">
        <span class="badge px-3 py-2 fs-6 {{ ($totalCount > 0 && $receivedCount === $totalCount) ? 'bg-success' : ($receivedCount > 0 ? 'bg-warning text-dark' : 'bg-secondary') }}">
            {{ $receivedCount }}/{{ $totalCount }} Diterima
        </span>
        <a href="{{ route('equipment.print', $user) }}" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-printer me-1"></i> Cetak Tanda Terima
        </a>
    </div>
</div>

@if($equipmentItems->isEmpty())
    <div class="kb-card p-5 text-center text-muted" style="max-width: 720px;">
        <i class="bi bi-bag-check fs-1 d-block mb-2 opacity-50"></i>
        <div class="fw-semibold text-dark">Belum ada jenis kelengkapan kerja yang aktif.</div>
    </div>
@else
    <div class="row g-3" style="max-width: 920px;">
        @foreach($equipmentItems as $item)
            @php
                $eq = $eqMap->get($item->id);
                $st = $eq?->status ?? 'not_issued';
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="kb-card p-3 p-sm-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2" style="min-width: 0;">
                            <span class="rounded-3 {{ $st === 'issued' ? 'bg-success bg-opacity-10 text-success' : 'bg-warning bg-opacity-10 text-warning-emphasis' }} d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.2rem;">
                                <i class="bi {{ $st === 'issued' ? 'bi-bag-check-fill' : 'bi-bag' }}"></i>
                            </span>
                            <div style="min-width: 0;">
                                <div class="fw-bold text-dark">{{ $item->name }}</div>
                                @if($item->is_required)
                                    <span class="text-muted" style="font-size: 0.72rem;">Wajib</span>
                                @endif
                            </div>
                        </div>
                        <span class="badge flex-shrink-0 {{ \App\Modules\Core\Models\EmployeeEquipment::statusBadgeClass($st) }}">
                            {{ \App\Modules\Core\Models\EmployeeEquipment::statusShortLabel($st) }}
                        </span>
                    </div>

                    <dl class="row small mb-0 mt-2 pt-2 border-top flex-grow-1">
                        <dt class="col-5 text-muted">Status</dt>
                        <dd class="col-7 fw-medium">{{ \App\Modules\Core\Models\EmployeeEquipment::statusLabel($st) }}</dd>
                        @if($eq?->item_number)
                            <dt class="col-5 text-muted">Nomor</dt>
                            <dd class="col-7 font-monospace">{{ $eq->item_number }}</dd>
                        @endif
                        @if($eq?->size || ($eq && $eq->quantity > 0 && $st === 'issued'))
                            <dt class="col-5 text-muted">Ukuran / Qty</dt>
                            <dd class="col-7">{{ $eq?->size ?: '—' }} @if($eq?->quantity) ({{ $eq->quantity }} pcs) @endif</dd>
                        @endif
                        @if($eq?->issued_date)
                            <dt class="col-5 text-muted">Diterima</dt>
                            <dd class="col-7">{{ $eq->issued_date->format('d/m/Y') }}</dd>
                        @endif
                        @if($eq?->expires_at)
                            <dt class="col-5 text-muted">Berlaku s/d</dt>
                            <dd class="col-7 {{ $eq->expires_at->isPast() ? 'text-danger fw-bold' : '' }}">
                                {{ $eq->expires_at->format('d/m/Y') }}
                            </dd>
                        @endif
                        @if($eq?->notes)
                            <dt class="col-5 text-muted">Catatan</dt>
                            <dd class="col-7">{{ $eq->notes }}</dd>
                        @endif
                    </dl>

                    @if($eq?->receipt_photo_path)
                        <div class="mt-3 pt-2 border-top">
                            <a href="{{ route('equipment.photo', [$user, $eq]) }}" target="_blank" class="btn btn-sm btn-outline-secondary w-100">
                                <i class="bi bi-image me-1"></i> Lihat Foto Bukti
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="small text-muted mt-3" style="max-width: 920px;">
    <i class="bi bi-info-circle me-1"></i>
    Bila ada kelengkapan kerja yang belum diterima, rusak, atau hilang, silakan hubungi Admin kantor atau laporkan lewat <a href="{{ route('helpdesk.mine.create') }}" class="text-decoration-none fw-medium">Helpdesk Driver</a>.
</div>
@endsection
