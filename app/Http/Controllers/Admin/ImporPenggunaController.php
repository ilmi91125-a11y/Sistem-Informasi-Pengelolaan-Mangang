<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Kaprodi;
use App\Models\Mahasiswa;
use App\Models\Pengguna;
use App\Support\ImporAkun;
use App\Support\PembacaSpreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Impor akun massal dari Excel (.xlsx) atau CSV.
 * Alur: unggah -> pratinjau (semua baris diperiksa) -> konfirmasi -> hasil (password awal dapat diunduh).
 * Semua-atau-tidak-sama-sekali: bila ada satu baris bermasalah, tidak ada akun yang dibuat.
 */
class ImporPenggunaController extends Controller
{
    private const MAKS_BARIS = 300;

    public function form()
    {
        return view('admin.pengguna.impor', ['maksBaris' => self::MAKS_BARIS]);
    }

    public function templat()
    {
        $path = resource_path('templat/templat-akun.xlsx');
        abort_unless(is_file($path), 404, 'Berkas templat tidak ditemukan.');

        return response()->download($path, 'templat-impor-akun.xlsx');
    }

    public function periksa(Request $request)
    {
        $request->validate([
            'berkas' => ['required', 'file', 'max:2048'],
        ], [
            'berkas.required' => 'Pilih berkas Excel (.xlsx) atau CSV terlebih dahulu.',
            'berkas.max'      => 'Ukuran berkas maksimal 2 MB.',
            'berkas.uploaded' => 'Berkas gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ]);

        $file = $request->file('berkas');
        $ekstensi = strtolower($file->getClientOriginalExtension());
        if (! in_array($ekstensi, ['xlsx', 'csv'], true)) {
            return back()->withErrors(['berkas' => 'Format berkas harus .xlsx atau .csv. Berkas .xls lama: buka di Excel lalu "Save As" .xlsx.']);
        }

        try {
            $mentah = PembacaSpreadsheet::baca($file->getRealPath(), $ekstensi);
        } catch (RuntimeException $e) {
            return back()->withErrors(['berkas' => $e->getMessage()]);
        }

        if (count($mentah) - 1 > self::MAKS_BARIS) {
            return back()->withErrors(['berkas' => 'Maksimal ' . self::MAKS_BARIS . ' baris data per berkas. Bagi menjadi beberapa berkas.']);
        }

        session(['impor' => ['nama_file' => $file->getClientOriginalName(), 'mentah' => $mentah]]);
        session()->forget('hasil_impor');

        return redirect()->route('admin.pengguna.impor.pratinjau');
    }

    public function pratinjau()
    {
        $sesi = session('impor');
        if (! $sesi) {
            return redirect()->route('admin.pengguna.impor')->with('galat', 'Unggah berkas terlebih dahulu.');
        }

        // Diperiksa ulang tiap dibuka, sehingga selalu sesuai kondisi database terkini
        $hasil = ImporAkun::periksa($sesi['mentah'], $this->konteks());

        return view('admin.pengguna.pratinjau', ['hasil' => $hasil, 'namaFile' => $sesi['nama_file']]);
    }

    public function simpan(Request $request)
    {
        $sesi = session('impor');
        if (! $sesi) {
            return redirect()->route('admin.pengguna.impor')->with('galat', 'Sesi impor sudah berakhir. Unggah berkas lagi.');
        }

        $hasil = ImporAkun::periksa($sesi['mentah'], $this->konteks());
        if ($hasil['jumlah_galat'] > 0 || $hasil['baris'] === []) {
            return redirect()->route('admin.pengguna.impor.pratinjau')
                ->with('galat', 'Masih ada baris bermasalah, tidak ada akun yang dibuat. Perbaiki berkasnya lalu unggah ulang.');
        }

        @set_time_limit(300);   // membuat banyak akun (hash password) dapat memakan waktu

        $keluaran = DB::transaction(fn () => $this->buat($hasil['baris']));

        session()->forget('impor');
        session(['hasil_impor' => $keluaran]);

        return redirect()->route('admin.pengguna.impor.hasil')
            ->with('sukses', count($keluaran) . ' akun berhasil dibuat.');
    }

    public function hasil()
    {
        $hasil = session('hasil_impor');
        if (! $hasil) {
            return redirect()->route('admin.pengguna.index');
        }

        return view('admin.pengguna.hasil', ['hasil' => $hasil]);
    }

    /** Unduh daftar akun beserta password awal (CSV, pemisah titik koma agar rapi di Excel Indonesia). */
    public function unduh()
    {
        $hasil = session('hasil_impor');
        abort_unless($hasil, 404, 'Tidak ada hasil impor untuk diunduh.');

        $bersih = fn ($v) => (is_string($v) && $v !== '' && str_contains('=+-@', $v[0])) ? "'" . $v : $v;   // cegah formula Excel

        return response()->streamDownload(function () use ($hasil, $bersih) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Baris Excel', 'Role', 'Nama', 'Email', 'Password Awal'], ';');
            foreach ($hasil as $r) {
                fputcsv($out, [$r['nomor'], $r['role'], $bersih($r['nama']), $r['email'], $bersih($r['password'])], ';');
            }
            fclose($out);
        }, 'akun-hasil-impor-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ------------------------------------------------------------------

    /** Data yang sudah ada di database (untuk deteksi duplikat dan dosen PA). */
    private function konteks(): array
    {
        return [
            'email'        => Pengguna::pluck('email')->all(),
            'nim'          => Mahasiswa::pluck('nim')->all(),
            'nidn_dosen'   => Dosen::pluck('nidn')->all(),
            'nidn_kaprodi' => Kaprodi::whereNotNull('nidn')->pluck('nidn')->all(),
        ];
    }

    /** Membuat akun. Urutan: Dosen, Kaprodi, Admin, Mahasiswa (agar dosen PA dari berkas yang sama sudah ada). */
    private function buat(array $baris): array
    {
        $peta = [];   // nidn (huruf kecil) => id_dosen
        foreach (Dosen::pluck('id_dosen', 'nidn') as $nidn => $id) {
            $peta[mb_strtolower((string) $nidn)] = $id;
        }

        $urutan = ['Dosen' => 1, 'Kaprodi' => 2, 'Admin' => 3, 'Mahasiswa' => 4];
        usort($baris, fn ($a, $b) => $urutan[$a['data']['role']] <=> $urutan[$b['data']['role']]);

        $keluaran = [];

        foreach ($baris as $b) {
            $d = $b['data'];
            $dibuat = $d['password'] === '';
            $password = $dibuat ? $this->buatPassword() : $d['password'];

            $user = Pengguna::create([
                'email'        => $d['email'],
                'password'     => $password,                // di-hash otomatis oleh model
                'nama_lengkap' => $d['nama_lengkap'],
                'no_telepon'   => $d['no_telepon'] !== '' ? $d['no_telepon'] : null,
                'role'         => $d['role'],
                'status_aktif' => true,
            ]);

            switch ($d['role']) {
                case 'Dosen':
                    $dosen = Dosen::create([
                        'id_pengguna'     => $user->id_pengguna,
                        'nidn'            => $d['nidn'],
                        'bidang_keahlian' => $d['bidang_keahlian'] !== '' ? $d['bidang_keahlian'] : null,
                    ]);
                    $peta[mb_strtolower($d['nidn'])] = $dosen->id_dosen;
                    break;

                case 'Kaprodi':
                    Kaprodi::create([
                        'id_pengguna'   => $user->id_pengguna,
                        'nidn'          => $d['nidn'] !== '' ? $d['nidn'] : null,
                        'program_studi' => $d['program_studi'],
                    ]);
                    break;

                case 'Mahasiswa':
                    Mahasiswa::create([
                        'id_pengguna'   => $user->id_pengguna,
                        'id_dosen_pa'   => $peta[mb_strtolower($d['nidn_dosen_pa'])],
                        'nim'           => $d['nim'],
                        'program_studi' => $d['program_studi'],
                        'angkatan'      => (int) $d['angkatan'],
                    ]);
                    break;
            }

            $keluaran[] = [
                'nomor'    => $b['nomor'],
                'role'     => $d['role'],
                'nama'     => $d['nama_lengkap'],
                'email'    => $d['email'],
                // password yang Anda tulis sendiri di berkas tidak disimpan ulang di sini
                'password' => $dibuat ? $password : '(sesuai berkas)',
            ];
        }

        usort($keluaran, fn ($a, $b) => $a['nomor'] <=> $b['nomor']);

        return $keluaran;
    }

    /** 10 karakter tanpa huruf/angka yang mudah tertukar (0/O, 1/l/I). */
    private function buatPassword(): string
    {
        $huruf = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $hasil = '';
        for ($i = 0; $i < 10; $i++) {
            $hasil .= $huruf[random_int(0, strlen($huruf) - 1)];
        }

        return $hasil;
    }
}
