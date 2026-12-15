@extends('layouts.app')
@section('title', 'Dosen Pembimbing')
@section('judul', 'Dosen Pembimbing Kerja Praktik')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    <div class="panel">
        <h3>Penempatan Mahasiswa Prodi Anda</h3>
        @if ($daftar->isEmpty())
            <div class="kosong">Belum ada penempatan. Penempatan dicatat Tim Akademik setelah surat konfirmasi diterima.</div>
        @else
            <div style="overflow-x:auto">
            <table>
                <tr><th>Mahasiswa</th><th>NIM</th><th>Tempat</th><th>Periode</th><th>Pembimbing</th><th>Status</th><th></th></tr>
                @foreach ($daftar as $p)
                    <tr>
                        <td>{{ $p->mahasiswa?->pengguna?->nama_lengkap }}</td>
                        <td>{{ $p->mahasiswa?->nim }}</td>
                        <td>{{ $p->tempat?->nama_instansi }}</td>
                        <td style="white-space:nowrap">{{ $p->tanggal_mulai?->format('d/m/Y') }} - {{ $p->tanggal_selesai?->format('d/m/Y') }}</td>
                        <td>{{ $p->dosenPembimbing?->pengguna?->nama_lengkap ?? '-' }}</td>
                        <td>@include('partials.badge', ['status' => $p->status_magang])</td>
                        <td><a class="btn btn-kecil" href="{{ route('kaprodi.pembimbing.edit', $p->id_penempatan) }}">Ganti</a></td>
                    </tr>
                @endforeach
            </table>
            </div>
        @endif
    </div>
@endsection
