@extends('layouts.app')
@section('title', 'Pembimbing & Penguji')
@section('judul', 'Dosen Pembimbing dan Penguji')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    <div class="panel">
        <h3>Penempatan Mahasiswa Prodi Anda</h3>
        @if ($daftar->isEmpty())
            <div class="kosong">Belum ada penempatan. Penempatan dicatat Tim Akademik setelah surat konfirmasi diterima.</div>
        @else
            <div style="overflow-x:auto">
            <table>
                <tr><th>Mahasiswa</th><th>NIM</th><th>Tempat</th><th>Pembimbing</th><th>Penguji</th><th>Laporan</th><th>Status</th><th></th></tr>
                @foreach ($daftar as $p)
                    @php $lap = $p->laporan->sortByDesc('tanggal_unggah')->first(); @endphp
                    <tr>
                        <td>{{ $p->mahasiswa?->pengguna?->nama_lengkap }}</td>
                        <td>{{ $p->mahasiswa?->nim }}</td>
                        <td>{{ $p->tempat?->nama_instansi }}</td>
                        <td>{{ $p->dosenPembimbing?->pengguna?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $p->dosenPenguji?->pengguna?->nama_lengkap ?? '-' }}
                            @if ($p->ujian) <br><small style="color:#065f46">sudah menilai</small> @endif
                            @if (! $p->id_dosen_penguji) <br><span class="badge b-kuning">Belum ditetapkan</span> @endif</td>
                        <td>@if ($lap) @include('partials.badge', ['status' => $lap->status_laporan]) @else - @endif</td>
                        <td>@include('partials.badge', ['status' => $p->status_magang])</td>
                        <td><a class="btn btn-kecil" href="{{ route('kaprodi.pembimbing.edit', $p->id_penempatan) }}">Atur</a></td>
                    </tr>
                @endforeach
            </table>
            </div>
        @endif
    </div>
@endsection
