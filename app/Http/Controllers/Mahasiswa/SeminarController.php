<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Concerns\ResolvesMahasiswa;
use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Notifikasi;
use App\Models\PendaftaranSeminar;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\PenempatanMagang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Mahasiswa mendaftar seminar kerja praktik ke prodi (Kaprodi) dengan membawa berkas persyaratan. */
class SeminarController extends Controller
{
    use ResolvesMahasiswa;

    public function index(Request $request)
    {
        $mhs = $this->mhs($request);
        $penempatan = $this->penempatan($mhs);

        $daftar = $penempatan
            ? PendaftaranSeminar::where('id_penempatan', $penempatan->id_penempatan)->latest('tanggal_daftar')->get()
            : collect();

        Notifikasi::where('id_pengguna', $request->user()->id_pengguna)
            ->whereIn('jenis_notifikasi', ['Jadwal Ujian', 'Hasil Seminar'])->update(['sudah_dibaca' => true]);

        return view('mahasiswa.seminar.index', [
            'penempatan' => $penempatan,
            'daftar' => $daftar,
            'syarat' => $this->syarat($penempatan, $daftar),
        ]);
    }

    public function store(Request $request)
    {
        $mhs = $this->mhs($request);
        $penempatan = $this->penempatan($mhs);

        $daftar = $penempatan
            ? PendaftaranSeminar::where('id_penempatan', $penempatan->id_penempatan)->get() : collect();
        $syarat = $this->syarat($penempatan, $daftar);

        if (! $syarat['penempatan']) {
            return back()->with('galat', 'Anda belum memiliki penempatan kerja praktik.');
        }
        if (! $syarat['laporan']) {
            return back()->with('galat', 'Unggah laporan kerja praktik terlebih dahulu di menu Laporan.');
        }
        if (! $syarat['belumDinilai']) {
            return back()->with('galat', 'Ujian Anda sudah dinilai, pendaftaran seminar baru tidak dibuka.');
        }
        if (! $syarat['tanpaPendaftaranAktif']) {
            return back()->with('galat', 'Pendaftaran seminar Anda sedang diperiksa atau sudah diterima.');
        }

        $request->validate([
            'persetujuan_pembimbing' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'formulir_seminar'       => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ], [
            'persetujuan_pembimbing.required' => 'Unggah persetujuan pembimbing yang sudah ditandatangani.',
            'persetujuan_pembimbing.mimes'    => 'Persetujuan pembimbing harus berformat PDF, JPG, atau PNG.',
            'formulir_seminar.required'       => 'Unggah formulir permohonan seminar.',
            'formulir_seminar.mimes'          => 'Formulir harus berformat PDF, JPG, PNG, DOC, atau DOCX.',
            'max'                             => 'Ukuran berkas maksimal 5 MB.',
            'uploaded'                        => 'Berkas gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB.',
        ]);

        $persetujuan = $request->file('persetujuan_pembimbing');
        $formulir = $request->file('formulir_seminar');

        $seminar = PendaftaranSeminar::create([
            'id_penempatan'    => $penempatan->id_penempatan,
            'tanggal_daftar'   => now(),
            'nama_persetujuan' => $persetujuan->getClientOriginalName(),
            'url_persetujuan'  => $persetujuan->store('seminar_kerja_praktik', 'public'),
            'nama_formulir'    => $formulir->getClientOriginalName(),
            'url_formulir'     => $formulir->store('seminar_kerja_praktik', 'public'),
            'status_seminar'   => 'Diajukan',
        ]);

        $penerima = Pengguna::kaprodiUntuk($mhs->program_studi);
        $penerima->each(fn ($kaprodi) => Notifikasi::create([
            'id_pengguna'      => $kaprodi->id_pengguna,
            'jenis_notifikasi' => 'Seminar Baru',
            'judul'            => 'Pendaftaran seminar kerja praktik',
            'pesan'            => $request->user()->nama_lengkap . " ({$mhs->nim}) mendaftar seminar kerja praktik dan menunggu verifikasi berkas.",
            'id_referensi'     => $seminar->id_seminar,
        ]));

        return redirect()->route('mahasiswa.seminar.index')->with('sukses',
            'Pendaftaran seminar dikirim ke prodi.' . ($penerima->isEmpty()
                ? ' Belum ada akun Kaprodi untuk prodi Anda, hubungi Tim Akademik.'
                : ' Menunggu verifikasi Kaprodi.'));
    }

    /** Hapus pendaftaran yang belum diperiksa (untuk mengganti berkas yang salah). */
    public function destroy(Request $request, string $id)
    {
        $mhs = $this->mhs($request);

        $s = PendaftaranSeminar::where('id_seminar', $id)
            ->whereHas('penempatan', fn ($q) => $q->where('id_mahasiswa', $mhs->id_mahasiswa))
            ->firstOrFail();

        if ($s->status_seminar !== 'Diajukan') {
            return back()->with('galat', 'Pendaftaran yang sudah diperiksa tidak dapat dihapus.');
        }

        Storage::disk('public')->delete([$s->url_persetujuan, $s->url_formulir]);
        $s->delete();

        return redirect()->route('mahasiswa.seminar.index')->with('sukses', 'Pendaftaran dihapus. Anda dapat mendaftar ulang.');
    }

    // ------------------------------------------------------------------

    private function penempatan(Mahasiswa $mhs): ?PenempatanMagang
    {
        return PenempatanMagang::with(['tempat', 'dosenPembimbing.pengguna', 'dosenPenguji.pengguna', 'jadwalUjian', 'laporan', 'ujian'])
            ->where('id_mahasiswa', $mhs->id_mahasiswa)
            ->latest('created_at')->first();
    }

    /** Persyaratan untuk dapat mendaftar seminar. */
    private function syarat(?PenempatanMagang $p, $daftar): array
    {
        $s = [
            'penempatan'            => (bool) $p,
            'laporan'               => $p && $p->laporan->isNotEmpty(),
            'belumDinilai'          => $p && ! $p->ujian
                                       && ! Penilaian::where('id_penempatan', $p->id_penempatan)->whereNotNull('nilai_akhir')->exists(),
            'tanpaPendaftaranAktif' => ! $daftar->whereIn('status_seminar', ['Diajukan', 'Diterima'])->count(),
        ];
        $s['boleh'] = $s['penempatan'] && $s['laporan'] && $s['belumDinilai'] && $s['tanpaPendaftaranAktif'];

        return $s;
    }
}
