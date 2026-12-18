<?php

namespace App\Http\Controllers;

use App\Models\Bimbingan;
use App\Models\Dosen;
use App\Models\KonfirmasiMagang;
use App\Models\LaporanMagang;
use App\Models\PendaftaranSeminar;
use App\Models\Mahasiswa;
use App\Models\Notifikasi;
use App\Models\PengajuanTempat;
use App\Models\PenempatanMagang;
use App\Models\SuratMagang;
use App\Models\TempatMagang;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Arahkan ke dashboard sesuai role pengguna. */
    public function index(Request $request)
    {
        return match ($request->user()->role) {
            'Mahasiswa' => redirect()->route('mahasiswa.dashboard'),
            'Dosen'     => redirect()->route('dashboard.dosen'),
            'Kaprodi'   => redirect()->route('dashboard.kaprodi'),
            default     => redirect()->route('dashboard.admin'),
        };
    }

    public function mahasiswa(Request $request)
    {
        $user = $request->user();
        $mhs  = $user->mahasiswa;          // bisa null jika profil belum dibuat
        $id   = $mhs?->id_mahasiswa;

        $pengajuan = $id ? PengajuanTempat::with('tempat')
            ->whereHas('pendaftaran', fn ($q) => $q->where('id_mahasiswa', $id))
            ->latest('tanggal_pengajuan')->first() : null;

        $penempatan = $id ? PenempatanMagang::with(['tempat', 'jadwalUjian'])
            ->where('id_mahasiswa', $id)->latest('created_at')->first() : null;

        $surat = $id ? SuratMagang::whereHas('pengajuan.pendaftaran',
            fn ($q) => $q->where('id_mahasiswa', $id))
            ->latest('tanggal_pengajuan')->first() : null;

        $jumlahBimbingan = $id ? Bimbingan::whereHas('penempatan',
            fn ($q) => $q->where('id_mahasiswa', $id))->count() : 0;

        $jumlahLaporan = $id ? LaporanMagang::whereHas('penempatan',
            fn ($q) => $q->where('id_mahasiswa', $id))->count() : 0;

        $notifikasi = Notifikasi::where('id_pengguna', $user->id_pengguna)
            ->latest('created_at')->take(5)->get();
        $this->tandaiDibaca($notifikasi);

        return view('dashboard.mahasiswa', compact(
            'user', 'mhs', 'pengajuan', 'penempatan', 'surat',
            'jumlahBimbingan', 'jumlahLaporan', 'notifikasi'
        ));
    }

    public function dosen(Request $request)
    {
        $user  = $request->user();
        $dosen = $user->dosen;
        $id    = $dosen?->id_dosen;

        $mahasiswaPa = $id ? Mahasiswa::where('id_dosen_pa', $id)->count() : 0;

        $pengajuanMenunggu = $id ? PengajuanTempat::where('status_pengajuan', 'Diajukan')
            ->whereHas('pendaftaran.mahasiswa', fn ($q) => $q->where('id_dosen_pa', $id))
            ->count() : 0;

        $mahasiswaBimbingan = $id ? PenempatanMagang::where('id_dosen_pembimbing', $id)
            ->where('status_magang', 'Berjalan')->count() : 0;

        $bimbinganMenunggu = $id ? Bimbingan::where('status_bimbingan', 'Menunggu')
            ->whereHas('penempatan', fn ($q) => $q->where('id_dosen_pembimbing', $id))
            ->count() : 0;

        $ujianDijadwalkan = $id ? PenempatanMagang::where('id_dosen_penguji', $id)
            ->whereHas('jadwalUjian')->whereDoesntHave('ujian')->count() : 0;

        $ujianMenunggu = $id ? PenempatanMagang::where('id_dosen_penguji', $id)
            ->whereDoesntHave('ujian')->count() : 0;

        $belumDinilai = $id ? PenempatanMagang::where('id_dosen_pembimbing', $id)
            ->whereDoesntHave('penilaian')->count() : 0;

        $laporanMenunggu = $id ? LaporanMagang::where('status_laporan', 'Diunggah')
            ->whereHas('penempatan', fn ($q) => $q->where('id_dosen_pembimbing', $id))
            ->count() : 0;

        $pengajuanTerbaru = $id ? PengajuanTempat::with(['pendaftaran.mahasiswa.pengguna', 'tempat'])
            ->whereHas('pendaftaran.mahasiswa', fn ($q) => $q->where('id_dosen_pa', $id))
            ->latest('tanggal_pengajuan')->take(5)->get() : collect();

        $notifikasi = Notifikasi::where('id_pengguna', $user->id_pengguna)
            ->latest('created_at')->take(5)->get();
        $this->tandaiDibaca($notifikasi);

        return view('dashboard.dosen', compact(
            'user', 'dosen', 'mahasiswaPa', 'pengajuanMenunggu',
            'mahasiswaBimbingan', 'laporanMenunggu', 'bimbinganMenunggu', 'belumDinilai', 'ujianMenunggu', 'ujianDijadwalkan', 'pengajuanTerbaru', 'notifikasi'
        ));
    }

    public function admin(Request $request)
    {
        $user = $request->user();

        $totalDosen      = Dosen::count();
        $totalMahasiswa  = Mahasiswa::count();
        $pengajuanMasuk  = PengajuanTempat::where('status_pengajuan', 'Diajukan')->count();
        $suratDiproses   = SuratMagang::where('status_surat', 'Diproses')->count();
        $tempatUsulan    = TempatMagang::where('sumber_data', 'Mahasiswa')->where('status_aktif', false)->count();
        $tanpaPembimbing = PenempatanMagang::whereNull('id_dosen_pembimbing')
            ->where('status_magang', 'Berjalan')->count();

        $pengajuanTerbaru = PengajuanTempat::with(['pendaftaran.mahasiswa.pengguna', 'tempat'])
            ->latest('tanggal_pengajuan')->take(5)->get();

        $notifikasi = Notifikasi::where('id_pengguna', $user->id_pengguna)
            ->latest('created_at')->take(6)->get();
        $this->tandaiDibaca($notifikasi);

        return view('dashboard.admin', compact(
            'user', 'totalDosen', 'totalMahasiswa', 'pengajuanMasuk', 'suratDiproses',
            'tempatUsulan', 'tanpaPembimbing', 'pengajuanTerbaru', 'notifikasi'
        ));
    }

    public function kaprodi(Request $request)
    {
        $user    = $request->user();
        $kaprodi = $user->kaprodi;
        $prodi   = $kaprodi?->program_studi;

        $pengajuanMenunggu = $prodi ? PengajuanTempat::where('status_pengajuan', 'Menunggu Kaprodi')
            ->whereHas('pendaftaran.mahasiswa', fn ($q) => $q->where('program_studi', $prodi))->count() : 0;

        $konfirmasiMenunggu = $prodi ? KonfirmasiMagang::where('status_konfirmasi', 'Diunggah')
            ->whereHas('pengajuan.pendaftaran.mahasiswa', fn ($q) => $q->where('program_studi', $prodi))->count() : 0;

        $tanpaPenguji = $prodi ? PenempatanMagang::where('status_magang', 'Berjalan')->whereNull('id_dosen_penguji')
            ->whereHas('mahasiswa', fn ($q) => $q->where('program_studi', $prodi))->count() : 0;

        $seminarMenunggu = $prodi ? PendaftaranSeminar::where('status_seminar', 'Diajukan')
            ->whereHas('penempatan.mahasiswa', fn ($q) => $q->where('program_studi', $prodi))->count() : 0;

        $totalMahasiswa = $prodi ? Mahasiswa::where('program_studi', $prodi)->count() : 0;

        $sedangMagang = $prodi ? PenempatanMagang::where('status_magang', 'Berjalan')
            ->whereHas('mahasiswa', fn ($q) => $q->where('program_studi', $prodi))->count() : 0;

        $notifikasi = Notifikasi::where('id_pengguna', $user->id_pengguna)
            ->latest('created_at')->take(6)->get();
        $this->tandaiDibaca($notifikasi);

        return view('dashboard.kaprodi', compact(
            'user', 'kaprodi', 'pengajuanMenunggu', 'konfirmasiMenunggu',
            'totalMahasiswa', 'sedangMagang', 'tanpaPenguji', 'seminarMenunggu', 'notifikasi'
        ));
    }

    /**
     * Tandai notifikasi yang ditampilkan sebagai dibaca, kecuali yang punya halaman tujuan
     * (itu ditandai saat halaman tujuannya dibuka). Badge "Baru" tetap tampil pada render ini.
     */
    private function tandaiDibaca($notifikasi): void
    {
        $adaTujuan = ['Hasil Verifikasi', 'Pengajuan Baru', 'Pengajuan Direvisi',
                      'Status Surat', 'Permohonan Surat', 'Surat Dilengkapi',
                      'Bimbingan Baru', 'Tanggapan Bimbingan',
                      'Laporan Baru', 'Hasil Laporan', 'Nilai Magang',
                      'Menunggu Kaprodi', 'Konfirmasi Baru', 'Hasil Konfirmasi',
                      'Penguji Baru', 'Nilai Penguji', 'Jadwal Ujian',
                      'Seminar Baru', 'Hasil Seminar', 'Jadwal Uji'];

        $ids = $notifikasi->where('sudah_dibaca', false)
            ->reject(fn ($n) => in_array($n->jenis_notifikasi, $adaTujuan, true))
            ->pluck('id_notifikasi');

        if ($ids->isNotEmpty()) {
            Notifikasi::whereIn('id_notifikasi', $ids)->update(['sudah_dibaca' => true]);
        }
    }
}
