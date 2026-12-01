<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Concerns\ResolvesMahasiswa;
use App\Http\Controllers\Controller;
use App\Models\PendaftaranMagang;
use Illuminate\Http\Request;

class PendaftaranController extends Controller
{
    use ResolvesMahasiswa;

    public function index(Request $request)
    {
        $mhs = $this->mhs($request);

        // Mengambil riwayat pendaftaran mahasiswa
        $daftar = PendaftaranMagang::where(
            'id_mahasiswa',
            $mhs->id_mahasiswa
        )
        ->latest('tanggal_daftar')
        ->get();

        // Menentukan batas tahun periode magang
        $tahunSekarang = now()->year;
        $tahunMaksimal = $tahunSekarang + 2;

        return view('mahasiswa.pendaftaran', compact(
            'mhs',
            'daftar',
            'tahunSekarang',
            'tahunMaksimal'
        ));
    }

    public function store(Request $request)
    {
        $mhs = $this->mhs($request);

        // Validasi format periode
        $data = $request->validate([
            'periode_magang' => [
                'required',
                'regex:/^\d{4}\/\d{4}$/'
            ],
        ], [
            'periode_magang.required' =>
                'Periode magang wajib diisi.',

            'periode_magang.regex' =>
                'Format periode harus seperti 2026/2027.',
        ]);

        $periode = $data['periode_magang'];

        // Mengambil tahun dari periode
        $tahunMulai = (int) substr($periode, 0, 4);
        $tahunSelesai = (int) substr($periode, 5, 4);

        $tahunSekarang = now()->year;
        $tahunMaksimal = $tahunSekarang + 2;

        // Memastikan tahun periode berurutan
        if ($tahunSelesai !== $tahunMulai + 1) {
            return back()->withInput()->withErrors([
                'periode_magang' =>
                    'Format periode tidak valid. Contoh: 2026/2027.'
            ]);
        }

        // Menolak periode yang sudah lewat
        if ($tahunMulai < $tahunSekarang) {
            return back()->withInput()->withErrors([
                'periode_magang' =>
                    'Periode magang sudah lewat. Silakan pilih tahun sekarang atau tahun berikutnya.'
            ]);
        }

        // Menolak periode lebih dari 2 tahun ke depan
        if ($tahunMulai > $tahunMaksimal) {
            return back()->withInput()->withErrors([
                'periode_magang' =>
                    'Periode magang maksimal hanya boleh 2 tahun ke depan.'
            ]);
        }

        // Memeriksa apakah mahasiswa sudah mendaftar
        // pada periode yang sama
        $sudahAda = PendaftaranMagang::where(
            'id_mahasiswa',
            $mhs->id_mahasiswa
        )
        ->where('periode_magang', $periode)
        ->exists();

        if ($sudahAda) {
            return back()->withInput()->withErrors([
                'periode_magang' =>
                    'Anda sudah mendaftar pada periode tersebut.'
            ]);
        }

        // Menyimpan pendaftaran ke database
        PendaftaranMagang::create([
            'id_mahasiswa'       => $mhs->id_mahasiswa,
            'periode_magang'     => $periode,
            'tanggal_daftar'     => now()->toDateString(),
            'status_pendaftaran' => 'Terdaftar',
        ]);

        return redirect()->route('mahasiswa.pendaftaran')
            ->with(
                'sukses',
                'Pendaftaran magang berhasil. Silakan lanjut mengajukan tempat magang.'
            );
    }
}
