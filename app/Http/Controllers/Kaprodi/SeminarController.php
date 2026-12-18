<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Concerns\ResolvesKaprodi;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\JadwalUjian;
use App\Models\Kaprodi;
use App\Models\Notifikasi;
use App\Models\Penilaian;
use App\Models\PendaftaranSeminar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Kaprodi memverifikasi pendaftaran seminar kerja praktik (persetujuan pembimbing + formulir permohonan),
 * lalu menetapkan dosen penguji dan JADWAL seminar/ujian tatap muka.
 */
class SeminarController extends Controller
{
    use ResolvesKaprodi;

    private const STATUS = ['Diajukan', 'Diterima', 'Ditolak'];

    public function index(Request $request)
    {
        $kaprodi = $this->kaprodi($request);

        $status = $request->query('status', 'Diajukan');
        if ($status !== 'semua' && ! in_array($status, self::STATUS, true)) {
            $status = 'Diajukan';
        }

        $jumlah = $this->dasar($kaprodi)->selectRaw('status_seminar, count(*) as jml')
            ->groupBy('status_seminar')->pluck('jml', 'status_seminar');

        $daftar = $this->dasar($kaprodi)
            ->with(['penempatan.mahasiswa.pengguna', 'penempatan.tempat', 'penempatan.dosenPembimbing.pengguna',
                    'penempatan.dosenPenguji.pengguna', 'penempatan.jadwalUjian', 'penempatan.ujian'])
            ->when($status !== 'semua', fn ($q) => $q->where('status_seminar', $status))
            ->latest('tanggal_daftar')->take(100)->get();

        return view('kaprodi.seminar.index', [
            'daftar' => $daftar, 'status' => $status, 'jumlah' => $jumlah, 'semuaStatus' => self::STATUS,
        ]);
    }

    public function show(Request $request, string $id)
    {
        $kaprodi = $this->kaprodi($request);
        $s = $this->milik($kaprodi, $id);
        $p = $s->penempatan;

        Notifikasi::where('id_pengguna', $request->user()->id_pengguna)
            ->where('id_referensi', $s->id_seminar)->update(['sudah_dibaca' => true]);

        $terkunci = $p->ujian
            || Penilaian::where('id_penempatan', $p->id_penempatan)->whereNotNull('nilai_akhir')->exists();

        return view('kaprodi.seminar.show', [
            's' => $s,
            'p' => $p,
            'laporan' => $p->laporan->sortByDesc('tanggal_unggah'),
            'terkunci' => (bool) $terkunci,
            'dosenList' => Dosen::with('pengguna')->get()->sortBy(fn ($d) => $d->pengguna?->nama_lengkap)->values(),
        ]);
    }

