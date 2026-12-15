<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Concerns\ResolvesKaprodi;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Kaprodi;
use App\Models\KonfirmasiMagang;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KonfirmasiController extends Controller
{
    use ResolvesKaprodi;

    private const STATUS = ['Diunggah', 'Diterima', 'Ditolak'];

    public function index(Request $request)
    {
        $kaprodi = $this->kaprodi($request);

        $status = $request->query('status', 'Diunggah');
        if ($status !== 'semua' && ! in_array($status, self::STATUS, true)) {
            $status = 'Diunggah';
        }

        $jumlah = $this->dasar($kaprodi)->selectRaw('status_konfirmasi, count(*) as jml')
            ->groupBy('status_konfirmasi')->pluck('jml', 'status_konfirmasi');

        $daftar = $this->dasar($kaprodi)
            ->with(['pengajuan.pendaftaran.mahasiswa.pengguna', 'pengajuan.tempat', 'dosenPembimbing.pengguna'])
            ->when($status !== 'semua', fn ($q) => $q->where('status_konfirmasi', $status))
            ->latest('tanggal_unggah')->take(100)->get();

        return view('kaprodi.konfirmasi.index', [
            'daftar' => $daftar, 'status' => $status, 'jumlah' => $jumlah, 'semuaStatus' => self::STATUS,
        ]);
    }

    public function show(Request $request, string $id)
    {
        $kaprodi = $this->kaprodi($request);
        $konfirmasi = $this->milik($kaprodi, $id);

        Notifikasi::where('id_pengguna', $request->user()->id_pengguna)
            ->where('id_referensi', $konfirmasi->id_konfirmasi)->update(['sudah_dibaca' => true]);

        return view('kaprodi.konfirmasi.show', [
            'k' => $konfirmasi,
            'dosenList' => $this->dosenList(),
        ]);
    }

    public function putuskan(Request $request, string $id)
    {
        $kaprodi = $this->kaprodi($request);
        $konfirmasi = $this->milik($kaprodi, $id);

        $keputusan = $request->input('keputusan');

        $data = $request->validate([
            'keputusan'           => ['required', Rule::in(['Diterima', 'Ditolak'])],
            'id_dosen_pembimbing' => [Rule::requiredIf($keputusan === 'Diterima'), 'nullable', 'string', 'exists:dosen,id_dosen'],
            'catatan'             => [Rule::requiredIf($keputusan === 'Ditolak'), 'nullable', 'string', 'max:2000'],
        ], [
            'keputusan.required'              => 'Pilih keputusan terlebih dahulu.',
            'keputusan.in'                    => 'Keputusan tidak valid.',
            'id_dosen_pembimbing.required'    => 'Pilih dosen pembimbing untuk menerima konfirmasi.',
            'id_dosen_pembimbing.exists'      => 'Dosen pembimbing tidak valid.',
            'catatan.required'                => 'Catatan wajib diisi jika konfirmasi ditolak.',
            'catatan.max'                     => 'Catatan maksimal 2000 karakter.',
        ]);

        $berhasil = DB::transaction(function () use ($konfirmasi, $kaprodi, $data) {
            $terkini = KonfirmasiMagang::where('id_konfirmasi', $konfirmasi->id_konfirmasi)
                ->lockForUpdate()->first();

            if (! $terkini || $terkini->status_konfirmasi !== 'Diunggah') {
                return false;
            }

            $diterima = $data['keputusan'] === 'Diterima';

            $terkini->update([
                'status_konfirmasi'   => $data['keputusan'],
                'id_kaprodi'          => $kaprodi->id_kaprodi,
                'id_dosen_pembimbing' => $diterima ? $data['id_dosen_pembimbing'] : null,
                'catatan'             => $data['catatan'] ?? null,
                'tanggal_verifikasi'  => now(),
            ]);

            $this->kabarkan($konfirmasi, $data['keputusan'], $data['id_dosen_pembimbing'] ?? null, $data['catatan'] ?? null);

            return true;
        });

        if (! $berhasil) {
            return redirect()->route('kaprodi.konfirmasi.show', $id)
                ->with('galat', 'Surat konfirmasi ini sudah diputuskan sebelumnya.');
        }

        return redirect()->route('kaprodi.konfirmasi.show', $id)
            ->with('sukses', $data['keputusan'] === 'Diterima'
                ? 'Konfirmasi diterima dan dosen pembimbing ditetapkan. Tim Akademik dapat mencatat penempatan.'
                : 'Konfirmasi ditolak dan mahasiswa telah diberi tahu.');
    }

    // ------------------------------------------------------------------

    private function dasar(Kaprodi $kaprodi)
    {
        return KonfirmasiMagang::query()->whereHas(
            'pengajuan.pendaftaran.mahasiswa',
            fn ($q) => $q->where('program_studi', $kaprodi->program_studi)
        );
    }

    private function milik(Kaprodi $kaprodi, string $id): KonfirmasiMagang
    {
        return $this->dasar($kaprodi)
            ->with(['pengajuan.pendaftaran.mahasiswa.pengguna', 'pengajuan.tempat', 'dosenPembimbing.pengguna'])
            ->where('id_konfirmasi', $id)->firstOrFail();
    }

    private function dosenList()
    {
        return Dosen::with('pengguna')->get()
            ->sortBy(fn ($d) => $d->pengguna?->nama_lengkap)->values();
    }

    private function kabarkan(KonfirmasiMagang $k, string $keputusan, ?string $idDosen, ?string $catatan): void
    {
        $mhs = $k->pengajuan->pendaftaran->mahasiswa;
        $instansi = $k->pengajuan->tempat?->nama_instansi;

        $pesan = $keputusan === 'Diterima'
            ? "Surat konfirmasi kerja praktik Anda di {$instansi} diterima Kaprodi. Tim Akademik akan mencatat penempatan Anda."
            : "Surat konfirmasi kerja praktik Anda di {$instansi} ditolak. Catatan: {$catatan}";

        Notifikasi::create([
            'id_pengguna'      => $mhs->id_pengguna,
            'jenis_notifikasi' => 'Hasil Konfirmasi',
            'judul'            => 'Surat konfirmasi ' . ($keputusan === 'Diterima' ? 'diterima' : 'ditolak'),
            'pesan'            => $pesan,
            'id_referensi'     => $k->id_konfirmasi,
        ]);

        if ($keputusan === 'Diterima') {
            Pengguna::where('role', 'Admin')->where('status_aktif', true)->get()
                ->each(fn ($admin) => Notifikasi::create([
                    'id_pengguna'      => $admin->id_pengguna,
                    'jenis_notifikasi' => 'Konfirmasi Diterima',
                    'judul'            => 'Konfirmasi diterima Kaprodi',
                    'pesan'            => $mhs->pengguna->nama_lengkap . " ({$mhs->nim}) - {$instansi}. Siap dicatat penempatannya.",
                    'id_referensi'     => $k->id_konfirmasi,
                ]));
        }
    }
}
