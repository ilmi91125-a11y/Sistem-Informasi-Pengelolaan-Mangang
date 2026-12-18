@extends('layouts.app')
@section('title', 'Uji Laporan')
@section('judul', 'Uji Laporan Kerja Praktik')
@section('menu') @include('partials.menu_dosen') @endsection

@section('isi')
    <div class="panel">
        <h3>Mahasiswa</h3>
        <table class="rincian">
            <tr><th>Nama</th><td>{{ $p->mahasiswa?->pengguna?->nama_lengkap }} ({{ $p->mahasiswa?->nim }})</td></tr>
            <tr><th>Program Studi</th><td>{{ $p->mahasiswa?->program_studi }}</td></tr>
            <tr><th>Tempat</th><td>{{ $p->tempat?->nama_instansi }}</td></tr>
            <tr><th>Periode</th><td>{{ $p->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $p->tanggal_selesai?->format('d/m/Y') }}</td></tr>
            <tr><th>Dosen Pembimbing</th><td>{{ $p->dosenPembimbing?->pengguna?->nama_lengkap ?? 'Belum ditetapkan' }}</td></tr>
        </table>
    </div>

    <div class="panel">
        <h3>Jadwal Seminar (ditetapkan Kaprodi)</h3>
        @if ($jadwal)
            <table class="rincian">
                <tr><th>Waktu dan Tempat</th><td><strong>{{ $jadwal->ringkas }}</strong></td></tr>
                @if ($jadwal->keterangan)
                    <tr><th>Keterangan</th><td style="white-space:pre-line">{{ $jadwal->keterangan }}</td></tr>
                @endif
            </table>
        @else
            <div class="kosong">Belum dijadwalkan. Kaprodi menetapkan jadwal setelah mahasiswa mendaftar seminar dan berkasnya diverifikasi.</div>
        @endif
    </div>

    <div class="panel">
        <h3>Laporan yang Diuji</h3>
        @forelse ($laporan as $l)
            <div style="padding:8px 0;border-bottom:1px solid #e5e7eb;font-size:14px">
                <strong>{{ $l->judul_laporan }}</strong>
                @include('partials.badge', ['status' => $l->status_laporan])
                <span style="color:#6b7280">diunggah {{ $l->tanggal_unggah?->format('d/m/Y H:i') }}</span>
                <a class="btn btn-kecil btn-abu" style="margin-left:8px" target="_blank"
                   href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($l->url_berkas) }}">Buka Berkas</a>
                @if ($l->catatan_dosen)
                    <div style="margin-top:6px;white-space:pre-line;color:#4b5563">Catatan pembimbing: {{ $l->catatan_dosen }}</div>
                @endif
            </div>
        @empty
            <div class="kosong">Mahasiswa belum mengunggah laporan.</div>
        @endforelse
    </div>

    <div class="panel">
        <h3>Nilai Ujian</h3>
        @if ($terkunci)
            <div class="info" style="margin-bottom:12px">Nilai akhir sudah ditetapkan dosen pembimbing, sehingga nilai ujian tidak dapat diubah lagi.</div>
            <table class="rincian">
                <tr><th>Nilai Ujian</th><td>{{ $ujian ? number_format($ujian->nilai_ujian, 2, ',', '.') : '-' }}</td></tr>
                <tr><th>Catatan</th><td style="white-space:pre-line">{{ $ujian?->catatan ?: '-' }}</td></tr>
            </table>
        @elseif ($laporan->isEmpty())
            <div class="kosong">Nilai dapat diisi setelah mahasiswa mengunggah laporan dan seminar dilaksanakan.</div>
        @elseif ($alasanNilai)
            <div class="info" style="margin:0">{{ $alasanNilai }}</div>
        @else
            <form method="POST" action="{{ route('dosen.ujian.simpan', $p->id_penempatan) }}">
                @csrf @method('PUT')
                <div class="grup" style="max-width:260px">
                    <label for="nilai_ujian">Nilai Ujian (0-100)</label>
                    <input class="input" type="number" step="0.01" min="0" max="100" id="nilai_ujian" name="nilai_ujian"
                           value="{{ old('nilai_ujian', $ujian?->nilai_ujian) }}" required>
                    @error('nilai_ujian') <div class="galat-field">{{ $message }}</div> @enderror
                </div>
                <div class="grup">
                    <label for="catatan">Catatan Penguji (opsional)</label>
                    <textarea class="input" id="catatan" name="catatan" placeholder="Masukan atau evaluasi untuk dosen pembimbing">{{ old('catatan', $ujian?->catatan) }}</textarea>
                    @error('catatan') <div class="galat-field">{{ $message }}</div> @enderror
                </div>
                <small style="color:#6b7280;display:block;margin-bottom:12px">Nilai ini diteruskan ke dosen pembimbing (bobot 30% dari nilai akhir). Anda dapat memperbaruinya selama nilai akhir belum ditetapkan.</small>
                <button class="btn" type="submit">{{ $ujian ? 'Perbarui Nilai' : 'Simpan Nilai' }}</button>
            </form>
        @endif
    </div>

    <a class="btn btn-abu" href="{{ route('dosen.ujian.index') }}">Kembali</a>
@endsection
