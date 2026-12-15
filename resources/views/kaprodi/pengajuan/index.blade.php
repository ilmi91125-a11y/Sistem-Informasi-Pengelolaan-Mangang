@extends('layouts.app')
@section('title', 'ACC Pengajuan')
@section('judul', 'ACC Pengajuan Kerja Praktik')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    <p style="margin-top:0;color:#4b5563">Pengajuan mahasiswa <strong>{{ $kaprodi->program_studi }}</strong> yang sudah disetujui dosen PA.</p>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
        @foreach ($semuaStatus as $s)
            <a class="btn btn-kecil {{ $status === $s ? '' : 'btn-abu' }}"
               href="{{ route('kaprodi.pengajuan.index', ['status' => $s]) }}">{{ $s }} ({{ $jumlah[$s] ?? 0 }})</a>
        @endforeach
        <a class="btn btn-kecil {{ $status === 'semua' ? '' : 'btn-abu' }}"
           href="{{ route('kaprodi.pengajuan.index', ['status' => 'semua']) }}">Semua ({{ $jumlah->sum() }})</a>
    </div>

    <div class="panel">
        @if ($daftar->isEmpty())
            <div class="kosong">Tidak ada pengajuan dengan status ini.</div>
        @else
            <div style="overflow-x:auto">
            <table>
                <tr><th>Mahasiswa</th><th>NIM</th><th>Tempat Kerja Praktik</th><th>Tanggal</th><th>Status</th><th></th></tr>
                @foreach ($daftar as $p)
                    <tr>
                        <td>{{ $p->pendaftaran?->mahasiswa?->pengguna?->nama_lengkap }}</td>
                        <td>{{ $p->pendaftaran?->mahasiswa?->nim }}</td>
                        <td>{{ $p->tempat?->nama_instansi }}</td>
                        <td>{{ $p->tanggal_pengajuan?->format('d/m/Y') }}</td>
                        <td>@include('partials.badge', ['status' => $p->status_pengajuan])</td>
                        <td><a class="btn btn-kecil" href="{{ route('kaprodi.pengajuan.show', $p->id_pengajuan) }}">{{ $p->status_pengajuan === 'Menunggu Kaprodi' ? 'Periksa' : 'Detail' }}</a></td>
                    </tr>
                @endforeach
            </table>
            </div>
        @endif
    </div>
@endsection
