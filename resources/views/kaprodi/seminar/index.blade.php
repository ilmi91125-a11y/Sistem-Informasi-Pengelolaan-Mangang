@extends('layouts.app')
@section('title', 'Seminar Kerja Praktik')
@section('judul', 'Pendaftaran Seminar Kerja Praktik')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
        @foreach ($semuaStatus as $st)
            <a class="btn btn-kecil {{ $status === $st ? '' : 'btn-abu' }}"
               href="{{ route('kaprodi.seminar.index', ['status' => $st]) }}">{{ $st }} ({{ $jumlah[$st] ?? 0 }})</a>
        @endforeach
        <a class="btn btn-kecil {{ $status === 'semua' ? '' : 'btn-abu' }}"
           href="{{ route('kaprodi.seminar.index', ['status' => 'semua']) }}">Semua ({{ $jumlah->sum() }})</a>
    </div>

    <div class="panel">
        @if ($daftar->isEmpty())
            <div class="kosong">Tidak ada pendaftaran dengan status ini.</div>
        @else
            <div style="overflow-x:auto">
            <table>
                <tr><th>Mahasiswa</th><th>NIM</th><th>Mendaftar</th><th>Pembimbing</th><th>Penguji</th><th>Jadwal</th><th>Status</th><th></th></tr>
                @foreach ($daftar as $s)
                    @php $p = $s->penempatan; @endphp
                    <tr>
                        <td>{{ $p?->mahasiswa?->pengguna?->nama_lengkap }}</td>
                        <td>{{ $p?->mahasiswa?->nim }}</td>
                        <td>{{ $s->tanggal_daftar?->format('d/m/Y') }}</td>
                        <td>{{ $p?->dosenPembimbing?->pengguna?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $p?->dosenPenguji?->pengguna?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $p?->jadwalUjian?->ringkas ?? '-' }}</td>
                        <td>@include('partials.badge', ['status' => $s->status_seminar])</td>
                        <td><a class="btn btn-kecil" href="{{ route('kaprodi.seminar.show', $s->id_seminar) }}">{{ $s->status_seminar === 'Diajukan' ? 'Periksa' : 'Detail' }}</a></td>
                    </tr>
                @endforeach
            </table>
            </div>
        @endif
    </div>
@endsection
