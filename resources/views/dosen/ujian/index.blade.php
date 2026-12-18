@extends('layouts.app')
@section('title', 'Ujian Laporan')
@section('judul', 'Ujian Laporan Kerja Praktik')
@section('menu') @include('partials.menu_dosen') @endsection

@section('isi')
    <p style="margin-top:0;color:#4b5563">Mahasiswa yang seminar kerja praktiknya Anda uji. Jadwal seminar ditetapkan Kaprodi dan berlangsung tatap muka. Setelah seminar, Anda mencatat nilai di sini, lalu nilai diteruskan ke dosen pembimbing.</p>

    <div class="panel">
        <h3>Mahasiswa yang Saya Uji</h3>
        @if ($daftar->isEmpty())
            <div class="kosong">Belum ada mahasiswa yang ditetapkan Kaprodi untuk Anda uji.</div>
        @else
            <div style="overflow-x:auto">
            <table>
                <tr><th>Mahasiswa</th><th>NIM</th><th>Pembimbing</th><th>Laporan</th><th>Jadwal Seminar</th><th>Nilai Ujian</th><th></th></tr>
                @foreach ($daftar as $p)
                    @php $lap = $p->laporan->sortByDesc('tanggal_unggah')->first(); @endphp
                    <tr>
                        <td>{{ $p->mahasiswa?->pengguna?->nama_lengkap }}</td>
                        <td>{{ $p->mahasiswa?->nim }}</td>
                        <td>{{ $p->dosenPembimbing?->pengguna?->nama_lengkap ?? '-' }}</td>
                        <td>@if ($lap) @include('partials.badge', ['status' => $lap->status_laporan])
                            @else <span class="badge b-abu">Belum ada</span> @endif</td>
                        <td>@if ($p->jadwalUjian) {{ $p->jadwalUjian->ringkas }}
                            @else <span class="badge b-kuning">Belum dijadwalkan Kaprodi</span> @endif</td>
                        <td>@if ($p->ujian) <strong>{{ number_format($p->ujian->nilai_ujian, 2, ',', '.') }}</strong>
                            @else <span class="badge b-kuning">Belum dinilai</span> @endif</td>
                        <td><a class="btn btn-kecil" href="{{ route('dosen.ujian.show', $p->id_penempatan) }}">Buka</a></td>
                    </tr>
                @endforeach
            </table>
            </div>
        @endif
    </div>
@endsection
