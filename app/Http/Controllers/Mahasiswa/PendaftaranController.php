<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Concerns\ResolvesMahasiswa;
use App\Http\Controllers\Controller;
use App\Models\PendaftaranMagang;
use Illuminate\Http\Request;

class PendaftaranController extends Controller
{
    use ResolvesMahasiswa;

    // Membuat periode otomatis berdasarkan tahun sekarang
    private function periodeAktif()
    {
        $tahun = now()->year;

        return $tahun . '/' . ($tahun + 1);
    }

    public function index(Request $request)
    {
        $mhs = $this->mhs($request);

        $daftar = PendaftaranMagang::where(
            'id_mahasiswa',
            $mhs->id_mahasiswa
        )->latest('tanggal_daftar')->get();

        $periodeAktif = $this->periodeAktif();

        return view('mahasiswa.pendaftaran', compact(
            'mhs',
            'daftar',
            'periodeAktif'
        ));
    }

    public function store(Request $request)
    {
        $mhs = $this->mhs($request);

        // Periode otomatis mengikuti tahun sekarang
        $periode = $this->periodeAktif();

        // Memeriksa pendaftaran ganda
        $sudahAda = PendaftaranMagang::where(
            'id_mahasiswa',
            $mhs->id_mahasiswa
        )->where('periode_magang', $periode)->exists();

        if ($sudahAda) {
            return back()->withInput()
                ->withErrors([
                    'periode_magang' =>
                    'Anda sudah mendaftar pada periode tersebut.'
                ]);
        }

        PendaftaranMagang::create([
            'id_mahasiswa'       => $mhs->id_mahasiswa,
            'periode_magang'     => $periode,
            'tanggal_daftar'     => now()->toDateString(),
            'status_pendaftaran' => 'Terdaftar',
        ]);

        return redirect()->route('mahasiswa.pendaftaran')
            ->with('sukses', 'Pendaftaran magang berhasil. Silakan lanjut mengajukan tempat magang.');
    }
}
