<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Concerns\ResolvesKaprodi;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\JadwalUjian;
use App\Models\PendaftaranSeminar;
use App\Models\Kaprodi;
use App\Models\Notifikasi;
use App\Models\PenempatanMagang;
use Illuminate\Http\Request;

/** Kaprodi menetapkan dosen pembimbing dan dosen penguji untuk tiap penempatan di prodinya. */
class PembimbingController extends Controller
{
    use ResolvesKaprodi;

    public function index(Request $request)
    {
        $kaprodi = $this->kaprodi($request);

        $daftar = $this->dasar($kaprodi)
            ->with(['mahasiswa.pengguna', 'tempat', 'dosenPembimbing.pengguna', 'dosenPenguji.pengguna', 'laporan', 'ujian', 'jadwalUjian'])
            ->latest('created_at')->get();

        return view('kaprodi.pembimbing.index', compact('daftar'));
    }

    public function edit(Request $request, string $id)
    {
        $kaprodi = $this->kaprodi($request);
        $p = $this->milik($kaprodi, $id);

        return view('kaprodi.pembimbing.edit', ['p' => $p, 'dosenList' => $this->dosenList()]);
    }

    public function update(Request $request, string $id)
    {
        $kaprodi = $this->kaprodi($request);
        $p = $this->milik($kaprodi, $id);

        $data = $request->validate([
            'id_dosen_pembimbing' => ['required', 'string', 'exists:dosen,id_dosen'],
            'id_dosen_penguji'    => ['nullable', 'string', 'exists:dosen,id_dosen', 'different:id_dosen_pembimbing'],
        ], [
            'id_dosen_pembimbing.required' => 'Pilih dosen pembimbing.',
            'id_dosen_pembimbing.exists'   => 'Dosen pembimbing tidak valid.',
            'id_dosen_penguji.exists'      => 'Dosen penguji tidak valid.',
            'id_dosen_penguji.different'   => 'Dosen penguji harus berbeda dengan dosen pembimbing.',
        ]);

        $pembimbingBaru = $data['id_dosen_pembimbing'];
        $pengujiBaru = $data['id_dosen_penguji'] ?? null;

        $pembimbingBerubah = $pembimbingBaru !== $p->id_dosen_pembimbing;
        $pengujiBerubah = $pengujiBaru !== $p->id_dosen_penguji;

        // Nilai ujian milik penguji lama tidak boleh hilang diam-diam
        if ($pengujiBerubah && $p->ujian) {
            return back()->withInput()->withErrors([
                'id_dosen_penguji' => 'Penguji saat ini sudah memberi nilai ujian, sehingga tidak dapat diganti.',
            ]);
        }

        if (! $pembimbingBerubah && ! $pengujiBerubah) {
            return redirect()->route('kaprodi.pembimbing.index')->with('sukses', 'Tidak ada perubahan.');
        }

        // Penguji untuk seminar yang sudah diterima/dijadwalkan diubah lewat halaman Seminar (bersama jadwalnya)
        if ($pengujiBerubah && $p->jadwalUjian) {
            $seminarDiterima = PendaftaranSeminar::where('id_penempatan', $p->id_penempatan)
                ->where('status_seminar', 'Diterima')->exists();
            if ($seminarDiterima) {
                return back()->withInput()->withErrors([
                    'id_dosen_penguji' => 'Seminar sudah dijadwalkan. Ubah penguji lewat menu Seminar Kerja Praktik (Ubah Jadwal).',
                ]);
            }
            JadwalUjian::where('id_penempatan', $p->id_penempatan)->delete();   // jadwal lama tanpa pendaftaran seminar
        }

        $p->update([
            'id_dosen_pembimbing' => $pembimbingBaru,
            'id_dosen_penguji'    => $pengujiBaru,
        ]);
        $p->load(['dosenPembimbing.pengguna', 'dosenPenguji.pengguna']);

        $mhs = $p->mahasiswa;
        $instansi = $p->tempat?->nama_instansi;

        if ($pembimbingBerubah && $p->dosenPembimbing?->id_pengguna) {
            Notifikasi::create([
                'id_pengguna'      => $p->dosenPembimbing->id_pengguna,
                'jenis_notifikasi' => 'Penempatan Baru',
                'judul'            => 'Anda menjadi dosen pembimbing',
                'pesan'            => 'Anda ditetapkan sebagai pembimbing kerja praktik ' . $mhs->pengguna->nama_lengkap
                                      . " ({$mhs->nim}) di {$instansi}.",
                'id_referensi'     => $p->id_penempatan,
            ]);
        }

        if ($pengujiBerubah && $p->dosenPenguji?->id_pengguna) {
            Notifikasi::create([
                'id_pengguna'      => $p->dosenPenguji->id_pengguna,
                'jenis_notifikasi' => 'Penguji Baru',
                'judul'            => 'Anda ditetapkan sebagai dosen penguji',
                'pesan'            => 'Anda menguji laporan kerja praktik ' . $mhs->pengguna->nama_lengkap
                                      . " ({$mhs->nim}) di {$instansi}.",
                'id_referensi'     => $p->id_penempatan,
            ]);
        }

        $ringkas = [];
        if ($pembimbingBerubah) $ringkas[] = 'pembimbing: ' . $p->dosenPembimbing?->pengguna?->nama_lengkap;
        if ($pengujiBerubah)    $ringkas[] = 'penguji: ' . ($p->dosenPenguji?->pengguna?->nama_lengkap ?? 'belum ditetapkan');

        Notifikasi::create([
            'id_pengguna'      => $mhs->id_pengguna,
            'jenis_notifikasi' => 'Penempatan',
            'judul'            => 'Dosen pembimbing/penguji diperbarui',
            'pesan'            => 'Pembaruan: ' . implode('; ', $ringkas) . '.',
            'id_referensi'     => $p->id_penempatan,
        ]);

        return redirect()->route('kaprodi.pembimbing.index')->with('sukses', 'Pembimbing dan penguji diperbarui.');
    }

    // ------------------------------------------------------------------

    private function dasar(Kaprodi $kaprodi)
    {
        return PenempatanMagang::query()
            ->whereHas('mahasiswa', fn ($q) => $q->where('program_studi', $kaprodi->program_studi));
    }

    private function milik(Kaprodi $kaprodi, string $id): PenempatanMagang
    {
        return $this->dasar($kaprodi)
            ->with(['mahasiswa.pengguna', 'tempat', 'dosenPembimbing.pengguna', 'dosenPenguji.pengguna', 'ujian', 'laporan'])
            ->where('id_penempatan', $id)->firstOrFail();
    }

    private function dosenList()
    {
        return Dosen::with('pengguna')->get()
            ->sortBy(fn ($d) => $d->pengguna?->nama_lengkap)->values();
    }
}
