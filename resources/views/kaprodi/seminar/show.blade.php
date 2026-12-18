@extends('layouts.app')
@section('title', 'Periksa Pendaftaran Seminar')
@section('judul', 'Periksa Pendaftaran Seminar')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    <div class="panel">
        <h3>Mahasiswa</h3>
        <table class="rincian">
            <tr><th>Nama</th><td>{{ $p->mahasiswa?->pengguna?->nama_lengkap }} ({{ $p->mahasiswa?->nim }})</td></tr>
            <tr><th>Tempat</th><td>{{ $p->tempat?->nama_instansi }}</td></tr>
            <tr><th>Periode</th><td>{{ $p->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $p->tanggal_selesai?->format('d/m/Y') }}</td></tr>
            <tr><th>Dosen Pembimbing</th><td>{{ $p->dosenPembimbing?->pengguna?->nama_lengkap ?? 'Belum ditetapkan' }}</td></tr>
            <tr><th>Status Pendaftaran</th><td>@include('partials.badge', ['status' => $s->status_seminar])</td></tr>
            <tr><th>Mendaftar</th><td>{{ $s->tanggal_daftar?->format('d/m/Y H:i') }}</td></tr>
        </table>
    </div>

    <div class="panel">
        <h3>Berkas Persyaratan</h3>
        <table class="rincian">
            <tr><th>Persetujuan Pembimbing (ditandatangani)</th>
                <td><a class="btn btn-kecil" target="_blank" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($s->url_persetujuan) }}">Buka {{ $s->nama_persetujuan }}</a></td></tr>
            <tr><th>Formulir Permohonan Seminar</th>
                <td><a class="btn btn-kecil" target="_blank" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($s->url_formulir) }}">Buka {{ $s->nama_formulir }}</a></td></tr>
        </table>
    </div>

    <div class="panel">
        <h3>Laporan Kerja Praktik</h3>
        @forelse ($laporan as $l)
            <div style="padding:6px 0;border-bottom:1px solid #e5e7eb;font-size:14px">
                <strong>{{ $l->judul_laporan }}</strong> @include('partials.badge', ['status' => $l->status_laporan])
                <a class="btn btn-kecil btn-abu" style="margin-left:8px" target="_blank"
                   href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($l->url_berkas) }}">Buka Berkas</a>
            </div>
        @empty
            <div class="kosong">Belum ada laporan.</div>
        @endforelse
    </div>

    @if ($s->status_seminar === 'Diajukan')
        <div class="panel">
            <h3>Terima dan Tetapkan Jadwal</h3>
            <p style="margin-top:0;color:#4b5563;font-size:14px">Jika berkas sudah lengkap, pilih dosen penguji dan tetapkan jadwal seminar tatap muka. Mahasiswa, pembimbing, dan penguji otomatis diberi tahu.</p>
            @include('kaprodi.seminar._jadwal', ['tombol' => 'Terima dan Jadwalkan'])
        </div>

        <div class="panel">
            <h3>Tolak / Minta Dilengkapi</h3>
            <form method="POST" action="{{ route('kaprodi.seminar.tolak', $s->id_seminar) }}">
                @csrf
                <div class="grup">
                    <label for="catatan">Catatan untuk Mahasiswa</label>
                    <textarea class="input" id="catatan" name="catatan" placeholder="Berkas apa yang belum lengkap atau perlu diperbaiki">{{ old('catatan') }}</textarea>
                    @error('catatan') <div class="galat-field">{{ $message }}</div> @enderror
                </div>
                <button class="btn" style="background:#dc2626" type="submit" onclick="return confirm('Tolak pendaftaran ini? Mahasiswa perlu mendaftar ulang.')">Tolak</button>
            </form>
        </div>
    @elseif ($s->status_seminar === 'Diterima')
        <div class="panel">
            <h3>Jadwal Seminar</h3>
            @if ($terkunci)
                <table class="rincian">
                    <tr><th>Penguji</th><td>{{ $p->dosenPenguji?->pengguna?->nama_lengkap }}</td></tr>
                    <tr><th>Jadwal</th><td>{{ $p->jadwalUjian?->ringkas ?? '-' }}</td></tr>
                </table>
                <small style="color:#6b7280">Ujian sudah dinilai, sehingga jadwal dan penguji tidak dapat diubah.</small>
            @else
                <p style="margin-top:0;color:#4b5563;font-size:14px">Ubah penguji atau jadwal bila perlu. Semua pihak diberi tahu lagi.</p>
                @include('kaprodi.seminar._jadwal', ['tombol' => 'Perbarui Jadwal'])
            @endif
        </div>
    @else
        <div class="panel">
            <h3>Hasil</h3>
            <div style="white-space:pre-line;font-size:14px">{{ $s->catatan ?: '-' }}</div>
        </div>
    @endif

    <a class="btn btn-abu" href="{{ route('kaprodi.seminar.index') }}">Kembali</a>
@endsection
