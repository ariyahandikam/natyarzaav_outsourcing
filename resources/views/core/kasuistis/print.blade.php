<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara Kasuistis — {{ $accident->case_number }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-nav-mark-dark.png') }}">
    <style>
        @page { size: A4 portrait; margin: 14mm 16mm; }
        * { box-sizing: border-box; }
        body {
            font-family: "Calibri", "Segoe UI", Arial, sans-serif;
            color: #111827;
            line-height: 1.45;
            font-size: 10pt;
            margin: 0;
            padding: 18px;
            background: #eef1f5;
        }
        .toolbar {
            max-width: 210mm;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            border: 1px solid #134e4a;
            background: #134e4a;
            color: #fff;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }
        .btn-sec { background: #fff; color: #134e4a; }
        .sheet {
            max-width: 210mm;
            min-height: 268mm;
            margin: 0 auto;
            background: #fff;
            padding: 14mm 16mm;
            box-shadow: 0 6px 24px rgba(0, 0, 0, .08);
        }
        .letterhead {
            display: flex;
            align-items: center;
            gap: 16px;
            padding-bottom: 10px;
            border-bottom: 3px solid #111827;
            position: relative;
            margin-bottom: 16px;
        }
        .letterhead::after {
            content: "";
            position: absolute;
            left: 0; right: 0; bottom: -6px;
            border-bottom: 1px solid #111827;
        }
        .letterhead-logo { height: 48px; width: auto; flex-shrink: 0; }
        .letterhead-text { flex: 1; text-align: center; padding-right: 36px; }
        .letterhead-org { font-size: 14pt; font-weight: 700; text-transform: uppercase; margin: 0; }
        .letterhead-sub { font-size: 8.6pt; color: #374151; margin: 2px 0 0; }
        .doc-title { text-align: center; margin: 14px 0 14px; }
        .doc-title h2 { font-size: 12pt; font-weight: 700; text-transform: uppercase; margin: 0 0 2px; text-decoration: underline; }
        .doc-title p { font-size: 9.5pt; margin: 0; color: #374151; }
        .sec-head {
            font-size: 10pt;
            font-weight: 700;
            text-transform: uppercase;
            background: #f3f4f6;
            border-left: 3px solid #134e4a;
            padding: 4px 8px;
            margin: 12px 0 8px;
        }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.info td { padding: 2.5px 4px; vertical-align: top; }
        table.info td.lbl { width: 170px; color: #374151; }
        table.info td.sep { width: 12px; }
        table.grid { width: 100%; border-collapse: collapse; font-size: 9.3pt; margin: 6px 0 10px; }
        table.grid th, table.grid td { border: 1px solid #374151; padding: 5px 7px; vertical-align: top; }
        table.grid th { background: #f3f4f6; font-weight: 700; text-align: left; }
        .num { text-align: right; white-space: nowrap; }
        .box-text {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            border-radius: 4px;
            white-space: pre-line;
            margin-bottom: 8px;
            background: #fafafa;
        }
        .sig-date { text-align: right; margin: 18px 0 10px; }
        .sig-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; text-align: center; }
        .sig-role { font-weight: 600; margin-bottom: 54px; }
        .sig-name { font-weight: 700; text-decoration: underline; }
        .sig-sub { font-size: 9pt; color: #4b5563; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 0; min-height: auto; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>Berita Acara Kasuistis</strong> — {{ $accident->case_number }}</div>
        <div style="display:flex; gap:8px;">
            <a href="{{ auth()->user()->can('kasuistis.view') ? route('kasuistis.show', $accident) : route('kasuistis.mine.show', $accident) }}" class="btn btn-sec">&larr; Kembali</a>
            <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF (A4)</button>
        </div>
    </div>

    <div class="sheet">
        <div class="letterhead">
            <img src="{{ asset('images/logo-nav-dark.png') }}" alt="Logo {{ $organization }}" class="letterhead-logo">
            <div class="letterhead-text">
                <p class="letterhead-org">{{ $organization }}</p>
                <p class="letterhead-sub">{{ $orgAddress }}</p>
                <p class="letterhead-sub">Telp/WA: {{ $orgPhone }} &middot; Email: {{ $orgEmail }}</p>
            </div>
        </div>

        <div class="doc-title">
            <h2>BERITA ACARA PENANGANAN KECELAKAAN (KASUISTIS)</h2>
            <p>Nomor Kasus: <strong>{{ $accident->case_number }}</strong></p>
        </div>

        <div class="sec-head">A. Data Driver &amp; Kejadian</div>
        <table class="info">
            <tr>
                <td class="lbl">Nama Driver / Pegawai</td><td class="sep">:</td><td><strong>{{ $accident->user?->name ?? '-' }}</strong> ({{ $accident->user?->identity_number ?? $accident->user?->username }})</td>
            </tr>
            <tr>
                <td class="lbl">Nomor HP / SIM</td><td class="sep">:</td><td>{{ $accident->user?->phone ?? '-' }} / SIM: {{ $accident->user?->profile?->driver_license_number ?? '-' }}</td>
            </tr>
            <tr>
                <td class="lbl">Tanggal &amp; Jam Kejadian</td><td class="sep">:</td><td>{{ $accident->incident_at?->translatedFormat('l, d F Y — H:i') }} WIB</td>
            </tr>
            <tr>
                <td class="lbl">Lokasi Kejadian (TKP)</td><td class="sep">:</td><td>{{ $accident->location }}</td>
            </tr>
            <tr>
                <td class="lbl">Armada / No. Polisi &amp; Trayek</td><td class="sep">:</td><td>{{ $accident->vehicle_plate ?? '-' }} / {{ $accident->route_info ?? '-' }}</td>
            </tr>
            <tr>
                <td class="lbl">Tingkat Keparahan / Status</td><td class="sep">:</td><td>{{ $accident->severityLabel() }} &middot; Status: <strong>{{ $accident->statusLabel() }}</strong></td>
            </tr>
            <tr>
                <td class="lbl">Pihak Bertanggung Jawab</td><td class="sep">:</td><td>{{ $accident->faultLabel() }}</td>
            </tr>
            <tr>
                <td class="lbl">Korban Luka / No. LP Polisi</td><td class="sep">:</td><td>{{ $accident->injury_info ?: 'Tidak ada korban luka' }} {{ $accident->police_report_number ? '· LP: '.$accident->police_report_number : '' }}</td>
            </tr>
            <tr>
                <td class="lbl">Klaim BPJS JKK</td><td class="sep">:</td><td>{{ $accident->bpjs_jkk_claimed ? 'Diajukan' : 'Tidak' }} {{ $accident->bpjs_jkk_note ? '— '.$accident->bpjs_jkk_note : '' }}</td>
            </tr>
        </table>

        <div class="sec-head">B. Kronologi &amp; Kerusakan</div>
        <div class="box-text"><strong>Ringkasan:</strong> {{ $accident->summary }}

{{ $accident->chronology }}@if($accident->damage_description)

<strong>Kerusakan:</strong> {{ $accident->damage_description }}@endif @if($accident->third_party_info)

<strong>Pihak Ketiga:</strong> {{ $accident->third_party_info }}@endif</div>

        <div class="sec-head">C. Rincian Biaya Kerusakan</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 34px; text-align:center;">No</th>
                    <th>Tanggal</th>
                    <th>Kategori &amp; Uraian</th>
                    <th>Vendor / Penerima</th>
                    <th class="num">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accident->costItems as $idx => $item)
                    <tr>
                        <td style="text-align:center;">{{ $idx + 1 }}</td>
                        <td>{{ $item->cost_date?->format('d/m/Y') ?? '-' }}</td>
                        <td><strong>{{ $item->categoryLabel() }}</strong> — {{ $item->description }}</td>
                        <td>{{ $item->vendor_name ?? '-' }}</td>
                        <td class="num">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($item->amount) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center; color:#6b7280;">Belum ada rincian biaya kerusakan.</td>
                    </tr>
                @endforelse
                <tr>
                    <th colspan="4" style="text-align:right;">TOTAL BIAYA KERUSAKAN</th>
                    <th class="num">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->total_cost) }}</th>
                </tr>
            </tbody>
        </table>

        <div class="sec-head">D. Mekanisme Pembiayaan &amp; Status Talangan</div>
        <table class="info">
            <tr><td class="lbl">Skema Pembiayaan</td><td class="sep">:</td><td><strong>{{ $accident->financingLabel() }}</strong></td></tr>
            <tr>
                <td class="lbl">Rincian Porsi Biaya</td><td class="sep">:</td>
                <td>
                    Perusahaan: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->company_share) }} &middot;
                    Asuransi/JKK: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->insurance_share) }} &middot;
                    Pihak Ketiga: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->third_party_share) }} &middot;
                    Driver: {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->driver_share) }}
                </td>
            </tr>
            <tr>
                <td class="lbl">Nominal Ditalangi Perusahaan</td><td class="sep">:</td>
                <td><strong>{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->advance_amount) }}</strong> (Status: <strong>{{ $accident->advanceStatusLabel() }}</strong>)</td>
            </tr>
            <tr>
                <td class="lbl">Sudah Dibayar / Sisa Talangan</td><td class="sep">:</td>
                <td>Terbayar {{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->repaid_amount) }} &middot; Sisa: <strong>{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($accident->remainingAdvance()) }}</strong></td>
            </tr>
            @if($accident->installment_plan_note)
                <tr><td class="lbl">Kesepakatan Cicilan</td><td class="sep">:</td><td>{{ $accident->installment_plan_note }}</td></tr>
            @endif
            @if($accident->resolution_notes)
                <tr><td class="lbl">Catatan Penanganan</td><td class="sep">:</td><td>{{ $accident->resolution_notes }}</td></tr>
            @endif
        </table>

        @if($accident->repayments->isNotEmpty())
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 34px; text-align:center;">No</th>
                        <th>Tanggal Bayar</th>
                        <th>Metode</th>
                        <th>Keterangan</th>
                        <th class="num">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($accident->repayments as $i => $rep)
                        <tr>
                            <td style="text-align:center;">{{ $i + 1 }}</td>
                            <td>{{ $rep->paid_date->format('d/m/Y') }}</td>
                            <td>{{ $rep->methodLabel() }}</td>
                            <td>{{ $rep->reference_note ?? '-' }}</td>
                            <td class="num">{{ \App\Modules\Core\Models\AccidentCase::formatRupiah($rep->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="sig-date">Bandung, {{ now()->translatedFormat('d F Y') }}</div>
        <div class="sig-grid">
            <div>
                <div class="sig-role">Driver / Pihak Terkait,</div>
                <div class="sig-name">{{ $accident->user?->name ?? '____________________' }}</div>
                <div class="sig-sub">{{ $accident->user?->identity_number ?? 'Mitra Driver' }}</div>
            </div>
            <div>
                <div class="sig-role">Mengetahui, {{ $organization }}</div>
                <div class="sig-name">{{ $accident->handler?->name ?? $directorName }}</div>
                <div class="sig-sub">Tim Operasional / Manajemen Kasuistis</div>
            </div>
        </div>
    </div>
</body>
</html>
