@php
    $levelRoman = match ($warning->level) {
        1 => 'I (PERTAMA)',
        2 => 'II (KEDUA)',
        3 => 'III (KETIGA / TERAKHIR)',
        default => (string) $warning->level,
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Peringatan {{ $warning->levelLabel() }} — {{ $warning->warning_number }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-nav-mark-dark.png') }}">
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 20mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Calibri", "Segoe UI", Arial, sans-serif;
            color: #111827;
            line-height: 1.55;
            font-size: 11pt;
            margin: 0;
            padding: 20px;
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
        .btn-sec {
            background: #fff;
            color: #134e4a;
        }
        .sheet {
            max-width: 210mm;
            min-height: 265mm;
            margin: 0 auto;
            background: #fff;
            padding: 18mm 20mm;
            box-shadow: 0 6px 24px rgba(0, 0, 0, .08);
        }

        /* Kop Surat Resmi PT. Natyarza Artha Vardhana */
        .letterhead {
            display: flex;
            align-items: center;
            gap: 16px;
            padding-bottom: 10px;
            border-bottom: 3px solid #111827;
            position: relative;
            margin-bottom: 20px;
        }
        .letterhead::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: -6px;
            border-bottom: 1px solid #111827;
        }
        .letterhead-logo {
            height: 54px;
            width: auto;
            flex-shrink: 0;
        }
        .letterhead-text {
            flex: 1;
            text-align: center;
            padding-right: 40px;
        }
        .letterhead-org {
            font-size: 15pt;
            font-weight: 700;
            letter-spacing: .6px;
            text-transform: uppercase;
            margin: 0;
            color: #111827;
        }
        .letterhead-sub {
            font-size: 9pt;
            color: #374151;
            margin: 2px 0 0;
            line-height: 1.35;
        }

        /* Judul Surat */
        .doc-title {
            text-align: center;
            margin: 22px 0 20px;
        }
        .doc-title h2 {
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .4px;
            text-decoration: underline;
            margin: 0 0 4px;
        }
        .doc-title .doc-number {
            font-size: 10.5pt;
            margin: 0;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 16px;
        }
        .info-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .info-table td.lbl {
            width: 170px;
        }
        .info-table td.sep {
            width: 14px;
        }
        .body-p {
            text-align: justify;
            margin: 0 0 12px;
        }
        .violation-box {
            border: 1px solid #d1d5db;
            background: #f9fafb;
            padding: 12px 14px;
            margin: 12px 0 16px;
            border-radius: 4px;
        }
        .violation-box-title {
            font-weight: 700;
            margin-bottom: 6px;
        }
        .violation-desc {
            white-space: pre-line;
            text-align: justify;
        }

        .sig-date {
            text-align: right;
            margin: 28px 0 18px;
        }
        .sig-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-top: 8px;
            text-align: center;
        }
        .sig-role {
            font-weight: 600;
            margin-bottom: 64px;
        }
        .sig-name {
            font-weight: 700;
            text-decoration: underline;
        }
        .sig-sub {
            font-size: 9.5pt;
            color: #4b5563;
        }
        .revoked-stamp {
            margin-top: 18px;
            padding: 8px 12px;
            border: 1px dashed #b91c1c;
            color: #991b1b;
            font-size: 9.5pt;
            text-align: center;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                box-shadow: none;
                padding: 0;
                min-height: auto;
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>{{ $warning->levelFullLabel() }}</strong> — <span style="font-family: monospace;">{{ $warning->warning_number }}</span>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="{{ auth()->user()->can('warnings.view') ? route('warnings.show', $warning) : route('warnings.mine') }}" class="btn btn-sec">&larr; Kembali</a>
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
            <h2>SURAT PERINGATAN {{ $levelRoman }}</h2>
            <p class="doc-number">Nomor: {{ $warning->warning_number }}</p>
        </div>

        <p class="body-p">Surat Peringatan ini diberikan oleh <strong>{{ $organization }}</strong> kepada:</p>

        <table class="info-table">
            <tr>
                <td class="lbl">Nama Lengkap</td>
                <td class="sep">:</td>
                <td><strong>{{ $warning->user?->name ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="lbl">No. Identitas / ID Pegawai</td>
                <td class="sep">:</td>
                <td>{{ $warning->user?->identity_number ?? '-' }}</td>
            </tr>
            <tr>
                <td class="lbl">Jabatan / Kategori</td>
                <td class="sep">:</td>
                <td>{{ $warning->user?->category?->name ?? 'Pegawai / Mitra' }}</td>
            </tr>
            @if($warning->user?->profile?->route_info)
            <tr>
                <td class="lbl">Trayek / Unit Tugas</td>
                <td class="sep">:</td>
                <td>{{ $warning->user->profile->route_info }}</td>
            </tr>
            @endif
            <tr>
                <td class="lbl">Nomor Telepon / HP</td>
                <td class="sep">:</td>
                <td>{{ $warning->user?->phone ?? '-' }}</td>
            </tr>
        </table>

        <p class="body-p">
            Sehubungan dengan pelanggaran peraturan perusahaan dan/atau disiplin kerja yang dilakukan oleh Saudara/i
            @if($warning->incident_date)
                pada tanggal <strong>{{ $warning->incident_date->translatedFormat('d F Y') }}</strong>
            @endif
            dalam kategori <strong>{{ $warning->categoryLabel() }}</strong>, dengan rincian sebagai berikut:
        </p>

        <div class="violation-box">
            <div class="violation-box-title">Perihal: {{ $warning->subject }}</div>
            <div class="violation-desc">{{ $warning->description }}</div>
        </div>

        <p class="body-p">{{ $warning->consequenceText() }}</p>

        <p class="body-p">
            Surat Peringatan ini berlaku terhitung sejak tanggal <strong>{{ $warning->issued_date->translatedFormat('d F Y') }}</strong>
            sampai dengan tanggal <strong>{{ $warning->valid_until->translatedFormat('d F Y') }}</strong>.
            Demikian Surat Peringatan ini dibuat untuk menjadi perhatian dan dilaksanakan sebagaimana mestinya.
        </p>

        @if($warning->isRevoked())
            <div class="revoked-stamp">
                <strong>CATATAN:</strong> Surat Peringatan ini telah <strong>DICABUT</strong> pada {{ $warning->revoked_at?->translatedFormat('d F Y') }} ({{ $warning->revoke_reason }}).
            </div>
        @endif

        <div class="sig-date">
            {{ $city }}, {{ $warning->issued_date->translatedFormat('d F Y') }}
        </div>

        <div class="sig-grid">
            <div>
                <div class="sig-role">Penerima Surat Peringatan,</div>
                <div class="sig-name">{{ $warning->user?->name ?? '........................' }}</div>
                <div class="sig-sub">{{ $warning->user?->category?->name ?? 'Pegawai / Mitra' }}</div>
            </div>
            <div>
                <div class="sig-role">{{ $organization }}</div>
                <div class="sig-name">{{ $signerName }}</div>
                <div class="sig-sub">{{ $signerTitle }}</div>
            </div>
        </div>
    </div>
</body>
</html>
