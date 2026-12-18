<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca berkas .xlsx / .csv tanpa pustaka tambahan (hanya butuh ekstensi zip + simplexml bawaan PHP).
 * Hasil: [nomorBaris => [indeksKolom(0-based) => teks]]; baris kosong dilewati.
 */
class PembacaSpreadsheet
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_PKG = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const MAKS_UKURAN_XML = 30 * 1024 * 1024;   // pengaman terhadap berkas "zip bomb"

    public static function baca(string $path, string $ekstensi): array
    {
        return match (strtolower($ekstensi)) {
            'csv'   => self::bacaCsv($path),
            'xlsx'  => self::bacaXlsx($path),
            default => throw new RuntimeException('Format berkas tidak didukung. Gunakan .xlsx atau .csv.'),
        };
    }

    // ---------------------------------------------------------------- CSV

    private static function bacaCsv(string $path): array
    {
        $isi = file_get_contents($path);
        if ($isi === false) {
            throw new RuntimeException('Berkas tidak dapat dibaca.');
        }
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);                       // buang BOM
        if (! mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }

        $barisPertama = strtok($isi, "\r\n") ?: '';
        $pemisah = ';';
        $maks = -1;
        foreach ([';', ',', "\t"] as $kandidat) {                                // Excel Indonesia memakai ';'
            $n = substr_count($barisPertama, $kandidat);
            if ($n > $maks) { $maks = $n; $pemisah = $kandidat; }
        }

        $h = fopen('php://temp', 'r+');
        fwrite($h, $isi);
        rewind($h);

        $hasil = [];
        $nomor = 0;
        while (($kolom = fgetcsv($h, 0, $pemisah, '"', '\\')) !== false) {
            $nomor++;
            $kolom = array_map(fn ($v) => trim((string) $v), $kolom);
            if (count(array_filter($kolom, fn ($v) => $v !== '')) === 0) {
                continue;
            }
            $hasil[$nomor] = array_values($kolom);
        }
        fclose($h);

        return $hasil;
    }

    // --------------------------------------------------------------- XLSX

    private static function bacaXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas bukan file Excel (.xlsx) yang valid. Simpan ulang dari Excel sebagai "Excel Workbook (*.xlsx)".');
        }

        try {
            $workbook = self::xml($zip, 'xl/workbook.xml');
            if ($workbook === null) {
                throw new RuntimeException('Berkas bukan file Excel (.xlsx) yang valid. Simpan ulang dari Excel sebagai "Excel Workbook (*.xlsx)".');
            }

            $lembar = self::pathLembarPertama($zip, $workbook);
            $sheet = self::xml($zip, $lembar);
            if ($sheet === null) {
                throw new RuntimeException('Lembar pertama pada berkas Excel tidak dapat dibaca.');
            }

            $bersama = self::stringBersama($zip);

            $sheet->registerXPathNamespace('m', self::NS);
            $hasil = [];
            $otomatis = 0;

            foreach ($sheet->xpath('//m:sheetData/m:row') ?: [] as $row) {
                $otomatis++;
                $nomor = (int) self::atribut($row, 'r') ?: $otomatis;
                $otomatis = $nomor;
                $sel = [];

                foreach ($row->children(self::NS)->c as $c) {
                    $ref = self::atribut($c, 'r');
                    $indeks = $ref !== '' ? self::indeksKolom($ref) : count($sel);
                    $sel[$indeks] = self::nilaiSel($c, $bersama);
                }

                if (count(array_filter($sel, fn ($v) => $v !== '')) === 0) {
                    continue;
                }

                ksort($sel);
                $hasil[$nomor] = $sel;
            }

            return $hasil;
        } finally {
            $zip->close();
        }
    }

    /** Ambil atribut tanpa namespace. ($el['x'] tidak andal pada elemen hasil children(ns).) */
    private static function atribut(SimpleXMLElement $el, string $nama): string
    {
        return (string) ($el->attributes()[$nama] ?? '');
    }

    private static function xml(ZipArchive $zip, string $nama): ?SimpleXMLElement
    {
        $stat = $zip->statName($nama);
        if ($stat === false) {
            return null;
        }
        if (($stat['size'] ?? 0) > self::MAKS_UKURAN_XML) {
            throw new RuntimeException('Berkas Excel terlalu besar untuk diproses.');
        }
        $isi = $zip->getFromName($nama);
        if ($isi === false || $isi === '') {
            return null;
        }

        $sebelum = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($isi, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);

        return $xml === false ? null : $xml;   // jangan pakai truthiness: elemen berprefiks dianggap "kosong"
    }

    private static function pathLembarPertama(ZipArchive $zip, SimpleXMLElement $workbook): string
    {
        $workbook->registerXPathNamespace('m', self::NS);
        $workbook->registerXPathNamespace('r', self::NS_REL);
        $sheets = $workbook->xpath('//m:sheets/m:sheet');
        $rid = $sheets ? (string) $sheets[0]->attributes(self::NS_REL)['id'] : '';

        if ($rid !== '' && ($rels = self::xml($zip, 'xl/_rels/workbook.xml.rels')) !== null) {
            $rels->registerXPathNamespace('p', self::NS_PKG);
            foreach ($rels->xpath('//p:Relationship') ?: [] as $rel) {
                if ((string) $rel['Id'] === $rid) {
                    $target = (string) $rel['Target'];

                    return str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /** @return array<int,string> */
    private static function stringBersama(ZipArchive $zip): array
    {
        $xml = self::xml($zip, 'xl/sharedStrings.xml');
        if ($xml === null) {
            return [];
        }
        $xml->registerXPathNamespace('m', self::NS);

        $hasil = [];
        foreach ($xml->xpath('//m:si') ?: [] as $si) {
            $si->registerXPathNamespace('m', self::NS);
            $hasil[] = self::gabungTeks($si->xpath('.//m:t[not(ancestor::m:rPh)]') ?: []);
        }

        return $hasil;
    }

    private static function gabungTeks(array $node): string
    {
        return implode('', array_map(fn ($t) => (string) $t, $node));
    }

    private static function nilaiSel(SimpleXMLElement $c, array $bersama): string
    {
        $tipe = self::atribut($c, 't');
        $v = (string) $c->v;

        switch ($tipe) {
            case 's':
                return trim($bersama[(int) $v] ?? '');
            case 'inlineStr':
                $c->registerXPathNamespace('m', self::NS);

                return trim(self::gabungTeks($c->xpath('.//m:is//m:t') ?: []));
            case 'str':
                return trim($v);
            case 'b':
                return $v === '1' ? 'TRUE' : 'FALSE';
            case 'e':
                return '';
            default:
                return self::angka($v);
        }
    }

    /** Angka dari Excel ditulis apa adanya (tanpa notasi ilmiah), mis. 2417020027 atau 2024. */
    private static function angka(string $v): string
    {
        $v = trim($v);
        if ($v === '' || ! is_numeric($v)) {
            return $v;
        }
        $f = (float) $v;
        if (floor($f) === $f && abs($f) < 1e15) {
            return (string) (int) $f;
        }

        return rtrim(rtrim(number_format($f, 10, '.', ''), '0'), '.');
    }

    /** "AB12" => 27 (0-based). */
    private static function indeksKolom(string $ref): int
    {
        preg_match('/^([A-Za-z]+)/', $ref, $m);
        $huruf = strtoupper($m[1] ?? 'A');
        $n = 0;
        for ($i = 0, $len = strlen($huruf); $i < $len; $i++) {
            $n = $n * 26 + (ord($huruf[$i]) - 64);
        }

        return $n - 1;
    }
}