    /** Menerima pendaftaran + menetapkan penguji dan jadwal. Bila sudah Diterima, berfungsi mengubah jadwal. */
    public function jadwalkan(Request $request, string $id)
    {
        $kaprodi = $this->kaprodi($request);
        $s = $this->milik($kaprodi, $id);
        $p = $s->penempatan;

        if ($s->status_seminar === 'Ditolak') {
            return back()->with('galat', 'Pendaftaran ini sudah ditolak. Mahasiswa perlu mendaftar ulang.');
        }
        if ($p->ujian || Penilaian::where('id_penempatan', $p->id_penempatan)->whereNotNull('nilai_akhir')->exists()) {
            return back()->with('galat', 'Ujian sudah dinilai, sehingga jadwal dan penguji tidak dapat diubah lagi.');
        }

        $jadwalLama = $p->jadwalUjian;
        // Tanggal yang tidak diubah tidak dicek ulang
        $tanggalDiubah = ! $jadwalLama || $request->input('tanggal_ujian') !== $jadwalLama->tanggal_ujian->toDateString();

        $data = $request->validate([
            'id_dosen_penguji' => ['required', 'string', 'exists:dosen,id_dosen'],
            'tanggal_ujian'    => array_filter(['required', 'date', $tanggalDiubah ? 'after_or_equal:today' : null]),
            'jam_mulai'        => ['required', 'date_format:H:i'],
            'jam_selesai'      => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
            'tempat'           => ['required', 'string', 'max:150'],
            'keterangan'       => ['nullable', 'string', 'max:1000'],
        ], [
            'id_dosen_penguji.required'    => 'Pilih dosen penguji.',
            'id_dosen_penguji.exists'      => 'Dosen penguji tidak valid.',
            'tanggal_ujian.required'       => 'Tanggal seminar wajib diisi.',
            'tanggal_ujian.after_or_equal' => 'Tanggal seminar tidak boleh sebelum hari ini.',
            'jam_mulai.required'           => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format'        => 'Format jam mulai tidak valid.',
            'jam_selesai.date_format'      => 'Format jam selesai tidak valid.',
            'jam_selesai.after'            => 'Jam selesai harus setelah jam mulai.',
            'tempat.required'              => 'Tempat atau ruang wajib diisi.',
            'tempat.max'                   => 'Tempat maksimal 150 karakter.',
            'keterangan.max'               => 'Keterangan maksimal 1000 karakter.',
        ]);

        if ($data['id_dosen_penguji'] === $p->id_dosen_pembimbing) {
            return back()->withInput()->withErrors(['id_dosen_penguji' => 'Dosen penguji harus berbeda dengan dosen pembimbing.']);
        }

        $hasil = DB::transaction(function () use ($s, $p, $kaprodi, $data) {
            $terkini = PendaftaranSeminar::where('id_seminar', $s->id_seminar)->lockForUpdate()->first();
            if (! $terkini || $terkini->status_seminar === 'Ditolak') {
                return 'ditolak';
            }

            $baru = $terkini->status_seminar === 'Diajukan';
            if ($baru) {
                $terkini->update([
                    'status_seminar'     => 'Diterima',
                    'id_kaprodi'         => $kaprodi->id_kaprodi,
                    'catatan'            => null,
                    'tanggal_verifikasi' => now(),
                ]);
            }

            $p->update(['id_dosen_penguji' => $data['id_dosen_penguji']]);

            JadwalUjian::updateOrCreate(
                ['id_penempatan' => $p->id_penempatan],
                [
                    'id_dosen_penguji' => $data['id_dosen_penguji'],
                    'id_kaprodi'       => $kaprodi->id_kaprodi,
                    'tanggal_ujian'    => $data['tanggal_ujian'],
                    'jam_mulai'        => $data['jam_mulai'],
                    'jam_selesai'      => $data['jam_selesai'] ?? null,
                    'tempat'           => $data['tempat'],
                    'keterangan'       => $data['keterangan'] ?? null,
                ]
            );

            return $baru ? 'baru' : 'ubah';
        });

        if ($hasil === 'ditolak') {
            return back()->with('galat', 'Pendaftaran ini sudah ditolak sebelumnya.');
        }

        $p->load(['mahasiswa.pengguna', 'dosenPembimbing.pengguna', 'dosenPenguji.pengguna', 'jadwalUjian']);
        $this->kabarkanJadwal($p, $hasil === 'baru');

        return redirect()->route('kaprodi.seminar.show', $id)
            ->with('sukses', $hasil === 'baru'
                ? 'Pendaftaran diterima dan jadwal seminar ditetapkan. Mahasiswa, pembimbing, dan penguji telah diberi tahu.'
                : 'Jadwal seminar diperbarui dan semua pihak telah diberi tahu.');
    }

