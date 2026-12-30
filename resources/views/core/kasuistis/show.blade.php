@extends('layouts.app')

@section('title', 'Detail Kasuistis — ' . $accident->case_number)
@section('page_title', 'Kasuistis: ' . $accident->case_number)
@section('page_subtitle', $accident->summary)

@section('content')
@php
    $canManage = auth()->user()->can('kasuistis.manage');
    $remaining = $accident->remainingAdvance();
    $progressPct = $accident->advance_amount > 0
        ? min(100, (int) round(($accident->repaid_amount / $accident->advance_amount) * 100))
        : 0;
    $jkkStatus = $accident->user?->bpjsEmploymentStatus() ?? 'not_registered';
@endphp

{{-- Strip Ringkasan Atas --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="kb-stat-card">
            <div class="text-muted small mb-1">Status &amp; Keparahan</div>
            <div class="d-flex flex-wrap gap-1">
                <span class="badge {{ $accident->statusBadgeClass() }}">{{ $accident->statusLabel() }}</span>
                <span class="badge {{ $accident->severityBadgeClass() }}">{{ $accident->severityLabel() }}</span>
            </div>
            <div class="text-muted mt-1" style="font-size: 0.74rem;">{{ $accident->faultLabel() }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-stat-card">
            <div class="text-muted small mb-1">Total Biaya Kerusakan</div>
            <div class="h5 fw-bold text-dark mb-0">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->total_cost) }}</div>
            <div class="text-muted" style="font-size: 0.74rem;">{{ $accident->costItems->count() }} item rincian biaya</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-stat-card">
            <div class="text-muted small mb-1">Mekanisme Pembiayaan</div>
            <div class="fw-semibold text-dark small">{{ $accident->financingLabel() }}</div>
            <div class="mt-1"><span class="badge {{ $accident->advanceBadgeClass() }}">{{ $accident->advanceStatusLabel() }}</span></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kb-stat-card">
            <div class="text-muted small mb-1">Sisa Talangan Driver</div>
            <div class="h5 fw-bold mb-0 {{ $remaining > 0 ? 'text-danger' : 'text-success' }}">
                {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($remaining) }}
            </div>
            <div class="text-muted" style="font-size: 0.74rem;">
                @if($accident->advance_amount > 0)
                    Terbayar {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->repaid_amount) }} / {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->advance_amount) }}
                @else
                    Tidak ada talangan
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- Kolom Kiri: Info Driver, Aksi Cepat, Bukti TKP --}}
    <div class="col-lg-4">
        <div class="kb-card p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-muted small">Driver / Pegawai Terlibat</div>
                    <h2 class="h6 fw-bold mb-0">{{ $accident->user?->name ?? '-' }}</h2>
                    <div class="small text-muted">{{ $accident->user?->identity_number ?? $accident->user?->username }} · {{ $accident->user?->phone ?? '-' }}</div>
                </div>
            </div>

            <dl class="row small mb-3">
                <dt class="col-5 text-muted">Waktu Kejadian</dt>
                <dd class="col-7">{{ $accident->incident_at?->translatedFormat('d M Y, H:i') }} WIB</dd>
                <dt class="col-5 text-muted">Armada / Nopol</dt>
                <dd class="col-7 font-monospace">{{ $accident->vehicle_plate ?? '—' }}</dd>
                <dt class="col-5 text-muted">Trayek</dt>
                <dd class="col-7">{{ $accident->route_info ?? '—' }}</dd>
                <dt class="col-5 text-muted">Lokasi (TKP)</dt>
                <dd class="col-7">{{ $accident->location }}</dd>
                <dt class="col-5 text-muted">Sumber Laporan</dt>
                <dd class="col-7">
                    {{ $accident->reported_via === 'driver' ? 'Driver (via HP)' : 'Admin Kantor' }}
                    <div class="text-muted" style="font-size: 0.72rem;">Oleh: {{ $accident->reporter?->name ?? '-' }}</div>
                </dd>
                <dt class="col-5 text-muted">BPJS JKK Driver</dt>
                <dd class="col-7">
                    <span class="badge {{ \App\Modules\Core\Models\EmployeeBpjs::statusBadgeClass($jkkStatus) }}">
                        {{ \App\Modules\Core\Models\EmployeeBpjs::statusLabel($jkkStatus) }}
                    </span>
                    @if($accident->user?->bpjs?->employment_number)
                        <div class="font-monospace text-muted" style="font-size: 0.72rem;">KPJ: {{ $accident->user->bpjs->employment_number }}</div>
                    @endif
                </dd>
            </dl>

            <div class="d-grid gap-2">
                <a href="{{ route('kasuistis.print', $accident) }}" target="_blank" class="btn btn-primary btn-sm">
                    <i class="bi bi-printer me-1"></i> Cetak Berita Acara (A4)
                </a>
                @if($accident->user?->isDriver() && auth()->user()->can('drivers.manage'))
                    <a href="{{ route('drivers.show', $accident->user) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-person-badge me-1"></i> Lihat Profil Driver
                    </a>
                @endif
                @can('warnings.manage')
                    <a href="{{ route('warnings.create', ['user_id' => $accident->user_id]) }}" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-exclamation-triangle me-1"></i> Tindak Lanjut Surat Peringatan (SP)
                    </a>
                @endcan
                <a href="{{ route('kasuistis.index') }}" class="btn btn-light border btn-sm">
                    &larr; Kembali ke Daftar Kasuistis
                </a>
            </div>
        </div>

        {{-- Bukti Foto TKP --}}
        <div class="kb-card p-4 mb-3">
            <h3 class="h6 fw-semibold mb-2">Foto / Bukti TKP</h3>
            @if($accident->evidence_photo_path)
                @php $isPdf = str_contains((string) $accident->evidence_photo_mime, 'pdf'); @endphp
                @if(! $isPdf)
                    <a href="{{ route('kasuistis.attachment', [$accident, 'evidence']) }}" target="_blank" class="d-block mb-2">
                        <img src="{{ route('kasuistis.attachment', [$accident, 'evidence']) }}" alt="Bukti TKP" class="img-fluid rounded border" style="max-height: 220px; width: 100%; object-fit: cover;">
                    </a>
                @endif
                <a href="{{ route('kasuistis.attachment', [$accident, 'evidence']) }}" target="_blank" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-eye me-1"></i> Buka Lampiran ({{ $accident->evidence_photo_name ?? 'Bukti TKP' }})
                </a>
            @else
                <p class="small text-muted mb-0">Belum ada foto bukti TKP yang diunggah. Anda dapat mengunggahnya pada bagian <strong>Penanganan &amp; Investigasi</strong>.</p>
            @endif
        </div>
    </div>

    {{-- Kolom Kanan: Biaya Kerusakan, Pembiayaan/Talangan, Cicilan, Penanganan --}}
    <div class="col-lg-8">
        {{-- 1. RINCIAN BIAYA KERUSAKAN --}}
        <div class="kb-card p-4 mb-3" id="bagian-biaya">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h3 class="h6 fw-semibold mb-0"><i class="bi bi-wrench-adjustable text-warning-emphasis me-1"></i>Rincian Biaya Kerusakan &amp; Penanganan</h3>
                    <div class="text-muted small">Input biaya bengkel, sparepart, ganti rugi pihak ketiga, medis, atau derek</div>
                </div>
                <span class="badge bg-dark fs-6">Total: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->total_cost) }}</span>
            </div>

            @if($accident->costItems->isNotEmpty())
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Kategori &amp; Uraian</th>
                                <th>Vendor / Penerima</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Nota / Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($accident->costItems as $item)
                                <tr>
                                    <td class="text-nowrap">{{ $item->cost_date?->format('d/m/Y') ?? '—' }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border mb-1">{{ $item->categoryLabel() }}</span>
                                        <div class="fw-medium">{{ $item->description }}</div>
                                    </td>
                                    <td>{{ $item->vendor_name ?? '—' }}</td>
                                    <td class="text-end fw-semibold text-nowrap">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($item->amount) }}</td>
                                    <td class="text-end text-nowrap">
                                        @if($item->receipt_path)
                                            <a href="{{ route('kasuistis.attachment', [$accident, 'cost', $item->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" title="Lihat Nota">
                                                <i class="bi bi-receipt"></i>
                                            </a>
                                        @endif
                                        @if($canManage)
                                            <form method="POST" action="{{ route('kasuistis.costs.destroy', [$accident, $item]) }}" class="d-inline" onsubmit="return confirm('Hapus item biaya ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3" class="text-end">Total Biaya Kerusakan</th>
                                <th class="text-end">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->total_cost) }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @else
                <div class="alert alert-light border small text-muted mb-3">
                    Belum ada rincian biaya kerusakan yang diinput untuk kasus ini.
                </div>
            @endif

            @if($canManage)
                <form method="POST" action="{{ route('kasuistis.costs.store', $accident) }}" enctype="multipart/form-data" class="border rounded p-3 bg-light">
                    @csrf
                    <div class="small fw-semibold mb-2"><i class="bi bi-plus-circle me-1 text-primary"></i>Tambah Item Biaya Kerusakan</div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Kategori <span class="text-danger">*</span></label>
                            <select name="category" class="form-select form-select-sm" required>
                                @foreach(\App\Modules\Core\Models\AccidentCostItem::CATEGORY_LABELS as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Uraian Kerusakan / Biaya <span class="text-danger">*</span></label>
                            <input type="text" name="description" class="form-control form-control-sm" required maxlength="255" placeholder="Contoh: Ganti bumper depan &amp; cat ulang">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Nominal (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control form-control-sm" required min="1" step="1" placeholder="500000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Bengkel / RS / Penerima</label>
                            <input type="text" name="vendor_name" class="form-control form-control-sm" maxlength="150" placeholder="Nama bengkel / pihak ketiga">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Tanggal Nota</label>
                            <input type="date" name="cost_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Foto Nota / Kwitansi (Opsional)</label>
                            <input type="file" name="receipt" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div class="col-12 d-flex justify-content-end mt-2">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Biaya
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        </div>

        {{-- 2. MEKANISME PEMBIAYAAN & STATUS TALANGAN --}}
        <div class="kb-card p-4 mb-3" id="bagian-pembiayaan">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h3 class="h6 fw-semibold mb-0"><i class="bi bi-cash-stack text-success me-1"></i>Mekanisme Pembiayaan &amp; Status Talangan</h3>
                    <div class="text-muted small">Tetapkan siapa yang menanggung biaya dan nominal talangan perusahaan yang dicicil driver</div>
                </div>
                <span class="badge {{ $accident->advanceBadgeClass() }}">{{ $accident->advanceStatusLabel() }}</span>
            </div>

            @if($canManage)
                <form method="POST" action="{{ route('kasuistis.financing.update', $accident) }}" id="kbFinancingForm">
                    @csrf
                    @method('PUT')

                    @if($accident->total_cost > 0)
                        <div class="mb-3">
                            <div class="small text-muted mb-1">Isi Cepat Sesuai Total Biaya ({{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->total_cost) }}):</div>
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 small kb-preset-btn" data-preset="company_advance">100% Ditalangi Perusahaan</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 small kb-preset-btn" data-preset="company_full">100% Ditanggung Perusahaan</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 small kb-preset-btn" data-preset="insurance_jkk">100% Asuransi / BPJS JKK</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 small kb-preset-btn" data-preset="driver_full">100% Driver Langsung</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 small kb-preset-btn" data-preset="third_party">100% Pihak Ketiga</button>
                            </div>
                        </div>
                    @endif

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Skema Pembiayaan <span class="text-danger">*</span></label>
                            <select name="financing_scheme" id="kbFinancingScheme" class="form-select form-select-sm" required>
                                @foreach(\App\Modules\Core\Models\AccidentCase::FINANCING_LABELS as $k => $lbl)
                                    <option value="{{ $k }}" @selected(old('financing_scheme', $accident->financing_scheme) === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Status Talangan <span class="text-danger">*</span></label>
                            <select name="advance_status" id="kbAdvanceStatus" class="form-select form-select-sm" required>
                                @foreach(\App\Modules\Core\Models\AccidentCase::ADVANCE_STATUS_LABELS as $k => $lbl)
                                    <option value="{{ $k }}" @selected(old('advance_status', $accident->advance_status) === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Otomatis berubah ke <em>Dicicil Sebagian</em> / <em>Lunas</em> saat cicilan dicatat.</div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Porsi Perusahaan (Rp)</label>
                            <input type="number" name="company_share" id="kbCompanyShare" class="form-control form-control-sm kb-share-input" min="0" value="{{ old('company_share', $accident->company_share) }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Porsi Asuransi/JKK</label>
                            <input type="number" name="insurance_share" id="kbInsuranceShare" class="form-control form-control-sm kb-share-input" min="0" value="{{ old('insurance_share', $accident->insurance_share) }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Porsi Pihak Ketiga</label>
                            <input type="number" name="third_party_share" id="kbThirdPartyShare" class="form-control form-control-sm kb-share-input" min="0" value="{{ old('third_party_share', $accident->third_party_share) }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Porsi Driver (Rp)</label>
                            <input type="number" name="driver_share" id="kbDriverShare" class="form-control form-control-sm kb-share-input" min="0" value="{{ old('driver_share', $accident->driver_share) }}">
                        </div>
                    </div>

                    <div class="border rounded p-3 bg-warning bg-opacity-10 border-warning-subtle mb-3">
                        <div class="small fw-semibold text-dark mb-2"><i class="bi bi-wallet2 me-1"></i>Pengaturan Talangan Perusahaan (Yang Dikembalikan Driver)</div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Nominal Ditalangi (Rp)</label>
                                <input type="number" name="advance_amount" id="kbAdvanceAmount" class="form-control form-control-sm" min="0" value="{{ old('advance_amount', $accident->advance_amount) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Tanggal Cair Talangan</label>
                                <input type="date" name="advance_disbursed_at" class="form-control form-control-sm" value="{{ old('advance_disbursed_at', $accident->advance_disbursed_at?->toDateString()) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Tenor Cicilan (Otomatis)</label>
                                <select id="kbInstallmentTenor" class="form-select form-select-sm">
                                    <option value="">— Pilih Tenor / Manual —</option>
                                    @foreach([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 18, 24] as $m)
                                        <option value="{{ $m }}">{{ $m }} Bulan</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1">Rencana Cicilan / Potong Gaji <span class="text-muted fw-normal">(otomatis terisi saat pilih tenor, tetap bisa diedit manual)</span></label>
                                <input type="text" name="installment_plan_note" id="kbInstallmentPlanNote" class="form-control form-control-sm" maxlength="255" value="{{ old('installment_plan_note', $accident->installment_plan_note) }}" placeholder="Pilih tenor di atas agar nominal per bulan terhitung otomatis...">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="small text-muted" id="kbShareCheckInfo"></div>
                        <button type="submit" class="btn btn-sm btn-success">
                            <i class="bi bi-check-circle me-1"></i> Simpan Skema Pembiayaan
                        </button>
                    </div>
                </form>
            @else
                <dl class="row small mb-0">
                    <dt class="col-sm-4 text-muted">Skema Pembiayaan</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $accident->financingLabel() }}</dd>
                    <dt class="col-sm-4 text-muted">Pembagian Biaya</dt>
                    <dd class="col-sm-8">
                        Perusahaan: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->company_share) }} ·
                        Asuransi/JKK: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->insurance_share) }} ·
                        Pihak 3: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->third_party_share) }} ·
                        Driver: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->driver_share) }}
                    </dd>
                    <dt class="col-sm-4 text-muted">Nominal Talangan</dt>
                    <dd class="col-sm-8">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->advance_amount) }} ({{ $accident->advanceStatusLabel() }})</dd>
                    <dt class="col-sm-4 text-muted">Rencana Cicilan</dt>
                    <dd class="col-sm-8">{{ $accident->installment_plan_note ?? '—' }}</dd>
                </dl>
            @endif
        </div>

        {{-- 3. RIWAYAT CICILAN / PEMBAYARAN TALANGAN --}}
        <div class="kb-card p-4 mb-3" id="bagian-cicilan">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <h3 class="h6 fw-semibold mb-0"><i class="bi bi-receipt-cutoff text-primary me-1"></i>Riwayat Cicilan &amp; Pelunasan Talangan</h3>
                @if($accident->advance_amount > 0)
                    <span class="small fw-semibold {{ $remaining > 0 ? 'text-danger' : 'text-success' }}">
                        {{ $progressPct }}% Terbayar
                    </span>
                @endif
            </div>

            @if($accident->advance_amount > 0)
                <div class="mb-3">
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar {{ $remaining === 0 ? 'bg-success' : 'bg-primary' }}" role="progressbar" style="width: {{ $progressPct }}%;"></div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted mt-1 flex-wrap gap-1">
                        <span>Talangan: <strong>{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->advance_amount) }}</strong></span>
                        <span>Terbayar: <strong class="text-success">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->repaid_amount) }}</strong></span>
                        <span>Sisa: <strong class="{{ $remaining > 0 ? 'text-danger' : 'text-success' }}">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($remaining) }}</strong></span>
                    </div>
                </div>
            @endif

            @if($accident->repayments->isNotEmpty())
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Metode</th>
                                <th>Keterangan</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Bukti / Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($accident->repayments as $rep)
                                <tr>
                                    <td class="text-nowrap">{{ $rep->paid_date->format('d/m/Y') }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $rep->methodLabel() }}</span></td>
                                    <td>
                                        {{ $rep->reference_note ?? '—' }}
                                        <div class="text-muted" style="font-size: 0.72rem;">Dicatat: {{ $rep->recorder?->name ?? '-' }}</div>
                                    </td>
                                    <td class="text-end fw-semibold text-success text-nowrap">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($rep->amount) }}</td>
                                    <td class="text-end text-nowrap">
                                        @if($rep->proof_path)
                                            <a href="{{ route('kasuistis.attachment', [$accident, 'repayment', $rep->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" title="Lihat Bukti">
                                                <i class="bi bi-file-earmark-image"></i>
                                            </a>
                                        @endif
                                        @if($canManage)
                                            <form method="POST" action="{{ route('kasuistis.repayments.destroy', [$accident, $rep]) }}" class="d-inline" onsubmit="return confirm('Hapus catatan cicilan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="small text-muted mb-3">Belum ada pembayaran / potong gaji cicilan talangan yang tercatat.</p>
            @endif

            @if($canManage && $accident->advance_amount > 0 && $accident->advance_status !== 'waived')
                @php
                    $suggestedMonthly = null;
                    if ($accident->installment_plan_note && preg_match('/Rp\s*([\d\.]+)/i', $accident->installment_plan_note, $mPlan)) {
                        $parsed = (int) str_replace('.', '', $mPlan[1]);
                        if ($parsed > 0 && $parsed <= $accident->advance_amount) {
                            $suggestedMonthly = min($parsed, $remaining > 0 ? $remaining : $parsed);
                        }
                    }
                    $defaultRepayAmount = $suggestedMonthly ?: ($remaining > 0 ? $remaining : '');
                    $nextInstallmentNo = $accident->repayments->count() + 1;
                @endphp
                <form method="POST" action="{{ route('kasuistis.repayments.store', $accident) }}" enctype="multipart/form-data" class="border rounded p-3 bg-light">
                    @csrf
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div class="small fw-semibold"><i class="bi bi-plus-circle me-1 text-success"></i>Catat Pembayaran / Potong Gaji Talangan</div>
                        @if($remaining > 0)
                            <div class="d-flex flex-wrap gap-1">
                                @if($suggestedMonthly && $suggestedMonthly < $remaining)
                                    <button type="button" class="btn btn-outline-primary py-0 px-2" style="font-size: 0.72rem;" onclick="document.getElementById('kbRepayAmount').value='{{ $suggestedMonthly }}'">
                                        1x Cicilan ({{ \App\Modules\Core\Models\AccidentCase::formatRupiah($suggestedMonthly) }})
                                    </button>
                                @endif
                                <button type="button" class="btn btn-outline-success py-0 px-2" style="font-size: 0.72rem;" onclick="document.getElementById('kbRepayAmount').value='{{ $remaining }}'">
                                    Pelunasan ({{ \App\Modules\Core\Models\AccidentCase::formatRupiah($remaining) }})
                                </button>
                            </div>
                        @endif
                    </div>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Tanggal Bayar <span class="text-danger">*</span></label>
                            <input type="date" name="paid_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Nominal (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" id="kbRepayAmount" class="form-control form-control-sm" min="1" value="{{ $defaultRepayAmount }}" required placeholder="250000">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Metode <span class="text-danger">*</span></label>
                            <select name="method" class="form-select form-select-sm" required>
                                @foreach(\App\Modules\Core\Models\AccidentRepayment::METHOD_LABELS as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Bukti (Opsional)</label>
                            <input type="file" name="proof" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div class="col-md-9">
                            <label class="form-label small mb-1">Keterangan / Periode Potong Gaji</label>
                            <input type="text" name="reference_note" class="form-control form-control-sm" maxlength="255" placeholder="Contoh: Potong gaji periode {{ now()->translatedFormat('F Y') }} (Cicilan ke-{{ $nextInstallmentNo }})">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-sm btn-success w-100">
                                <i class="bi bi-check2-circle me-1"></i> Catat Bayar
                            </button>
                        </div>
                    </div>
                </form>
            @elseif($accident->advance_amount === 0)
                <div class="small text-muted">Atur <strong>Nominal Ditalangi</strong> terlebih dahulu pada bagian Pembiayaan jika kasus ini menggunakan mekanisme talangan.</div>
            @endif
        </div>

        {{-- 4. KRONOLOGI, INVESTIGASI & STATUS PENANGANAN --}}
        <div class="kb-card p-4" id="bagian-penanganan">
            <h3 class="h6 fw-semibold mb-3"><i class="bi bi-clipboard2-pulse text-primary me-1"></i>Kronologi, Investigasi &amp; Update Status</h3>

            @if($canManage)
                <form method="POST" action="{{ route('kasuistis.handling.update', $accident) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status Penanganan <span class="text-danger">*</span></label>
                            <select name="status" class="form-select form-select-sm" required>
                                @foreach(\App\Modules\Core\Models\AccidentCase::STATUS_LABELS as $k => $lbl)
                                    <option value="{{ $k }}" @selected(old('status', $accident->status) === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tingkat Keparahan <span class="text-danger">*</span></label>
                            <select name="severity" class="form-select form-select-sm" required>
                                @foreach(\App\Modules\Core\Models\AccidentCase::SEVERITY_LABELS as $k => $lbl)
                                    <option value="{{ $k }}" @selected(old('severity', $accident->severity) === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Pihak Bertanggung Jawab <span class="text-danger">*</span></label>
                            <select name="fault_party" class="form-select form-select-sm" required>
                                @foreach(\App\Modules\Core\Models\AccidentCase::FAULT_LABELS as $k => $lbl)
                                    <option value="{{ $k }}" @selected(old('fault_party', $accident->fault_party) === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Tanggal &amp; Jam Kejadian</label>
                            <input type="datetime-local" name="incident_at" class="form-control form-control-sm" value="{{ old('incident_at', $accident->incident_at?->format('Y-m-d\TH:i')) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">No. Polisi / Armada</label>
                            <input type="text" name="vehicle_plate" class="form-control form-control-sm" value="{{ old('vehicle_plate', $accident->vehicle_plate) }}" maxlength="40">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Trayek</label>
                            <input type="text" name="route_info" class="form-control form-control-sm" value="{{ old('route_info', $accident->route_info) }}" maxlength="120">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small mb-1">Lokasi Kejadian (TKP)</label>
                        <input type="text" name="location" class="form-control form-control-sm" value="{{ old('location', $accident->location) }}" maxlength="255" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small mb-1">Ringkasan Kejadian</label>
                        <input type="text" name="summary" class="form-control form-control-sm" value="{{ old('summary', $accident->summary) }}" maxlength="200" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small mb-1">Kronologi Lengkap</label>
                        <textarea name="chronology" class="form-control form-control-sm" rows="3" required>{{ old('chronology', $accident->chronology) }}</textarea>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small mb-1">Deskripsi Kerusakan</label>
                        <textarea name="damage_description" class="form-control form-control-sm" rows="2">{{ old('damage_description', $accident->damage_description) }}</textarea>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label small mb-1">Korban Luka</label>
                            <input type="text" name="injury_info" class="form-control form-control-sm" value="{{ old('injury_info', $accident->injury_info) }}" maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small mb-1">Nomor Laporan Polisi</label>
                            <input type="text" name="police_report_number" class="form-control form-control-sm" value="{{ old('police_report_number', $accident->police_report_number) }}" maxlength="80">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small mb-1">Identitas &amp; Kontak Pihak Ketiga</label>
                        <textarea name="third_party_info" class="form-control form-control-sm" rows="2">{{ old('third_party_info', $accident->third_party_info) }}</textarea>
                    </div>

                    <div class="border rounded p-2 px-3 bg-light mb-2">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" role="switch" id="kbEditJkk" name="bpjs_jkk_claimed" value="1" @checked(old('bpjs_jkk_claimed', $accident->bpjs_jkk_claimed))>
                            <label class="form-check-label small fw-semibold" for="kbEditJkk">Terkait Klaim BPJS Ketenagakerjaan (JKK)</label>
                        </div>
                        <input type="text" name="bpjs_jkk_note" class="form-control form-control-sm" value="{{ old('bpjs_jkk_note', $accident->bpjs_jkk_note) }}" maxlength="255" placeholder="Catatan klaim JKK / nomor pengajuan">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small mb-1">Catatan Hasil Penanganan / Penyelesaian</label>
                        <textarea name="resolution_notes" class="form-control form-control-sm" rows="2" placeholder="Keputusan akhir, berita acara damai, atau catatan penutupan kasus...">{{ old('resolution_notes', $accident->resolution_notes) }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small mb-1">Unggah / Ganti Foto Bukti TKP (Opsional)</label>
                        <input type="file" name="evidence_photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Update Penanganan
                        </button>
                    </div>
                </form>
            @else
                <dl class="row small mb-0">
                    <dt class="col-sm-3 text-muted">Kronologi</dt>
                    <dd class="col-sm-9" style="white-space: pre-line;">{{ $accident->chronology }}</dd>
                    <dt class="col-sm-3 text-muted">Kerusakan</dt>
                    <dd class="col-sm-9">{{ $accident->damage_description ?? '—' }}</dd>
                    <dt class="col-sm-3 text-muted">Korban Luka</dt>
                    <dd class="col-sm-9">{{ $accident->injury_info ?? 'Tidak ada' }}</dd>
                    <dt class="col-sm-3 text-muted">Pihak Ketiga</dt>
                    <dd class="col-sm-9">{{ $accident->third_party_info ?? '—' }}</dd>
                    <dt class="col-sm-3 text-muted">Klaim BPJS JKK</dt>
                    <dd class="col-sm-9">{{ $accident->bpjs_jkk_claimed ? 'Ya' : 'Tidak' }} {{ $accident->bpjs_jkk_note ? '('.$accident->bpjs_jkk_note.')' : '' }}</dd>
                    <dt class="col-sm-3 text-muted">Catatan Akhir</dt>
                    <dd class="col-sm-9">{{ $accident->resolution_notes ?? '—' }}</dd>
                </dl>
            @endif
        </div>
    </div>
</div>

@if($canManage)
@push('scripts')
<script>
(function () {
    const totalCost = {{ (int) $accident->total_cost }};
    const scheme = document.getElementById('kbFinancingScheme');
    const advStatus = document.getElementById('kbAdvanceStatus');
    const company = document.getElementById('kbCompanyShare');
    const insurance = document.getElementById('kbInsuranceShare');
    const thirdParty = document.getElementById('kbThirdPartyShare');
    const driver = document.getElementById('kbDriverShare');
    const advance = document.getElementById('kbAdvanceAmount');
    const tenorSelect = document.getElementById('kbInstallmentTenor');
    const planNote = document.getElementById('kbInstallmentPlanNote');
    const checkInfo = document.getElementById('kbShareCheckInfo');

    const formatRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    const buildInstallmentText = (amount, months) => {
        if (!amount || amount <= 0 || !months || months <= 0) return '';
        if (months === 1) {
            return 'Potong gaji ' + formatRp(amount) + ' × 1 bulan (lunas 1x)';
        }
        const base = Math.floor(amount / months);
        const last = amount - base * (months - 1);
        if (base === last) {
            return 'Potong gaji ' + formatRp(base) + ' / bulan × ' + months + ' bulan';
        }
        return 'Potong gaji ' + formatRp(base) + ' / bulan × ' + months + ' bulan (bulan terakhir ' + formatRp(last) + ')';
    };

    const refreshTenorOptions = () => {
        if (!tenorSelect) return;
        const amt = Math.max(0, parseInt(advance?.value || '0', 10) || 0);
        Array.from(tenorSelect.options).forEach((opt) => {
            const m = parseInt(opt.value, 10);
            if (!m) return;
            if (amt > 0) {
                const perMonth = Math.floor(amt / m);
                opt.textContent = m + ' Bulan — ' + formatRp(perMonth) + '/bln';
            } else {
                opt.textContent = m + ' Bulan';
            }
        });
    };

    const applyTenorToNote = () => {
        const amt = Math.max(0, parseInt(advance?.value || '0', 10) || 0);
        const m = parseInt(tenorSelect?.value || '0', 10);
        if (planNote && m > 0) {
            planNote.value = amt > 0 ? buildInstallmentText(amt, m) : '';
        }
    };

    // Deteksi tenor tersimpan sebelumnya (misal "× 4 bulan" atau "x 4 bln")
    if (tenorSelect && planNote && planNote.value) {
        const match = planNote.value.match(/[×x]\s*(\d+)\s*(?:bulan|bln)/i);
        if (match && tenorSelect.querySelector('option[value="' + match[1] + '"]')) {
            tenorSelect.value = match[1];
        }
    }

    tenorSelect?.addEventListener('change', applyTenorToNote);
    advance?.addEventListener('input', () => {
        refreshTenorOptions();
        if (parseInt(tenorSelect?.value || '0', 10) > 0) {
            applyTenorToNote();
        }
    });
    planNote?.addEventListener('input', () => {
        if (tenorSelect) tenorSelect.value = '';
    });

    const updateCheck = () => {
        if (!checkInfo || totalCost <= 0) return;
        const sum = (+company.value || 0) + (+insurance.value || 0) + (+thirdParty.value || 0) + (+driver.value || 0);
        const diff = totalCost - sum;
        if (diff === 0) {
            checkInfo.innerHTML = '<span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Total porsi cocok (' + formatRp(sum) + ').</span>';
        } else {
            checkInfo.innerHTML = '<span class="text-warning-emphasis">Jumlah porsi: ' + formatRp(sum) + ' (selisih ' + formatRp(Math.abs(diff)) + ' dari total biaya ' + formatRp(totalCost) + ').</span>';
        }
    };

    document.querySelectorAll('.kb-preset-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = btn.dataset.preset;
            company.value = 0;
            insurance.value = 0;
            thirdParty.value = 0;
            driver.value = 0;
            advance.value = 0;
            scheme.value = p;

            if (p === 'company_full') {
                company.value = totalCost;
                advStatus.value = 'none';
            } else if (p === 'company_advance') {
                driver.value = totalCost;
                advance.value = totalCost;
                advStatus.value = 'outstanding';
            } else if (p === 'insurance_jkk') {
                insurance.value = totalCost;
                advStatus.value = 'none';
            } else if (p === 'driver_full') {
                driver.value = totalCost;
                advStatus.value = 'none';
            } else if (p === 'third_party') {
                thirdParty.value = totalCost;
                advStatus.value = 'none';
            }
            refreshTenorOptions();
            if (parseInt(tenorSelect?.value || '0', 10) > 0) {
                applyTenorToNote();
            }
            updateCheck();
        });
    });

    document.querySelectorAll('.kb-share-input').forEach((el) => el.addEventListener('input', updateCheck));
    refreshTenorOptions();
    updateCheck();
})();
</script>
@endpush
@endif
@endsection
