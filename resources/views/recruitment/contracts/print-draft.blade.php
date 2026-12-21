<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Perjanjian Kerja {{ $contract->contract_number }} — {{ $organization }}</title>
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
            line-height: 1.5;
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
            margin: 0 auto;
            background: #fff;
            padding: 18mm 20mm;
            box-shadow: 0 6px 24px rgba(0, 0, 0, .08);
        }

        /* Kop Surat Resmi */
        .letterhead {
            display: flex;
            align-items: center;
            gap: 16px;
            padding-bottom: 10px;
            border-bottom: 3px solid #111827;
            position: relative;
            margin-bottom: 18px;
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
            font-size: 9.5pt;
            color: #374151;
            margin: 2px 0 0;
        }

        /* Judul Surat */
        .doc-title {
            text-align: center;
            margin: 18px 0 16px;
        }
        .doc-title h2 {
            font-size: 12pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0;
            line-height: 1.35;
        }
        .doc-title .doc-subtitle {
            font-size: 11.5pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 1px 0 3px;
        }
        .doc-title .doc-number {
            font-size: 10.5pt;
            margin: 0;
        }

        p {
            margin: 0 0 10px;
            text-align: justify;
        }

        /* Blok Pihak Pertama & Kedua */
        .party-block {
            margin: 12px 0 14px;
        }
        .party-heading {
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        table.party-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.party-table td {
            padding: 1.5px 0;
            vertical-align: top;
        }
        table.party-table td.lbl {
            width: 195px;
        }
        table.party-table td.sep {
            width: 14px;
            text-align: center;
        }
        table.party-table td.val {
            white-space: pre-line;
        }

        /* Pasal-Pasal */
        .pasal-block {
            margin: 14px 0;
            page-break-inside: avoid;
        }
        .pasal-heading {
            text-align: center;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 6px;
            line-height: 1.35;
        }
        ol.pasal-list {
            margin: 4px 0 0;
            padding-left: 22px;
        }
        ol.pasal-list li {
            margin-bottom: 4px;
            text-align: justify;
            padding-left: 4px;
        }
        .pasal-para {
            text-align: justify;
            text-indent: 28px;
            margin: 4px 0;
        }

        /* Penutup & Tanda Tangan */
        .closing-note {
            margin: 14px 0 24px;
            text-align: left;
        }
        .sign-section {
            page-break-inside: avoid;
            margin-top: 24px;
        }
        .sign-place-date {
            text-align: center;
            margin-bottom: 22px;
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            gap: 24px;
        }
        .sig-box {
            width: 45%;
            text-align: center;
        }
        .sig-role {
            font-weight: 700;
            text-transform: uppercase;
        }
        .sig-space {
            height: 76px;
        }
        .sig-name {
            font-weight: 700;
            text-transform: uppercase;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .sheet {
                box-shadow: none;
                padding: 0;
                max-width: none;
            }
            .toolbar {
                display: none;
            }
        }
    </style>
</head>
<body>
@php
    $nik = $contract->application?->nik ?? $contract->user?->profile?->nik ?? '-';
    $birthPlace = $contract->application?->birth_place ?? $contract->user?->profile?->birth_place;
    $birthDate = $contract->application?->birth_date ?? $contract->user?->profile?->birth_date;
    $ttl = trim(($birthPlace ? $birthPlace . ', ' : '') . ($birthDate ? $birthDate->translatedFormat('d F Y') : ''));
    if ($ttl === '') {
        $ttl = '-';
    }
    $address = $contract->user?->profile?->address ?? $contract->application?->address ?? '-';
    $phone = $contract->user?->phone ?? $contract->application?->phone ?? '-';

    // Parse terms_snapshot menjadi blok-blok Pasal rapi (mendukung template bawaan maupun custom Admin)
    $rawTerms = str_replace(["\r\n", "\r"], "\n", trim((string) $contract->terms_snapshot));
    $blocks = preg_split('/\n{2,}/', $rawTerms) ?: [];
@endphp

    <div class="toolbar">
        <a href="{{ route('recruitment.contracts.show', $contract) }}" class="btn btn-sec">&larr; Kembali ke Detail Kontrak</a>
        <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF (A4)</button>
    </div>

    <div class="sheet">
        {{-- Kop Surat Resmi PT. Natyarza Artha Vardhana --}}
        <div class="letterhead">
            <img src="{{ asset('images/logo-nav-dark.png') }}" alt="{{ $organization }}" class="letterhead-logo">
            <div class="letterhead-text">
                <div class="letterhead-org">{{ $organization }}</div>
                <div class="letterhead-sub">{{ $orgAddress }}, {{ $orgCity }}</div>
            </div>
        </div>

        {{-- Judul & Nomor Surat --}}
        <div class="doc-title">
            <h2>SURAT PERJANJIAN KERJA</h2>
            <div class="doc-subtitle">{{ strtoupper($contract->contract_type ?: 'PERJANJIAN KERJA WAKTU TERTENTU (PKWT)') }}</div>
            <div class="doc-number">Nomor: {{ $contract->contract_number }}</div>
        </div>

        <p>
            Pada hari ini, {{ $contract->effective_from->translatedFormat('l') }}, tanggal {{ $contract->effective_from->translatedFormat('d F Y') }},
            telah dibuat dan disepakati Perjanjian Kerja antara:
        </p>

        {{-- PIHAK PERTAMA --}}
        <div class="party-block">
            <div class="party-heading">PIHAK PERTAMA (PERUSAHAAN)</div>
            <table class="party-table">
                <tr>
                    <td class="lbl">Nama Perusahaan</td>
                    <td class="sep">:</td>
                    <td class="val">{{ $organization }}</td>
                </tr>
                <tr>
                    <td class="lbl">Alamat</td>
                    <td class="sep">:</td>
                    <td class="val">{{ $orgAddress }}</td>
                </tr>
                <tr>
                    <td class="lbl">Nama Penanggung Jawab</td>
                    <td class="sep">:</td>
                    <td class="val">{{ $signatoryName }}</td>
                </tr>
                <tr>
                    <td class="lbl">Jabatan</td>
                    <td class="sep">:</td>
                    <td class="val">{{ $signatoryTitle }}</td>
                </tr>
            </table>
            <p style="margin-bottom: 0;">Dalam hal ini bertindak untuk dan atas nama perusahaan, selanjutnya disebut <strong>PIHAK PERTAMA</strong>.</p>
        </div>

        {{-- PIHAK KEDUA --}}
        <div class="party-block">
            <div class="party-heading">PIHAK KEDUA (PEKERJA)</div>
            <table class="party-table">
                <tr>
                    <td class="lbl">Nama Lengkap</td>
                    <td class="sep">:</td>
                    <td class="val">{{ $contract->user?->name }}</td>
                </tr>
                <tr>
                    <td class="lbl">NIK</td>
                    <td class="sep">:</td>
                    <td class="val">{{ $nik }}</td>
                </tr>
                <tr>
                    <td class="lbl">Tempat/Tanggal Lahir</td>
                    <td class="sep">:</td>
                    <td class="val">{{ $ttl }}</td>
                </tr>
                <tr>
                    <td class="lbl">Alamat</td>
                    <td class="sep">:</td>
                    <td class="val">{{ $address }}</td>
                </tr>
                <tr>
                    <td class="lbl">Nomor Telepon</td>
                    <td class="sep">:</td>
                    <td class="val">{{ $phone }}</td>
                </tr>
            </table>
            <p style="margin-bottom: 0;">Selanjutnya disebut <strong>PIHAK KEDUA</strong>.</p>
        </div>

        <p style="margin-top: 12px;">Kedua belah pihak sepakat untuk mengadakan perjanjian kerja dengan ketentuan sebagai berikut:</p>

        {{-- PASAL 1 s/d PASAL 8 --}}
        @foreach($blocks as $block)
            @php
                $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn ($l) => $l !== ''));
                if (empty($lines)) continue;

                $headingLines = [];
                $bodyLines = [];

                if (preg_match('/^PASAL\s+\d+/i', $lines[0])) {
                    $headingLines[] = $lines[0];
                    $startIdx = 1;
                    // Jika baris kedua adalah subjudul huruf kapital (mis. JANGKA WAKTU PERJANJIAN) dan bukan item bernomor
                    if (isset($lines[1]) && ! preg_match('/^\d+\.\s+/', $lines[1]) && mb_strtoupper($lines[1]) === $lines[1]) {
                        $headingLines[] = $lines[1];
                        $startIdx = 2;
                    }
                    $bodyLines = array_slice($lines, $startIdx);
                } else {
                    $bodyLines = $lines;
                }

                $listItems = [];
                $paragraphs = [];
                foreach ($bodyLines as $bl) {
                    if (preg_match('/^\d+\.\s+(.*)$/', $bl, $m)) {
                        $listItems[] = $m[1];
                    } else {
                        $paragraphs[] = $bl;
                    }
                }
            @endphp

            <div class="pasal-block">
                @if(! empty($headingLines))
                    <div class="pasal-heading">
                        @foreach($headingLines as $hl)
                            <div>{{ $hl }}</div>
                        @endforeach
                    </div>
                @endif

                @if(! empty($listItems))
                    <ol class="pasal-list">
                        @foreach($listItems as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ol>
                @endif

                @foreach($paragraphs as $para)
                    <p class="pasal-para">{{ $para }}</p>
                @endforeach
            </div>
        @endforeach

        <p class="closing-note">Demikian surat perjanjian kerja ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

        <div class="sign-section">
            <div class="sign-place-date">{{ $orgCity }}, {{ $contract->effective_from->translatedFormat('d F Y') }}</div>
            <div class="signatures">
                <div class="sig-box">
                    <div class="sig-role">PIHAK PERTAMA</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ strtoupper($signatoryName) }}</div>
                </div>
                <div class="sig-box">
                    <div class="sig-role">PIHAK KEDUA</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ strtoupper($contract->user?->name) }}</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
