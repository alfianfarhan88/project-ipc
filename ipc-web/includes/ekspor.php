<?php
/*
 * Pembuat file Excel (.xlsx) tanpa library tambahan. ZIP dibuat sendiri di dalam kode, jadi tidak perlu mengaktifkan ekstensi apa pun.
 */

// Membuat isi file ZIP (tanpa kompresi) langsung di memori, jadi tidak butuh ekstensi zip di PHP.
function zip_buat(array $berkas) {
    $t = getdate();
    $dos_waktu = ($t['hours'] << 11) | ($t['minutes'] << 5) | intdiv($t['seconds'], 2);
    $dos_tanggal = (($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'];
    $isi = '';
    $pusat = '';
    $jumlah = 0;
    foreach ($berkas as $nama => $data) {
        $crc = crc32($data);
        $ukuran = strlen($data);
        $panjang_nama = strlen($nama);
        $letak = strlen($isi);
        $isi .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, $dos_waktu, $dos_tanggal, $crc, $ukuran, $ukuran, $panjang_nama, 0) . $nama . $data;
        $pusat .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, $dos_waktu, $dos_tanggal, $crc, $ukuran, $ukuran, $panjang_nama, 0, 0, 0, 0, 0, $letak) . $nama;
        $jumlah++;
    }
    return $isi . $pusat . pack('VvvvvVVv', 0x06054b50, 0, 0, $jumlah, $jumlah, strlen($pusat), strlen($isi), 0);
}

function xlsx_huruf($n) {          // 0 -> A, 25 -> Z, 26 -> AA
    $s = '';
    for ($n++; $n > 0; $n = intdiv($n - 1, 26)) { $s = chr(65 + ($n - 1) % 26) . $s; }
    return $s;
}

function xlsx_teks($s) {
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$s);
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function xlsx_sel($kol, $baris, $teks, $gaya = 0) {
    return '<c r="' . xlsx_huruf($kol) . $baris . '" t="inlineStr"' . ($gaya ? ' s="' . $gaya . '"' : '')
         . '><is><t xml:space="preserve">' . xlsx_teks($teks) . '</t></is></c>';
}

function xlsx_kirim($nama_file, $nama_sheet, array $kolom, array $baris) {
    $nama_sheet = mb_substr(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $nama_sheet), 0, 31);
    if (trim($nama_sheet) === '') $nama_sheet = 'Data';

    // Lebar kolom menyesuaikan isi (maksimal 50)
    $lebar = [];
    foreach ($kolom as $i => $k) { $lebar[$i] = mb_strlen($k); }
    foreach (array_slice($baris, 0, 500) as $b) {
        foreach ($b as $i => $v) { $lebar[$i] = max($lebar[$i] ?? 0, mb_strlen((string)$v)); }
    }
    $cols = '';
    foreach ($lebar as $i => $w) {
        $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . min(50, max(10, $w + 2)) . '" customWidth="1"/>';
    }

    $data = '<row r="1">';
    foreach ($kolom as $i => $k) { $data .= xlsx_sel($i, 1, $k, 1); }
    $data .= '</row>';
    foreach ($baris as $n => $b) {
        $r = $n + 2;
        $data .= '<row r="' . $r . '">';
        foreach ($b as $i => $v) { $data .= xlsx_sel($i, $r, $v); }
        $data .= '</row>';
    }

    $kepala = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    $bagian = [
        '[Content_Types].xml' => $kepala . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
        '_rels/.rels' => $kepala . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => $kepala . '<workbook xmlns="' . $ns . '" xmlns:r="' . $rel . '"><sheets>'
            . '<sheet name="' . xlsx_teks($nama_sheet) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => $kepala . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml' => $kepala . '<styleSheet xmlns="' . $ns . '">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        'xl/worksheets/sheet1.xml' => $kepala . '<worksheet xmlns="' . $ns . '">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>' . $cols . '</cols><sheetData>' . $data . '</sheetData></worksheet>',
    ];

    $zip = zip_buat($bagian);

    if (ob_get_length()) { ob_end_clean(); }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nama_file . '"');
    header('Content-Length: ' . strlen($zip));
    header('Cache-Control: no-store');
    echo $zip;
    exit;
}
