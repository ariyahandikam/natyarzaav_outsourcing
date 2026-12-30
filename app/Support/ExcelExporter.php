<?php

namespace App\Support;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

/**
 * Generator file Microsoft Excel (.xlsx / OpenXML) native tanpa dependensi eksternal.
 * Menghasilkan workbook terformat rapi: judul, header berwarna teal, freeze pane,
 * auto-filter, zebra striping, lebar kolom otomatis, dan proteksi tipe string agar
 * nomor HP / NIK / KPJ / BPJS tidak rusak menjadi notasi ilmiah di Excel.
 */
class ExcelExporter
{
    public const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /**
     * @param  string  $filename  Nama file (otomatis dipastikan berekstensi .xlsx)
     * @param  string  $sheetName  Nama worksheet (maks. 31 karakter)
     * @param  string  $title  Judul laporan di baris 1
     * @param  list<string>  $headers  Label kolom header
     * @param  iterable<int, list<mixed>>  $rows  Data baris (int/float otomatis numerik, string tetap teks)
     * @param  string|null  $subtitle  Subjudul opsional di baris 2
     */
    public static function download(
        string $filename,
        string $sheetName,
        string $title,
        array $headers,
        iterable $rows,
        ?string $subtitle = null
    ): Response {
        if (! str_ends_with(strtolower($filename), '.xlsx')) {
            $filename = preg_replace('/\.csv$/i', '', $filename).'.xlsx';
        }

        $rowsList = [];
        foreach ($rows as $row) {
            $rowsList[] = array_values($row);
        }

        $binary = self::buildXlsxBinary($sheetName, $title, $headers, $rowsList, $subtitle);

        return response($binary, 200, [
            'Content-Type' => self::XLSX_MIME,
            'Content-Disposition' => 'attachment; filename="'.addslashes($filename).'"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, private, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    public static function buildXlsxBinary(
        string $sheetName,
        string $title,
        array $headers,
        array $rows,
        ?string $subtitle = null
    ): string {
        $safeSheetName = self::sanitizeSheetName($sheetName);
        $colCount = max(1, count($headers));
        $lastColLetter = self::columnLetter($colCount);

        $org = (string) SettingsRepository::get('organization_name', 'PT. Natyarza Artha Vardhana');
        $fullTitle = strtoupper($org).' — '.strtoupper($title);
        $fullSubtitle = $subtitle ?: ('Diekspor pada '.now()->translatedFormat('d F Y, H:i').' WIB · Total: '.count($rows).' baris');

        // Hitung lebar kolom otomatis
        $colWidths = [];
        for ($c = 0; $c < $colCount; $c++) {
            $colWidths[$c] = max(12, mb_strlen((string) ($headers[$c] ?? '')) + 4);
        }
        foreach ($rows as $row) {
            for ($c = 0; $c < $colCount; $c++) {
                $val = $row[$c] ?? '';
                $len = mb_strlen(is_numeric($val) && (is_int($val) || is_float($val))
                    ? number_format((float) $val, 0, ',', '.')
                    : (string) $val);
                if ($len + 3 > $colWidths[$c]) {
                    $colWidths[$c] = min(46, $len + 3);
                }
            }
        }

        // Bangun XML worksheet
        $colsXml = '<cols>';
        for ($c = 0; $c < $colCount; $c++) {
            $idx = $c + 1;
            $w = number_format((float) $colWidths[$c], 2, '.', '');
            $colsXml .= '<col min="'.$idx.'" max="'.$idx.'" width="'.$w.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetDataXml = '<sheetData>';

        // Baris 1: Judul Utama
        $sheetDataXml .= '<row r="1" ht="24" customHeight="1">'
            .self::inlineStrCell('A1', $fullTitle, 1)
            .'</row>';

        // Baris 2: Subjudul / Waktu Ekspor
        $sheetDataXml .= '<row r="2" ht="18" customHeight="1">'
            .self::inlineStrCell('A2', $fullSubtitle, 2)
            .'</row>';

        // Baris 3: Spacer
        $sheetDataXml .= '<row r="3" ht="8" customHeight="1"/>';

        // Baris 4: Header Kolom
        $sheetDataXml .= '<row r="4" ht="24" customHeight="1">';
        for ($c = 0; $c < $colCount; $c++) {
            $ref = self::columnLetter($c + 1).'4';
            $sheetDataXml .= self::inlineStrCell($ref, (string) ($headers[$c] ?? ''), 3);
        }
        $sheetDataXml .= '</row>';

        // Baris 5+: Data
        $rowNum = 5;
        foreach ($rows as $idx => $row) {
            $isZebra = ($idx % 2) === 1;
            $sheetDataXml .= '<row r="'.$rowNum.'">';
            for ($c = 0; $c < $colCount; $c++) {
                $ref = self::columnLetter($c + 1).$rowNum;
                $val = $row[$c] ?? '';

                if (is_int($val) || is_float($val)) {
                    $styleId = $isZebra ? 7 : 6;
                    $sheetDataXml .= '<c r="'.$ref.'" s="'.$styleId.'"><v>'.$val.'</v></c>';
                } else {
                    $styleId = $isZebra ? 5 : 4;
                    $sheetDataXml .= self::inlineStrCell($ref, (string) $val, $styleId);
                }
            }
            $sheetDataXml .= '</row>';
            $rowNum++;
        }

        $sheetDataXml .= '</sheetData>';

        $lastDataRow = max(4, $rowNum - 1);
        $mergeXml = $colCount > 1
            ? '<mergeCells count="2">'
                .'<mergeCell ref="A1:'.$lastColLetter.'1"/>'
                .'<mergeCell ref="A2:'.$lastColLetter.'2"/>'
                .'</mergeCells>'
            : '';

        $worksheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0">'
            .'<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="19"/>'
            .$colsXml
            .$sheetDataXml
            .'<autoFilter ref="A4:'.$lastColLetter.$lastDataRow.'"/>'
            .$mergeXml
            .'<pageSetup orientation="landscape" paperSize="9"/>'
            .'</worksheet>';

        $tmpFile = tempnam(sys_get_temp_dir(), 'nav_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal menginisialisasi arsip XLSX.');
            }

            $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
            $zip->addFromString('_rels/.rels', self::rootRelsXml());
            $zip->addFromString('xl/workbook.xml', self::workbookXml($safeSheetName));
            $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
            $zip->addFromString('xl/styles.xml', self::stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $worksheetXml);
            $zip->close();

            $bytes = file_get_contents($tmpFile);
            if ($bytes === false) {
                throw new RuntimeException('Gagal membaca hasil berkas Excel.');
            }

            return $bytes;
        } finally {
            @unlink($tmpFile);
        }
    }

    /**
     * Ekstrak XML worksheet pertama dari binary XLSX (berguna untuk verifikasi/pengujian).
     */
    public static function extractSheetXml(string $xlsxBinary): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'nav_xlsx_read_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk membaca XLSX.');
        }

        try {
            file_put_contents($tmpFile, $xlsxBinary);
            $zip = new ZipArchive();
            if ($zip->open($tmpFile) !== true) {
                throw new RuntimeException('Berkas XLSX tidak valid.');
            }
            $xml = (string) ($zip->getFromName('xl/worksheets/sheet1.xml') ?: '');
            $zip->close();

            return $xml;
        } finally {
            @unlink($tmpFile);
        }
    }

    private static function inlineStrCell(string $ref, string $text, int $styleId): string
    {
        $clean = self::escapeXml($text);

        return '<c r="'.$ref.'" t="inlineStr" s="'.$styleId.'"><is><t xml:space="preserve">'.$clean.'</t></is></c>';
    }

    private static function escapeXml(string $value): string
    {
        // Hapus karakter kontrol XML 1.0 yang tidak valid kecuali tab/LF/CR
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function sanitizeSheetName(string $name): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]\:]/', ' ', trim($name)) ?? 'Laporan';
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? 'Laporan');
        if ($clean === '') {
            $clean = 'Laporan';
        }

        return mb_substr($clean, 0, 31);
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::escapeXml($sheetName).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="4">'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><color rgb="FF134E4A"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="9.5"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF134E4A"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFCBD5E1"/></left>'
            .'<right style="thin"><color rgb="FFCBD5E1"/></right>'
            .'<top style="thin"><color rgb="FFCBD5E1"/></top>'
            .'<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8">'
            // 0: default
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: title
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 2: subtitle
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 3: table header (teal fill + white bold)
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 4: text cell
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 5: text cell zebra
            .'<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            // 6: integer cell (#,##0)
            .'<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 7: integer cell zebra (#,##0)
            .'<xf numFmtId="3" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}
