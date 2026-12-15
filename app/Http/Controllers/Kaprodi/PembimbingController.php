<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Concerns\ResolvesKaprodi;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Kaprodi;
use App\Models\Notifikasi;
use App\Models\PenempatanMagang;
use Illuminate\Http\Request;

class PembimbingController extends Controller
{
    use ResolvesKaprodi;

    public function index(Request $request)
    {
        $kaprodi = $this->kaprodi($request);

        $daftar = $this->dasar($kaprodi)
            ->with(['mahasiswa.pengguna', 'tempat', 'dosenPembimbing.pengguna'])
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
        ], [
            'id_dosen_pembimbing.required' => 'Pilih dosen pembimbing.',
            'id_dosen_pembimbing.exists'   => 'Dosen pembimbing tidak valid.',
        ]);

        if ($data['id_dosen_pembimbing'] === $p->id_dosen_pembimbing) {
            return redirect()->route('kaprodi.pembimbing.index')->with('sukses', 'Dosen pembimbing tidak berubah.');
        }

        $p->update(['id_dosen_pembimbing' => $data['id_dosen_pembimbing']]);
        $p->load('dosenPembimbing.pengguna');

        $mhs = $p->mahasiswa;
        $instansi = $p->tempat?->nama_instansi;

        if ($p->dosenPembimbing?->id_pengguna) {
            Notifikasi::create([
                'id_pengguna'      => $p->dosenPembimbing->id_pengguna,
                'jenis_notifikasi' => 'Penempatan Baru',
                'judul'            => 'Anda menjadi dosen pembimbing',
                'pesan'            => 'Anda ditetapkan sebagai pembimbing kerja praktik ' . $mhs->pengguna->nama_lengkap
                                      . " ({$mhs->nim}) di {$instansi}.",
                'id_referensi'     => $p->id_penempatan,
            ]);
        }

        Notifikasi::create([
            'id_pengguna'      => $mhs->id_pengguna,
            'jenis_notifikasi' => 'Penempatan',
            'judul'            => 'Dosen pembimbing diperbarui',
            'pesan'            => 'Dosen pembimbing kerja praktik Anda: ' . $p->dosenPembimbing?->pengguna?->nama_lengkap . '.',
            'id_referensi'     => $p->id_penempatan,
        ]);

        return redirect()->route('kaprodi.pembimbing.index')->with('sukses', 'Dosen pembimbing diperbarui.');
    }

    // ------------------------------------------------------------------

    private function dasar(Kaprodi $kaprodi)
    {
        return PenempatanMagang::query()
            ->whereHas('mahasiswa', fn ($q) => $q->where('program_studi', $kaprodi->program_studi));
    }

    private function milik(Kaprodi $kaprodi, string $id): PenempatanMagang
    {
        return $this->dasar($kaprodi)->with(['mahasiswa.pengguna', 'tempat', 'dosenPembimbing.pengguna'])
            ->where('id_penempatan', $id)->firstOrFail();
    }

    private function dosenList()
    {
        return Dosen::with('pengguna')->get()
            ->sortBy(fn ($d) => $d->pengguna?->nama_lengkap)->values();
    }
}
