@extends('layouts.app')
@section('title', 'Surat Konfirmasi')
@section('judul', 'Surat Konfirmasi Kerja Praktik')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
        @foreach ($semuaStatus as $s)
            <a class="btn btn-kecil {{ $status === $s ? '' : 'btn-abu' }}"
               href="{{ route('kaprodi.konfirmasi.index', ['status' => $s]) }}">{{ $s }} ({{ $jumlah[$s] ?? 0 }})</a>
        @endforeach
        <a class="btn btn-kecil {{ $status === 'semua' ? '' : 'btn-abu' }}"
           href="{{ route('kaprodi.konfirmasi.index', ['status' => 'semua']) }}">Semua ({{ $jumlah->sum() }})</a>
    </div>

    <div class="panel">
        @if ($daftar->isEmpty())
            <div class="kosong">Tidak ada surat konfirmasi dengan status ini.</div>
        @else
            <div style="overflow-x:auto">
            <table>
                <tr><th>Mahasiswa</th><th>NIM</th><th>Instansi</th><th>Diunggah</th><th>Status</th><th>Pembimbing</th><th></th></tr>
                @foreach ($daftar as $k)
                    <tr>
                        <td>{{ $k->pengajuan?->pendaftaran?->mahasiswa?->pengguna?->nama_lengkap }}</td>
                        <td>{{ $k->pengajuan?->pendaftaran?->mahasiswa?->nim }}</td>
                        <td>{{ $k->pengajuan?->tempat?->nama_instansi }}</td>
                        <td>{{ $k->tanggal_unggah?->format('d/m/Y') }}</td>
                        <td>@include('partials.badge', ['status' => $k->status_konfirmasi])</td>
                        <td>{{ $k->dosenPembimbing?->pengguna?->nama_lengkap ?? '-' }}</td>
                        <td><a class="btn btn-kecil" href="{{ route('kaprodi.konfirmasi.show', $k->id_konfirmasi) }}">{{ $k->status_konfirmasi === 'Diunggah' ? 'Periksa' : 'Detail' }}</a></td>
                    </tr>
                @endforeach
            </table>
            </div>
        @endif
    </div>
@endsection
