@extends('layouts.app')
@section('title', 'Dashboard Kaprodi')
@section('judul', 'Dashboard Kaprodi')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    @if (! $kaprodi)
        <div class="info">Profil Kaprodi Anda belum dibuat oleh Tim Akademik. Hubungi administrator.</div>
    @else
        <p style="margin-top:0;color:#4b5563">Program Studi: <strong>{{ $kaprodi->program_studi }}</strong></p>
    @endif

    <div class="kartu-grid">
        <div class="kartu"><div class="label">Pengajuan Menunggu ACC</div><div class="angka">{{ $pengajuanMenunggu }}</div></div>
        <div class="kartu"><div class="label">Surat Konfirmasi Menunggu</div><div class="angka">{{ $konfirmasiMenunggu }}</div></div>
        <div class="kartu"><div class="label">Pendaftaran Seminar Menunggu</div><div class="angka">{{ $seminarMenunggu }}</div></div>
        <div class="kartu"><div class="label">Belum Ada Dosen Penguji</div><div class="angka">{{ $tanpaPenguji }}</div></div>
        <div class="kartu"><div class="label">Mahasiswa Prodi</div><div class="angka">{{ $totalMahasiswa }}</div></div>
        <div class="kartu"><div class="label">Sedang Kerja Praktik</div><div class="angka">{{ $sedangMagang }}</div></div>
    </div>

    <p>
        <a class="btn" href="{{ route('kaprodi.pengajuan.index') }}">ACC Pengajuan ({{ $pengajuanMenunggu }})</a>
        <a class="btn btn-abu" href="{{ route('kaprodi.konfirmasi.index') }}">Surat Konfirmasi ({{ $konfirmasiMenunggu }})</a>
        <a class="btn btn-abu" href="{{ route('kaprodi.seminar.index') }}">Seminar ({{ $seminarMenunggu }})</a>
        <a class="btn btn-abu" href="{{ route('kaprodi.pembimbing.index') }}">Pembimbing &amp; Penguji</a>
    </p>

    <div class="panel">
        <h3>Notifikasi</h3>
        @forelse ($notifikasi as $n)
            <div style="padding:8px 0;border-bottom:1px solid #e5e7eb">
                <strong>{{ $n->judul }}</strong>
                @unless ($n->sudah_dibaca) <span class="badge b-biru">Baru</span> @endunless
                @if ($n->id_referensi && $n->jenis_notifikasi === 'Menunggu Kaprodi')
                    <a href="{{ route('kaprodi.pengajuan.show', $n->id_referensi) }}" style="font-size:13px">Buka</a>
                @elseif ($n->id_referensi && $n->jenis_notifikasi === 'Seminar Baru')
                    <a href="{{ route('kaprodi.seminar.show', $n->id_referensi) }}" style="font-size:13px">Buka</a>
                @elseif ($n->id_referensi && $n->jenis_notifikasi === 'Konfirmasi Baru')
                    <a href="{{ route('kaprodi.konfirmasi.show', $n->id_referensi) }}" style="font-size:13px">Buka</a>
                @endif
                <br><span style="font-size:14px;color:#4b5563">{{ $n->pesan }}</span>
            </div>
        @empty
            <div class="kosong">Belum ada notifikasi.</div>
        @endforelse
    </div>
@endsection
