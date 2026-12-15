<?php
/**
 * Mengganti kata "magang" pada TEKS TAMPILAN menjadi "Kerja Praktik".
 * Tidak menyentuh nama tabel/kolom/class/route/variabel (periode_magang, PenempatanMagang, dst.),
 * email demo (@magang.test), maupun nilai internal 'Nilai Magang'.
 *
 * Pakai (dari folder proyek):
 *   php ganti-kerja-praktik.php --cek     # hanya menampilkan apa yang akan berubah
 *   php ganti-kerja-praktik.php           # menerapkan perubahan (backup .bak-magang dibuat)
 */
$dry = in_array('--cek', $argv ?? [], true);
$root = getcwd();
if (! is_dir("$root/app") || ! is_dir("$root/resources/views")) {
    fwrite(STDERR, "Jalankan dari folder proyek Laravel (yang berisi app/ dan resources/).\n");
    exit(1);
}

$dirs = ['resources/views', 'app/Http/Controllers', 'database/seeders'];
$re = '/(?<![\w\-\/.@$\\\\])(?<!->)(magang|Magang|MAGANG)(?![\w\-\/])/u';
$map = ['magang' => 'kerja praktik', 'Magang' => 'Kerja Praktik', 'MAGANG' => 'KERJA PRAKTIK'];
$LINDUNG = "'Nilai Magang'";
$TANDA = '@@NILAI_MAGANG_INTERNAL@@';

$total = 0; $berkas = 0;
foreach ($dirs as $d) {
    if (! is_dir("$root/$d")) continue;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$d", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.php')) continue;
        $isBlade = str_ends_with($f->getFilename(), '.blade.php');
        $baris = preg_split('/(\R)/', file_get_contents($f->getPathname()), -1, PREG_SPLIT_DELIM_CAPTURE);
        $ubah = 0; $out = '';
        foreach ($baris as $b) {
            $t = ltrim($b);
            $komentar = ! $isBlade && ($t !== '' && ($t[0] === '*' || str_starts_with($t, '//') || str_starts_with($t, '/*') || $t[0] === '#'));
            if ($komentar || stripos($b, 'magang') === false) { $out .= $b; continue; }
            $baru = str_replace($LINDUNG, $TANDA, $b);
            $baru = preg_replace_callback($re, fn ($m) => $map[$m[1]], $baru, -1, $n);
            $baru = str_replace($TANDA, $LINDUNG, $baru);
            if ($n > 0) {
                $ubah += $n;
                if ($dry) echo '  - ' . trim($b) . "\n  + " . trim($baru) . "\n";
            }
            $out .= $baru;
        }
        if ($ubah > 0) {
            $berkas++; $total += $ubah;
            $rel = str_replace($root . DIRECTORY_SEPARATOR, '', $f->getPathname());
            echo "$rel: $ubah penggantian\n";
            if (! $dry) {
                copy($f->getPathname(), $f->getPathname() . '.bak-magang');
                file_put_contents($f->getPathname(), $out);
            }
        }
    }
}

// Nama file CSV rekap
$rekap = "$root/app/Http/Controllers/Admin/RekapController.php";
if (is_file($rekap) && ! $dry) {
    $s = file_get_contents($rekap);
    $s2 = str_replace("'rekapitulasi-magang-'", "'rekapitulasi-kerja-praktik-'", $s);
    if ($s2 !== $s) { file_put_contents($rekap, $s2); echo "RekapController: nama file CSV diganti\n"; }
}

echo "\n" . ($dry ? '[CEK] ' : '') . "$total penggantian di $berkas berkas.\n";
if (! $dry) echo "Backup: *.bak-magang (hapus setelah yakin). Lalu jalankan: php artisan view:clear\n";
