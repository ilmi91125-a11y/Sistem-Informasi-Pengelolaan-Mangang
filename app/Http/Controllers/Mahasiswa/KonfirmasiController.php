<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Concerns\ResolvesMahasiswa;
use App\Http\Controllers\Controller;
use App\Models\KonfirmasiMagang;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\PengajuanTempat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KonfirmasiController extends Controller
{
    use ResolvesMahasiswa;

    /** Unggah surat konfirmasi dari instansi (setelah surat magang selesai). */
    public function store(Request $request, string $id)
    {
        $mhs = $this->mhs($request);

        $pengajuan = PengajuanTempat::with(['tempat', 'surat'])
            ->where('id_pengajuan', $id)
            ->whereHas('pendaftaran', fn ($q) => $q->where('id_mahasiswa', $mhs->id_mahasiswa))
            ->firstOrFail();

        if ($pengajuan->status_pengajuan !== 'Disetujui' || $pengajuan->surat?->status_surat !== 'Selesai') {
            return back()->with('galat', 'Surat konfirmasi dapat diunggah setelah surat kerja praktik Anda berstatus Selesai.');
        }

        $tertahan = KonfirmasiMagang::where('id_pengajuan', $id)
            ->whereIn('status_konfirmasi', ['Diunggah', 'Diterima'])->exists();
        if ($tertahan) {
            return back()->with('galat', 'Surat konfirmasi Anda sedang diperiksa atau sudah diterima Kaprodi.');
        }

        $request->validate([
            'berkas' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ], [
            'berkas.required' => 'Pilih berkas surat konfirmasi.',
            'berkas.mimes'    => 'Berkas harus berformat PDF, JPG, PNG, DOC, atau DOCX.',
            'berkas.max'      => 'Ukuran berkas maksimal 5 MB.',
            'berkas.uploaded' => 'Berkas gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB.',
        ]);

        $file = $request->file('berkas');

        $konfirmasi = KonfirmasiMagang::create([
            'id_pengajuan'      => $id,
            'nama_berkas'       => $file->getClientOriginalName(),
            'url_berkas'        => $file->store('konfirmasi_magang', 'public'),
            'tanggal_unggah'    => now(),
            'status_konfirmasi' => 'Diunggah',
        ]);

        $penerima = Pengguna::kaprodiUntuk($mhs->program_studi);
        $penerima->each(fn ($kaprodi) => Notifikasi::create([
            'id_pengguna'      => $kaprodi->id_pengguna,
            'jenis_notifikasi' => 'Konfirmasi Baru',
            'judul'            => 'Surat konfirmasi kerja praktik baru',
            'pesan'            => $request->user()->nama_lengkap . " ({$mhs->nim}) mengunggah surat konfirmasi dari " . $pengajuan->tempat?->nama_instansi . '.',
            'id_referensi'     => $konfirmasi->id_konfirmasi,
        ]));

        return redirect()->route('mahasiswa.surat.index')->with('sukses',
            'Surat konfirmasi diunggah.' . ($penerima->isEmpty() ? ' Belum ada akun Kaprodi untuk prodi Anda, hubungi Tim Akademik.' : ' Menunggu verifikasi Kaprodi.'));
    }

    /** Hapus unggahan yang belum diperiksa (untuk mengganti berkas yang salah). */
    public function destroy(Request $request, string $id)
    {
        $mhs = $this->mhs($request);

        $k = KonfirmasiMagang::where('id_konfirmasi', $id)
            ->whereHas('pengajuan.pendaftaran', fn ($q) => $q->where('id_mahasiswa', $mhs->id_mahasiswa))
            ->firstOrFail();

        if ($k->status_konfirmasi !== 'Diunggah') {
            return back()->with('galat', 'Surat konfirmasi yang sudah diperiksa tidak dapat dihapus.');
        }

        Storage::disk('public')->delete($k->url_berkas);
        $k->delete();

        return redirect()->route('mahasiswa.surat.index')->with('sukses', 'Unggahan dihapus. Anda dapat mengunggah ulang.');
    }
}
