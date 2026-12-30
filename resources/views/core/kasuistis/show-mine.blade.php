@extends('layouts.app')

@section('title', 'Detail Kasuistis — ' . $accident->case_number)
@section('page_title', 'Detail Kasuistis')
@section('page_subtitle', $accident->case_number)

@section('content')
@php
    $remaining = $accident->remainingAdvance();
    $progressPct = $accident->advance_amount > 0
        ? min(100, (int) round(($accident->repaid_amount / $accident->advance_amount) * 100))
        : 0;
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="{{ route('kasuistis.mine') }}" class="btn btn-sm btn-outline-secondary">
        &larr; Kembali ke Kasuistis Saya
    </a>
    <a href="{{ route('kasuistis.print', $accident) }}" target="_blank" class="btn btn-sm btn-primary">
        <i class="bi bi-printer me-1"></i> Cetak Berita Acara (A4)
    </a>
</div>

{{-- Header & Status --}}
<div class="kb-card p-3 p-sm-4 mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
        <div>
            <div class="font-monospace small text-primary fw-semibold">{{ $accident->case_number }}</div>
            <h2 class="h6 fw-bold mb-1">{{ $accident->summary }}</h2>
        </div>
        <div class="d-flex flex-wrap gap-1">
            <span class="badge {{ $accident->severityBadgeClass() }}">{{ $accident->severityLabel() }}</span>
            <span class="badge {{ $accident->statusBadgeClass() }}">{{ $accident->statusLabel() }}</span>
        </div>
    </div>

    <dl class="row small mb-0 mt-2">
        <dt class="col-sm-4 text-muted">Waktu Kejadian</dt>
        <dd class="col-sm-8">{{ $accident->incident_at?->translatedFormat('l, d F Y — H:i') }} WIB</dd>
        <dt class="col-sm-4 text-muted">Lokasi (TKP)</dt>
        <dd class="col-sm-8">{{ $accident->location }}</dd>
        <dt class="col-sm-4 text-muted">Armada / Nopol</dt>
        <dd class="col-sm-8 font-monospace">{{ $accident->vehicle_plate ?? '—' }}</dd>
        <dt class="col-sm-4 text-muted">Pihak Bertanggung Jawab</dt>
        <dd class="col-sm-8">{{ $accident->faultLabel() }}</dd>
        <dt class="col-sm-4 text-muted">Kronologi</dt>
        <dd class="col-sm-8" style="white-space: pre-line;">{{ $accident->chronology }}</dd>
        @if($accident->damage_description)
            <dt class="col-sm-4 text-muted">Kerusakan</dt>
            <dd class="col-sm-8">{{ $accident->damage_description }}</dd>
        @endif
        @if($accident->bpjs_jkk_claimed)
            <dt class="col-sm-4 text-muted">Klaim BPJS JKK</dt>
            <dd class="col-sm-8"><span class="badge bg-success-subtle text-success">Diajukan</span> {{ $accident->bpjs_jkk_note }}</dd>
        @endif
        @if($accident->resolution_notes)
            <dt class="col-sm-4 text-muted">Catatan Penanganan Kantor</dt>
            <dd class="col-sm-8">{{ $accident->resolution_notes }}</dd>
        @endif
    </dl>

    @if($accident->evidence_photo_path)
        <div class="mt-3 pt-3 border-top">
            <a href="{{ route('kasuistis.attachment', [$accident, 'evidence']) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-image me-1"></i> Lihat Foto Bukti TKP
            </a>
        </div>
    @endif
</div>

{{-- Biaya Kerusakan --}}
<div class="kb-card p-3 p-sm-4 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h3 class="h6 fw-semibold mb-0">Rincian Biaya Kerusakan</h3>
        <span class="badge bg-dark">Total: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->total_cost) }}</span>
    </div>

    @if($accident->costItems->isEmpty())
        <p class="small text-muted mb-0">Belum ada rincian biaya yang diinput oleh Admin.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Kategori &amp; Uraian</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($accident->costItems as $item)
                        <tr>
                            <td class="text-nowrap">{{ $item->cost_date?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $item->categoryLabel() }}</span>
                                <div class="fw-medium">{{ $item->description }}</div>
                                @if($item->vendor_name)
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $item->vendor_name }}</div>
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-nowrap">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($item->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Pembiayaan & Status Talangan --}}
<div class="kb-card p-3 p-sm-4 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h3 class="h6 fw-semibold mb-0">Pembiayaan &amp; Status Talangan</h3>
        <span class="badge {{ $accident->advanceBadgeClass() }}">{{ $accident->advanceStatusLabel() }}</span>
    </div>

    <dl class="row small mb-3">
        <dt class="col-sm-4 text-muted">Skema Pembiayaan</dt>
        <dd class="col-sm-8 fw-semibold">{{ $accident->financingLabel() }}</dd>
        <dt class="col-sm-4 text-muted">Porsi Perusahaan</dt>
        <dd class="col-sm-8">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->company_share) }}</dd>
        @if($accident->insurance_share > 0)
            <dt class="col-sm-4 text-muted">Porsi Asuransi / JKK</dt>
            <dd class="col-sm-8">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->insurance_share) }}</dd>
        @endif
        @if($accident->third_party_share > 0)
            <dt class="col-sm-4 text-muted">Porsi Pihak Ketiga</dt>
            <dd class="col-sm-8">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->third_party_share) }}</dd>
        @endif
        <dt class="col-sm-4 text-muted">Porsi Driver</dt>
        <dd class="col-sm-8 fw-semibold">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->driver_share) }}</dd>
        @if($accident->installment_plan_note)
            <dt class="col-sm-4 text-muted">Rencana Cicilan</dt>
            <dd class="col-sm-8">{{ $accident->installment_plan_note }}</dd>
        @endif
    </dl>

    @if($accident->advance_amount > 0)
        <div class="border rounded p-3 bg-light">
            <div class="d-flex justify-content-between small mb-1">
                <span class="fw-semibold">Progres Pelunasan Talangan</span>
                <span class="fw-bold {{ $remaining === 0 ? 'text-success' : 'text-danger' }}">{{ $progressPct }}%</span>
            </div>
            <div class="progress mb-2" style="height: 10px;">
                <div class="progress-bar {{ $remaining === 0 ? 'bg-success' : 'bg-primary' }}" style="width: {{ $progressPct }}%;"></div>
            </div>
            <div class="row g-2 small text-center">
                <div class="col-4">
                    <div class="text-muted" style="font-size: 0.72rem;">Talangan</div>
                    <div class="fw-bold">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->advance_amount) }}</div>
                </div>
                <div class="col-4">
                    <div class="text-muted" style="font-size: 0.72rem;">Terbayar</div>
                    <div class="fw-bold text-success">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->repaid_amount) }}</div>
                </div>
                <div class="col-4">
                    <div class="text-muted" style="font-size: 0.72rem;">Sisa</div>
                    <div class="fw-bold {{ $remaining > 0 ? 'text-danger' : 'text-success' }}">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($remaining) }}</div>
                </div>
            </div>
        </div>
    @endif

    @if($accident->repayments->isNotEmpty())
        <h4 class="small fw-semibold mt-3 mb-2">Riwayat Cicilan / Potong Gaji</h4>
        <div class="table-responsive">
            <table class="table table-sm align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Metode &amp; Keterangan</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($accident->repayments as $rep)
                        <tr>
                            <td class="text-nowrap">{{ $rep->paid_date->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $rep->methodLabel() }}</span>
                                @if($rep->reference_note)
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $rep->reference_note }}</div>
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-success text-nowrap">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($rep->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