    public function tolak(Request $request, string $id)
    {
        $kaprodi = $this->kaprodi($request);
        $s = $this->milik($kaprodi, $id);

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:2000'],
        ], [
            'catatan.required' => 'Catatan wajib diisi agar mahasiswa tahu apa yang perlu dilengkapi.',
            'catatan.max'      => 'Catatan maksimal 2000 karakter.',
        ]);

        $berhasil = DB::transaction(function () use ($s, $kaprodi, $data) {
            $terkini = PendaftaranSeminar::where('id_seminar', $s->id_seminar)->lockForUpdate()->first();
            if (! $terkini || $terkini->status_seminar !== 'Diajukan') {
                return false;
            }
            $terkini->update([
                'status_seminar'     => 'Ditolak',
                'id_kaprodi'         => $kaprodi->id_kaprodi,
                'catatan'            => $data['catatan'],
                'tanggal_verifikasi' => now(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return back()->with('galat', 'Pendaftaran ini sudah diputuskan sebelumnya.');
        }

        Notifikasi::create([
            'id_pengguna'      => $s->penempatan->mahasiswa->id_pengguna,
            'jenis_notifikasi' => 'Hasil Seminar',
            'judul'            => 'Pendaftaran seminar ditolak',
            'pesan'            => 'Pendaftaran seminar kerja praktik Anda perlu dilengkapi. Catatan: ' . $data['catatan'],
            'id_referensi'     => $s->id_seminar,
        ]);

        return redirect()->route('kaprodi.seminar.show', $id)
            ->with('sukses', 'Pendaftaran ditolak dan mahasiswa telah diberi tahu.');
    }

    // ------------------------------------------------------------------

    private function dasar(Kaprodi $kaprodi)
    {
        return PendaftaranSeminar::query()->whereHas(
            'penempatan.mahasiswa', fn ($q) => $q->where('program_studi', $kaprodi->program_studi)
        );
    }

    private function milik(Kaprodi $kaprodi, string $id): PendaftaranSeminar
    {
        return $this->dasar($kaprodi)
            ->with(['penempatan.mahasiswa.pengguna', 'penempatan.tempat', 'penempatan.dosenPembimbing.pengguna',
                    'penempatan.dosenPenguji.pengguna', 'penempatan.jadwalUjian', 'penempatan.ujian', 'penempatan.laporan'])
            ->where('id_seminar', $id)->firstOrFail();
    }

    private function kabarkanJadwal($p, bool $baru): void
    {
        $mhs = $p->mahasiswa;
        $jadwal = $p->jadwalUjian?->fresh();
        $namaPenguji = $p->dosenPenguji?->pengguna?->nama_lengkap ?? 'dosen penguji';
        $judul = $baru ? 'Seminar kerja praktik dijadwalkan' : 'Jadwal seminar diubah';
        $ket = $jadwal?->keterangan ? " Keterangan: {$jadwal->keterangan}" : '';

        // mahasiswa
        Notifikasi::create([
            'id_pengguna'      => $mhs->id_pengguna,
            'jenis_notifikasi' => 'Jadwal Ujian',
            'judul'            => $judul,
            'pesan'            => ($baru ? 'Pendaftaran seminar Anda diterima. ' : '')
                                  . "Jadwal seminar/ujian: {$jadwal->ringkas}. Penguji: {$namaPenguji}." . $ket,
            'id_referensi'     => $p->id_penempatan,
        ]);

        // dosen pembimbing
        if ($p->dosenPembimbing?->id_pengguna) {
            Notifikasi::create([
                'id_pengguna'      => $p->dosenPembimbing->id_pengguna,
                'jenis_notifikasi' => 'Jadwal Ujian',
                'judul'            => $judul,
                'pesan'            => "Seminar {$mhs->pengguna->nama_lengkap} ({$mhs->nim}): {$jadwal->ringkas}. Penguji: {$namaPenguji}.",
                'id_referensi'     => $p->id_penempatan,
            ]);
        }

        // dosen penguji
        if ($p->dosenPenguji?->id_pengguna) {
            Notifikasi::create([
                'id_pengguna'      => $p->dosenPenguji->id_pengguna,
                'jenis_notifikasi' => 'Jadwal Uji',
                'judul'            => $baru ? 'Anda menguji seminar kerja praktik' : 'Jadwal seminar yang Anda uji diubah',
                'pesan'            => "Anda menguji {$mhs->pengguna->nama_lengkap} ({$mhs->nim}): {$jadwal->ringkas}." . $ket,
                'id_referensi'     => $p->id_penempatan,
            ]);
        }
    }
}
