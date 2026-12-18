<?php

namespace App\Support;

/**
 * Validasi isi berkas impor akun. Tidak menyentuh database: data yang sudah ada diberikan lewat $konteks,
 * sehingga mudah diuji dan cepat (tanpa query per baris).
 */
class ImporAkun
{
    public const KOLOM = [
        'role', 'nama_lengkap', 'email', 'no_telepon', 'password',
        'nim', 'program_studi', 'angkatan', 'nidn_dosen_pa', 'nidn', 'bidang_keahlian',
    ];

    private const WAJIB = ['role', 'nama_lengkap', 'email'];
    private const ROLE = ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'kaprodi' => 'Kaprodi', 'admin' => 'Admin'];

    /**
     * @param array $mentah   keluaran PembacaSpreadsheet::baca() (baris pertama = judul kolom)
     * @param array $konteks  ['email'=>[...], 'nim'=>[...], 'nidn_dosen'=>[...], 'nidn_kaprodi'=>[...]]
     *                        masing-masing berupa daftar nilai yang SUDAH ADA di database
     * @return array{baris: array, galat_umum: array, jumlah_valid: int, jumlah_galat: int}
     */
    public static function periksa(array $mentah, array $konteks, ?int $tahunMaks = null): array
    {
        $tahunMaks ??= (int) date('Y') + 1;
        $ada = [];
        foreach (['email', 'nim', 'nidn_dosen', 'nidn_kaprodi'] as $k) {
            $ada[$k] = array_fill_keys(array_map('mb_strtolower', array_map('strval', $konteks[$k] ?? [])), true);
        }

        if ($mentah === []) {
            return self::hasil([], ['Berkas kosong. Isi data akun mulai dari baris kedua.']);
        }

        // ----- judul kolom -----
        $nomorJudul = array_key_first($mentah);
        $peta = [];
        foreach ($mentah[$nomorJudul] as $indeks => $judul) {
            $nama = preg_replace('/[^a-z0-9]+/', '_', mb_strtolower(trim((string) $judul)));
            $nama = trim($nama, '_');
            if (in_array($nama, self::KOLOM, true) && ! isset($peta[$nama])) {
                $peta[$nama] = $indeks;
            }
        }
        $hilang = array_values(array_diff(self::WAJIB, array_keys($peta)));
        if ($hilang) {
            return self::hasil([], ['Judul kolom wajib tidak ditemukan: ' . implode(', ', $hilang)
                . '. Gunakan templat yang disediakan dan jangan mengubah baris judul.']);
        }

        // ----- normalisasi semua baris -----
        $baris = [];
        foreach ($mentah as $nomor => $sel) {
            if ($nomor === $nomorJudul) {
                continue;
            }
            $d = [];
            foreach (self::KOLOM as $kolom) {
                $d[$kolom] = isset($peta[$kolom]) ? trim((string) ($sel[$peta[$kolom]] ?? '')) : '';
            }
            $d['role'] = self::ROLE[mb_strtolower($d['role'])] ?? $d['role'];
            $d['program_studi'] = Prodi::kanonik($d['program_studi']) ?? $d['program_studi'];   // "sistem informasi" => "Sistem Informasi"
            $d['email'] = mb_strtolower($d['email']);
            $baris[$nomor] = ['nomor' => $nomor, 'data' => $d, 'galat' => []];
        }

        if ($baris === []) {
            return self::hasil([], ['Tidak ada baris data akun. Isi data mulai dari baris kedua, tepat di bawah judul kolom.']);
        }

        // NIDN dosen yang ada di berkas ini juga boleh dijadikan dosen PA mahasiswa pada berkas yang sama
        $nidnDosenBerkas = [];
        foreach ($baris as $b) {
            if ($b['data']['role'] === 'Dosen' && $b['data']['nidn'] !== '') {
                $nidnDosenBerkas[mb_strtolower($b['data']['nidn'])] = true;
            }
        }

        // ----- validasi per baris -----
        $terlihat = ['email' => [], 'nim' => [], 'nidn_dosen' => [], 'nidn_kaprodi' => []];

        foreach ($baris as $nomor => &$b) {
            $d = $b['data'];
            $g = [];

            if (! in_array($d['role'], self::ROLE, true)) {
                $g[] = 'Role "' . $d['role'] . '" tidak dikenal (pilih: Mahasiswa, Dosen, Kaprodi, atau Admin).';
            }

            self::wajib($g, $d['nama_lengkap'], 'Nama lengkap', 100);

            if ($d['email'] === '') {
                $g[] = 'Email wajib diisi.';
            } elseif (! filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 100) {
                $g[] = 'Format email tidak valid.';
            } else {
                self::unik($g, 'email', $d['email'], 'Email', $ada, $terlihat, $nomor);
            }

            if (mb_strlen($d['no_telepon']) > 20) {
                $g[] = 'No. telepon maksimal 20 karakter.';
            }
            if ($d['password'] !== '' && (mb_strlen($d['password']) < 8 || mb_strlen($d['password']) > 100)) {
                $g[] = 'Password minimal 8 karakter (atau kosongkan agar dibuatkan otomatis).';
            }

            switch ($d['role']) {
                case 'Dosen':
                    self::wajib($g, $d['nidn'], 'NIDN', 20);
                    if ($d['nidn'] !== '' && mb_strlen($d['nidn']) <= 20) {
                        self::unik($g, 'nidn_dosen', $d['nidn'], 'NIDN', $ada, $terlihat, $nomor);
                    }
                    if (mb_strlen($d['bidang_keahlian']) > 100) {
                        $g[] = 'Bidang keahlian maksimal 100 karakter.';
                    }
                    break;

                case 'Kaprodi':
                    self::prodi($g, $d['program_studi']);
                    if ($d['nidn'] !== '') {
                        if (mb_strlen($d['nidn']) > 20) {
                            $g[] = 'NIDN maksimal 20 karakter.';
                        } else {
                            self::unik($g, 'nidn_kaprodi', $d['nidn'], 'NIDN Kaprodi', $ada, $terlihat, $nomor);
                        }
                    }
                    break;

                case 'Mahasiswa':
                    self::wajib($g, $d['nim'], 'NIM', 15);
                    if ($d['nim'] !== '' && mb_strlen($d['nim']) <= 15) {
                        self::unik($g, 'nim', $d['nim'], 'NIM', $ada, $terlihat, $nomor);
                    }
                    self::prodi($g, $d['program_studi']);

                    if ($d['angkatan'] === '' || ! ctype_digit($d['angkatan'])
                        || (int) $d['angkatan'] < 2000 || (int) $d['angkatan'] > $tahunMaks) {
                        $g[] = 'Angkatan harus berupa tahun antara 2000 dan ' . $tahunMaks . '.';
                    }

                    $nidnPa = mb_strtolower($d['nidn_dosen_pa']);
                    if ($nidnPa === '') {
                        $g[] = 'NIDN dosen PA wajib diisi.';
                    } elseif (! isset($ada['nidn_dosen'][$nidnPa]) && ! isset($nidnDosenBerkas[$nidnPa])) {
                        $g[] = 'Dosen PA dengan NIDN "' . $d['nidn_dosen_pa'] . '" tidak ditemukan (tambahkan baris Dosen-nya di berkas ini, atau buat akun dosen lebih dulu).';
                    }
                    break;
            }

            $b['galat'] = $g;
        }
        unset($b);

        return self::hasil($baris, []);
    }

    // ------------------------------------------------------------------

    private static function prodi(array &$g, string $nilai): void
    {
        if ($nilai === '') {
            $g[] = 'Program studi wajib diisi.';
        } elseif (! in_array($nilai, Prodi::DAFTAR, true)) {
            $g[] = 'Program studi "' . $nilai . '" tidak dikenal (pilih: ' . implode(' atau ', Prodi::DAFTAR) . ').';
        }
    }

    private static function wajib(array &$g, string $nilai, string $nama, int $maks): void
    {
        if ($nilai === '') {
            $g[] = "{$nama} wajib diisi.";
        } elseif (mb_strlen($nilai) > $maks) {
            $g[] = "{$nama} maksimal {$maks} karakter.";
        }
    }

    /** Cek duplikat terhadap database ($ada) dan terhadap baris lain di berkas ($terlihat). */
    private static function unik(array &$g, string $jenis, string $nilai, string $label, array $ada, array &$terlihat, int $nomor): void
    {
        $kunci = mb_strtolower($nilai);

        if (isset($ada[$jenis][$kunci])) {
            $g[] = "{$label} \"{$nilai}\" sudah terdaftar di sistem.";
        }
        if (isset($terlihat[$jenis][$kunci])) {
            $g[] = "{$label} \"{$nilai}\" sama dengan baris {$terlihat[$jenis][$kunci]} di berkas ini.";
        } else {
            $terlihat[$jenis][$kunci] = $nomor;
        }
    }

    private static function hasil(array $baris, array $galatUmum): array
    {
        $galat = count(array_filter($baris, fn ($b) => $b['galat']));

        return [
            'baris'        => array_values($baris),
            'galat_umum'   => $galatUmum,
            'jumlah_valid' => count($baris) - $galat,
            'jumlah_galat' => $galat + count($galatUmum),
        ];
    }
}
