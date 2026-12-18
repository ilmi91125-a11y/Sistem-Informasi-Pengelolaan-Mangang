<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Concerns\ResolvesDosen;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Notifikasi;
use App\Models\Penilaian;
use App\Models\PenempatanMagang;
use Illuminate\Http\Request;

class PenilaianController extends Controller
{
    use ResolvesDosen;

    /**
     * Bobot nilai akhir (jumlah ketiganya harus 1):
     * instansi 40%, dosen pembimbing 30%, dosen penguji 30%.
     */
    public const BOBOT_INSTANSI = 0.4;
    public const BOBOT_DOSEN = 0.3;      // dosen pembimbing
    public const BOBOT_PENGUJI = 0.3;

    public function index(Request $request)
    {
        $dosen = $this->dosen($request);

        $daftar = PenempatanMagang::with(['mahasiswa.pengguna', 'tempat', 'penilaian', 'laporan', 'ujian', 'dosenPenguji.pengguna'])
            ->where('id_dosen_pembimbing', $dosen->id_dosen)
            ->latest('created_at')->get();

        return view('dosen.penilaian.index', compact('daftar'));
    }

    public function edit(Request $request, string $id)
    {
        $dosen = $this->dosen($request);
        $p = $this->milik($dosen, $id);

        Notifikasi::where('id_pengguna', $request->user()->id_pengguna)
            ->where('id_referensi', $p->id_penempatan)
            ->where('jenis_notifikasi', 'Nilai Penguji')->update(['sudah_dibaca' => true]);

        return view('dosen.penilaian.form', [
            'p' => $p,
            'nilai' => $p->penilaian,
            'ujian' => $p->ujian,
            'laporanDiterima' => $p->laporan->contains('status_laporan', 'Diperiksa'),
            'bobotInstansi' => (int) round(self::BOBOT_INSTANSI * 100),
            'bobotDosen' => (int) round(self::BOBOT_DOSEN * 100),
            'bobotPenguji' => (int) round(self::BOBOT_PENGUJI * 100),
        ]);
    }

    public function simpan(Request $request, string $id)
    {
        $dosen = $this->dosen($request);
        $p = $this->milik($dosen, $id);

        $data = $request->validate([
            'nilai_instansi' => ['required', 'numeric', 'between:0,100'],
            'nilai_dosen'    => ['required', 'numeric', 'between:0,100'],
            'nilai_penguji'  => ['required', 'numeric', 'between:0,100'],
            'catatan'        => ['nullable', 'string', 'max:2000'],
        ], [
            'nilai_instansi.required' => 'Nilai instansi wajib diisi.',
            'nilai_instansi.numeric'  => 'Nilai instansi harus berupa angka.',
            'nilai_dosen.required'    => 'Nilai dosen pembimbing wajib diisi.',
            'nilai_dosen.numeric'     => 'Nilai dosen pembimbing harus berupa angka.',
            'nilai_penguji.required'  => 'Nilai penguji wajib diisi.',
            'nilai_penguji.numeric'   => 'Nilai penguji harus berupa angka.',
            'between'                 => 'Nilai harus antara 0 sampai 100.',
            'catatan.max'             => 'Catatan maksimal 2000 karakter.',
        ]);

        $akhir = round(
            $data['nilai_instansi'] * self::BOBOT_INSTANSI
            + $data['nilai_dosen'] * self::BOBOT_DOSEN
            + $data['nilai_penguji'] * self::BOBOT_PENGUJI, 2
        );

        $sudahAda = Penilaian::where('id_penempatan', $p->id_penempatan)->exists();

        Penilaian::updateOrCreate(
            ['id_penempatan' => $p->id_penempatan],
            [
                'nilai_instansi' => $data['nilai_instansi'],
                'nilai_dosen'    => $data['nilai_dosen'],
                'nilai_penguji'  => $data['nilai_penguji'],
                'nilai_akhir'    => $akhir,
                'catatan'        => $data['catatan'] ?? null,
                'tanggal_input'  => now(),
            ]
        );

        Notifikasi::create([
            'id_pengguna'      => $p->mahasiswa->id_pengguna,
            'jenis_notifikasi' => 'Nilai Magang',
            'judul'            => $sudahAda ? 'Nilai kerja praktik diperbarui' : 'Nilai kerja praktik tersedia',
            'pesan'            => 'Nilai akhir kerja praktik Anda: ' . number_format($akhir, 2, ',', '.') . '.',
            'id_referensi'     => $p->id_penempatan,
        ]);

        return redirect()->route('dosen.penilaian.index')
            ->with('sukses', 'Nilai tersimpan. Nilai akhir: ' . number_format($akhir, 2, ',', '.') . '.');
    }

    private function milik(Dosen $dosen, string $id): PenempatanMagang
    {
        return PenempatanMagang::with(['mahasiswa.pengguna', 'tempat', 'penilaian', 'laporan', 'ujian', 'dosenPenguji.pengguna'])
            ->where('id_penempatan', $id)
            ->where('id_dosen_pembimbing', $dosen->id_dosen)
            ->firstOrFail();
    }
}
