<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Concerns\ResolvesKaprodi;
use App\Http\Controllers\Controller;
use App\Models\Kaprodi;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\PengajuanTempat;
use App\Models\VerifikasiKaprodi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{
    use ResolvesKaprodi;

    private const STATUS = ['Menunggu Kaprodi', 'Disetujui', 'Revisi', 'Ditolak'];

    public function index(Request $request)
    {
        $kaprodi = $this->kaprodi($request);

        $status = $request->query('status', 'Menunggu Kaprodi');
        if ($status !== 'semua' && ! in_array($status, self::STATUS, true)) {
            $status = 'Menunggu Kaprodi';
        }

        $jumlah = $this->dasar($kaprodi)->selectRaw('status_pengajuan, count(*) as jml')
            ->groupBy('status_pengajuan')->pluck('jml', 'status_pengajuan');

        $daftar = $this->dasar($kaprodi)->with(['pendaftaran.mahasiswa.pengguna', 'tempat'])
            ->when($status !== 'semua', fn ($q) => $q->where('status_pengajuan', $status))
            ->latest('tanggal_pengajuan')->take(100)->get();

        return view('kaprodi.pengajuan.index', [
            'daftar' => $daftar, 'status' => $status, 'jumlah' => $jumlah,
            'semuaStatus' => self::STATUS, 'kaprodi' => $kaprodi,
        ]);
    }

    public function show(Request $request, string $id)
    {
        $kaprodi = $this->kaprodi($request);
        $pengajuan = $this->milik($kaprodi, $id, ['tempat', 'berkas', 'pendaftaran.mahasiswa.pengguna']);

        $riwayatPa = $pengajuan->verifikasi()->with('dosen.pengguna')->latest('tanggal_verifikasi')->get();
        $riwayatKaprodi = $pengajuan->verifikasiKaprodi()->with('kaprodi.pengguna')->latest('tanggal_verifikasi')->get();

        Notifikasi::where('id_pengguna', $request->user()->id_pengguna)
            ->where('id_referensi', $pengajuan->id_pengajuan)->update(['sudah_dibaca' => true]);

        return view('kaprodi.pengajuan.show', compact('pengajuan', 'riwayatPa', 'riwayatKaprodi'));
    }

    public function putuskan(Request $request, string $id)
    {
        $kaprodi = $this->kaprodi($request);
        $pengajuan = $this->milik($kaprodi, $id, ['tempat', 'pendaftaran.mahasiswa.pengguna']);

        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['Disetujui', 'Ditolak', 'Revisi'])],
            'catatan'   => [Rule::requiredIf($request->input('keputusan') !== 'Disetujui'),
                            'nullable', 'string', 'max:2000'],
        ], [
            'keputusan.required' => 'Pilih keputusan terlebih dahulu.',
            'keputusan.in'       => 'Keputusan tidak valid.',
            'catatan.required'   => 'Catatan wajib diisi untuk keputusan Ditolak atau Revisi.',
            'catatan.max'        => 'Catatan maksimal 2000 karakter.',
        ]);

        $berhasil = DB::transaction(function () use ($pengajuan, $kaprodi, $data) {
            $terkini = PengajuanTempat::where('id_pengajuan', $pengajuan->id_pengajuan)
                ->lockForUpdate()->first();

            if (! $terkini || $terkini->status_pengajuan !== 'Menunggu Kaprodi') {
                return false;
            }

            VerifikasiKaprodi::create([
                'id_pengajuan'       => $terkini->id_pengajuan,
                'id_kaprodi'         => $kaprodi->id_kaprodi,
                'keputusan'          => $data['keputusan'],
                'catatan'            => $data['catatan'] ?? null,
                'tanggal_verifikasi' => now(),
            ]);

            $terkini->update(['status_pengajuan' => $data['keputusan']]);

            $this->kabarkan($pengajuan, $data['keputusan'], $data['catatan'] ?? null);

            return true;
        });

        if (! $berhasil) {
            return redirect()->route('kaprodi.pengajuan.show', $id)
                ->with('galat', 'Pengajuan ini sudah diputuskan sebelumnya.');
        }

        return redirect()->route('kaprodi.pengajuan.show', $id)
            ->with('sukses', 'Keputusan "' . $data['keputusan'] . '" tersimpan dan mahasiswa telah diberi tahu.');
    }

    // ------------------------------------------------------------------

    /** Pengajuan prodi ini yang pernah disetujui Dosen PA (sudah sampai ke Kaprodi). */
    private function dasar(Kaprodi $kaprodi)
    {
        return PengajuanTempat::query()
            ->whereHas('pendaftaran.mahasiswa', fn ($q) => $q->where('program_studi', $kaprodi->program_studi))
            ->whereHas('verifikasi', fn ($q) => $q->where('keputusan', 'Disetujui'));
    }

    private function milik(Kaprodi $kaprodi, string $id, array $with = []): PengajuanTempat
    {
        return $this->dasar($kaprodi)->with($with)->where('id_pengajuan', $id)->firstOrFail();
    }

    private function kabarkan(PengajuanTempat $pengajuan, string $keputusan, ?string $catatan): void
    {
        $mhs = $pengajuan->pendaftaran->mahasiswa;
        $instansi = $pengajuan->tempat?->nama_instansi;

        $kalimat = match ($keputusan) {
            'Disetujui' => 'disetujui oleh Kaprodi. Silakan ajukan surat kerja praktik',
            'Ditolak'   => 'ditolak oleh Kaprodi',
            default     => 'perlu direvisi menurut Kaprodi',
        };

        Notifikasi::create([
            'id_pengguna'      => $mhs->id_pengguna,
            'jenis_notifikasi' => 'Hasil Verifikasi',
            'judul'            => 'Kaprodi: pengajuan ' . $keputusan,
            'pesan'            => "Pengajuan tempat kerja praktik Anda di {$instansi} {$kalimat}."
                                  . ($catatan ? " Catatan: {$catatan}" : ''),
            'id_referensi'     => $pengajuan->id_pengajuan,
        ]);

        if ($keputusan === 'Disetujui') {
            Pengguna::where('role', 'Admin')->where('status_aktif', true)->get()
                ->each(fn ($admin) => Notifikasi::create([
                    'id_pengguna'      => $admin->id_pengguna,
                    'jenis_notifikasi' => 'Pengajuan Disetujui',
                    'judul'            => 'Pengajuan disetujui Kaprodi',
                    'pesan'            => $mhs->pengguna->nama_lengkap . " ({$mhs->nim}) - {$instansi}. Surat kerja praktik dapat diproses.",
                    'id_referensi'     => $pengajuan->id_pengajuan,
                ]));
        }
    }
}
