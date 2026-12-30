<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tanda Terima Kelengkapan Kerja — {{ $user->name }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-nav-mark-dark.png') }}">
    <style>
        @page { size: A4 portrait; margin: 16mm 18mm; }
        * { box-sizing: border-box; }
        body {
            font-family: "Calibri", "Segoe UI", Arial, sans-serif;
            color: #111827;
            line-height: 1.5;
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
        .doc-title { text-align: center; margin: 18px 0 16px; }
        .doc-title h2 { font-size: 12.5pt; font-weight: 700; text-transform: uppercase; margin: 0 0 3px; text-decoration: underline; }
        .doc-title p { font-size: 9.8pt; margin: 0; color: #374151; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .info-table td { padding: 3px 4px; vertical-align: top; }
        .info-table td.lbl { width: 165px; }
        .info-table td.sep { width: 14px; }
        table.eq-table { width: 100%; border-collapse: collapse; font-size: 9.8pt; margin: 12px 0 16px; }
        table.eq-table th, table.eq-table td { border: 1px solid #374151; padding: 6px 8px; vertical-align: middle; }
        table.eq-table th { background: #f3f4f6; text-align: center; font-weight: 700; }
        .note-p { text-align: justify; font-size: 10pt; margin: 0 0 14px; }
        .sig-date { text-align: right; margin: 24px 0 14px; }
        .sig-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; text-align: center; }
        .sig-role { font-weight: 600; margin-bottom: 62px; }
        .sig-name { font-weight: 700; text-decoration: underline; }
        .sig-sub { font-size: 9.5pt; color: #4b5563; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 0; min-height: auto; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>Tanda Terima Kelengkapan Kerja</strong> — {{ $user->name }}</div>
        <div style="display:flex; gap:8px;">
            <a href="{{ auth()->user()->can('equipment.view') ? route('equipment.index') : route('profile.show') }}" class="btn btn-sec">&larr; Kembali</a>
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
            <h2>BERITA ACARA &amp; TANDA TERIMA KELENGKAPAN KERJA</h2>
            <p>Atribut Resmi &amp; Identitas Operasional {{ $organization }}</p>
        </div>

        <p class="note-p">Yang bertanda tangan di bawah ini menyatakan telah menerima / mencatat status kelengkapan atribut kerja dari <strong>{{ $organization }}</strong> atas nama:</p>

        <table class="info-table">
            <tr>
                <td class="lbl">Nama Lengkap</td>
                <td class="sep">:</td>
                <td><strong>{{ $user->name }}</strong></td>
            </tr>
            <tr>
                <td class="lbl">No. Identitas / ID Pegawai</td>
                <td class="sep">:</td>
                <td>{{ $user->identity_number ?? '-' }}</td>
            </tr>
            <tr>
                <td class="lbl">Kategori / Jabatan</td>
                <td class="sep">:</td>
                <td>{{ $user->category?->name ?? 'Driver / Mitra' }}</td>
            </tr>
            @if($user->profile?->route_info)
            <tr>
                <td class="lbl">Trayek / Unit Tugas</td>
                <td class="sep">:</td>
                <td>{{ $user->profile->route_info }}</td>
            </tr>
            @endif
            <tr>
                <td class="lbl">Nomor Telepon / HP</td>
                <td class="sep">:</td>
                <td>{{ $user->phone ?? '-' }}</td>
            </tr>
        </table>

        <table class="eq-table">
            <thead>
                <tr>
                    <th style="width: 34px;">No</th>
                    <th>Jenis Kelengkapan</th>
                    <th style="width: 110px;">Status</th>
                    <th style="width: 145px;">Detail (No. / Ukuran / Qty)</th>
                    <th style="width: 95px;">Tgl. Terima</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $idx => $item)
                    @php
                        $eq = $eqMap->get($item->id);
                        $details = [];
                        if ($eq?->item_number) $details[] = 'No: '.$eq->item_number;
                        if ($eq?->size) $details[] = 'Ukuran: '.$eq->size;
                        if ($eq && $eq->status === 'issued') $details[] = $eq->quantity.' pcs';
                        if ($eq?->expires_at) $details[] = 's/d '.$eq->expires_at->format('d/m/Y');
                    @endphp
                    <tr>
                        <td style="text-align:center;">{{ $idx + 1 }}</td>
                        <td><strong>{{ $item->name }}</strong></td>
                        <td style="text-align:center; font-weight:600;">{{ \App\Modules\Core\Models\EmployeeEquipment::statusLabel($eq?->status) }}</td>
                        <td style="font-size: 9pt;">{{ !empty($details) ? implode(' · ', $details) : '-' }}</td>
                        <td style="text-align:center;">{{ $eq?->issued_date?->format('d/m/Y') ?? '-' }}</td>
                        <td style="font-size: 9pt;">{{ $eq?->notes ?? '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="note-p">
            Penerima berkewajiban menjaga, merawat, dan menggunakan seluruh atribut resmi di atas sesuai standar operasional perusahaan, serta mengembalikannya kepada <strong>{{ $organization }}</strong> apabila masa tugas/kontrak berakhir.
        </p>

        <div class="sig-date">
            {{ $city }}, {{ now()->translatedFormat('d F Y') }}
        </div>

        <div class="sig-grid">
            <div>
                <div class="sig-role">Yang Menerima,</div>
                <div class="sig-name">{{ $user->name }}</div>
                <div class="sig-sub">{{ $user->category?->name ?? 'Mitra Driver' }}</div>
            </div>
            <div>
                <div class="sig-role">Yang Menyerahkan / {{ $organization }}</div>
                <div class="sig-name">{{ $signerName }}</div>
                <div class="sig-sub">{{ $signerTitle }}</div>
            </div>
        </div>
    </div>
</body>
</html>
