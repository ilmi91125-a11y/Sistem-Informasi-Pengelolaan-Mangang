<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Concerns\ResolvesDosen;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Notifikasi;
use App\Models\Penilaian;
use App\Models\PenempatanMagang;
use App\Models\UjianPenguji;
use Illuminate\Http\Request;

/**
 * Dosen sebagai PENGUJI. Seminar/ujian berlangsung tatap muka dan jadwalnya ditetapkan Kaprodi.
 * Di sistem penguji melihat jadwalnya dan mencatat NILAI setelah ujian dilaksanakan.
 */
class UjianController extends Controller
{
    use ResolvesDosen;

    public function index(Request $request)
    {
        $dosen = $this->dosen($request);

        $daftar = PenempatanMagang::with(['mahasiswa.pengguna', 'tempat', 'dosenPembimbing.pengguna', 'laporan', 'ujian', 'jadwalUjian'])
            ->where('id_dosen_penguji', $dosen->id_dosen)
            ->latest('created_at')->get();

        return view('dosen.ujian.index', compact('daftar'));
    }

    public function show(Request $request, string $id)
    {
        $dosen = $this->dosen($request);
        $p = $this->milik($dosen, $id);

        Notifikasi::where('id_pengguna', $request->user()->id_pengguna)
            ->where('id_referensi', $p->id_penempatan)
            ->whereIn('jenis_notifikasi', ['Penguji Baru', 'Jadwal Uji'])->update(['sudah_dibaca' => true]);

        $terkunci = Penilaian::where('id_penempatan', $p->id_penempatan)->whereNotNull('nilai_akhir')->exists();

        // Nilai pertama boleh diisi setelah ujian dilaksanakan (jadwal ada dan tanggalnya sudah tiba)
        $jadwal = $p->jadwalUjian;
        $alasanNilai = null;
        if (! $p->ujian) {
            if (! $jadwal) {
                $alasanNilai = 'Jadwal seminar belum ditetapkan Kaprodi. Nilai dapat diisi setelah ujian dilaksanakan.';
            } elseif ($jadwal->tanggal_ujian->gt(today())) {
                $alasanNilai = 'Seminar dijadwalkan ' . $jadwal->ringkas . '. Nilai dapat diisi mulai tanggal tersebut.';
            }
        }

        return view('dosen.ujian.show', [
            'p' => $p,
            'laporan' => $p->laporan->sortByDesc('tanggal_unggah'),
            'ujian' => $p->ujian,
            'jadwal' => $jadwal,
            'terkunci' => $terkunci,
            'alasanNilai' => $alasanNilai,
        ]);
    }

    public function simpan(Request $request, string $id)
    {
        $dosen = $this->dosen($request);
        $p = $this->milik($dosen, $id);

        if ($p->laporan->isEmpty()) {
            return back()->with('galat', 'Mahasiswa belum mengunggah laporan, jadi belum ada yang dapat diuji.');
        }

        if (Penilaian::where('id_penempatan', $p->id_penempatan)->whereNotNull('nilai_akhir')->exists()) {
            return back()->with('galat', 'Nilai akhir sudah ditetapkan dosen pembimbing, sehingga nilai ujian tidak dapat diubah lagi.');
        }

        if (! $p->ujian) {
            $jadwal = $p->jadwalUjian;
            if (! $jadwal) {
                return back()->with('galat', 'Jadwal seminar belum ditetapkan Kaprodi.');
            }
            if ($jadwal->tanggal_ujian->gt(today())) {
                return back()->with('galat', 'Seminar dijadwalkan ' . $jadwal->ringkas . '. Nilai dapat diisi mulai tanggal tersebut.');
            }
        }

        $data = $request->validate([
            'nilai_ujian' => ['required', 'numeric', 'between:0,100'],
            'catatan'     => ['nullable', 'string', 'max:2000'],
        ], [
            'nilai_ujian.required' => 'Nilai ujian wajib diisi.',
            'nilai_ujian.numeric'  => 'Nilai ujian harus berupa angka.',
            'nilai_ujian.between'  => 'Nilai harus antara 0 sampai 100.',
            'catatan.max'          => 'Catatan maksimal 2000 karakter.',
        ]);

        $sudahAda = UjianPenguji::where('id_penempatan', $p->id_penempatan)->exists();

        UjianPenguji::updateOrCreate(
            ['id_penempatan' => $p->id_penempatan],
            [
                'id_dosen_penguji' => $dosen->id_dosen,
                'nilai_ujian'      => $data['nilai_ujian'],
                'catatan'          => $data['catatan'] ?? null,
                'tanggal_input'    => now(),
            ]
        );

        // Nilai ujian "diberikan" ke dosen pembimbing, yang kemudian menginput nilai akhir
        $pembimbing = $p->dosenPembimbing?->id_pengguna;
        if ($pembimbing) {
            Notifikasi::create([
                'id_pengguna'      => $pembimbing,
                'jenis_notifikasi' => 'Nilai Penguji',
                'judul'            => $sudahAda ? 'Nilai penguji diperbarui' : 'Nilai penguji tersedia',
                'pesan'            => 'Penguji memberi nilai ujian ' . number_format($data['nilai_ujian'], 2, ',', '.')
                                      . ' untuk ' . $p->mahasiswa->pengguna->nama_lengkap . " ({$p->mahasiswa->nim}). Silakan input penilaian.",
                'id_referensi'     => $p->id_penempatan,
            ]);
        }

        return redirect()->route('dosen.ujian.show', $id)
            ->with('sukses', 'Nilai ujian tersimpan' . ($pembimbing ? ' dan diteruskan ke dosen pembimbing.' : '. Dosen pembimbing belum ditetapkan.'));
    }

    /** Hanya mahasiswa yang dosen ini ditetapkan sebagai pengujinya (selain itu 404). */
    private function milik(Dosen $dosen, string $id): PenempatanMagang
    {
        return PenempatanMagang::with(['mahasiswa.pengguna', 'tempat', 'dosenPembimbing.pengguna', 'laporan', 'ujian', 'jadwalUjian'])
            ->where('id_penempatan', $id)
            ->where('id_dosen_penguji', $dosen->id_dosen)
            ->firstOrFail();
    }
}
