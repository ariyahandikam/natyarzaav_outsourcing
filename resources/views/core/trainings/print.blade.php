<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Hadir {{ $training->code }} — {{ $training->title }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-nav-mark-dark.png') }}">
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 18mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: "Calibri", "Segoe UI", Arial, sans-serif;
            color: #111827;
            line-height: 1.45;
            font-size: 10.5pt;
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
        .btn-sec { background: #fff; color: #134e4a; }
        .sheet {
            max-width: 210mm;
            min-height: 265mm;
            margin: 0 auto;
            background: #fff;
            padding: 16mm 18mm;
            box-shadow: 0 6px 24px rgba(0, 0, 0, .08);
        }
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
            left: 0; right: 0; bottom: -6px;
            border-bottom: 1px solid #111827;
        }
        .letterhead-logo { height: 50px; width: auto; flex-shrink: 0; }
        .letterhead-text { flex: 1; text-align: center; padding-right: 36px; }
        .letterhead-org { font-size: 14.5pt; font-weight: 700; text-transform: uppercase; margin: 0; }
        .letterhead-sub { font-size: 8.8pt; color: #374151; margin: 2px 0 0; }
        .doc-title { text-align: center; margin: 16px 0; }
        .doc-title h2 { font-size: 12.5pt; font-weight: 700; text-transform: uppercase; margin: 0 0 2px; text-decoration: underline; }
        .doc-title p { font-size: 10pt; margin: 0; color: #374151; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 10pt; }
        .meta-table td { padding: 2px 4px; vertical-align: top; }
        .meta-table td.lbl { width: 150px; font-weight: 600; }
        .meta-table td.sep { width: 12px; }
        table.att-table { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        table.att-table th, table.att-table td {
            border: 1px solid #374151;
            padding: 6px 8px;
            vertical-align: middle;
        }
        table.att-table th {
            background: #f3f4f6;
            font-weight: 700;
            text-align: center;
        }
        .summary-line {
            margin-top: 10px;
            font-size: 9.5pt;
            color: #374151;
        }
        .sig-block {
            margin-top: 26px;
            display: flex;
            justify-content: flex-end;
        }
        .sig-box { width: 230px; text-align: center; }
        .sig-role { font-weight: 600; margin-bottom: 58px; }
        .sig-name { font-weight: 700; text-decoration: underline; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 0; min-height: auto; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>Daftar Hadir Bimtek &amp; Pembinaan</strong> — <span style="font-family:monospace;">{{ $training->code }}</span></div>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('trainings.show', $training) }}" class="btn btn-sec">&larr; Kembali</a>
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
            <h2>DAFTAR HADIR {{ strtoupper($training->categoryLabel()) }}</h2>
            <p>Kode Kegiatan: {{ $training->code }}</p>
        </div>

        <table class="meta-table">
            <tr>
                <td class="lbl">Nama Kegiatan</td>
                <td class="sep">:</td>
                <td><strong>{{ $training->title }}</strong></td>
            </tr>
            <tr>
                <td class="lbl">Hari / Tanggal</td>
                <td class="sep">:</td>
                <td>{{ $training->session_date->translatedFormat('l, d F Y') }} &middot; {{ $training->timeRangeLabel() }}</td>
            </tr>
            <tr>
                <td class="lbl">Lokasi</td>
                <td class="sep">:</td>
                <td>{{ $training->location }}</td>
            </tr>
            @if($training->instructor)
            <tr>
                <td class="lbl">Narasumber / Pembina</td>
                <td class="sep">:</td>
                <td>{{ $training->instructor }}</td>
            </tr>
            @endif
        </table>

        <table class="att-table">
            <thead>
                <tr>
                    <th style="width: 34px;">No</th>
                    <th>Nama Lengkap</th>
                    <th style="width: 115px;">No. Identitas</th>
                    <th style="width: 90px;">Status</th>
                    <th style="width: 78px;">Jam Hadir</th>
                    <th style="width: 110px;">Paraf / Ket.</th>
                </tr>
            </thead>
            <tbody>
                @forelse($training->attendances as $idx => $att)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $att->user?->name ?? '-' }}</strong>
                            <div style="font-size: 8.5pt; color: #4b5563;">{{ $att->user?->category?->name ?? '-' }}</div>
                        </td>
                        <td style="font-family: monospace; font-size: 8.5pt; text-align: center;">{{ $att->user?->identity_number ?? '-' }}</td>
                        <td style="text-align: center; font-weight: 600;">{{ $att->statusLabel() }}</td>
                        <td style="text-align: center;">{{ $att->checked_in_at ? $att->checked_in_at->format('H:i') : '-' }}</td>
                        <td style="font-size: 8.5pt;">{{ $att->notes ?? '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #6b7280;">Belum ada peserta terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="summary-line">
            <strong>Ringkasan:</strong>
            Total Peserta: {{ $training->attendances->count() }} &middot;
            Hadir: {{ $training->attendances->where('status', 'present')->count() }} &middot;
            Izin: {{ $training->attendances->where('status', 'excused')->count() }} &middot;
            Tidak Hadir: {{ $training->attendances->where('status', 'absent')->count() }}
        </div>

        <div class="sig-block">
            <div class="sig-box">
                <div>{{ $city }}, {{ $training->session_date->translatedFormat('d F Y') }}</div>
                <div class="sig-role">{{ $organization }}</div>
                <div class="sig-name">{{ $training->instructor ?: $signerName }}</div>
                <div style="font-size: 9.5pt; color: #4b5563;">{{ $training->instructor ? 'Pembina / Penanggung Jawab' : $signerTitle }}</div>
            </div>
        </div>
    </div>
</body>
</html>
