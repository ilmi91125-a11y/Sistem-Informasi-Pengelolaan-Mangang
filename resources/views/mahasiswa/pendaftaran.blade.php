@extends('layouts.app')
@section('title', 'Pendaftaran Kerja Praktik')
@section('judul', 'Pendaftaran Kerja Praktik')
@section('menu') @include('partials.menu_mahasiswa') @endsection

@section('isi')
    @php
        // Rentang periode mengikuti PendaftaranController: tahun berjalan sampai 2 tahun ke depan
        $awal = $tahunSekarang ?? now()->year;
        $akhir = $tahunMaksimal ?? ($awal + 2);
        $terdaftar = $daftar->pluck('periode_magang')->all();
    @endphp

    <div class="panel">
        <h3>Daftar Kerja Praktik Baru</h3>
        <form method="POST" action="{{ route('mahasiswa.pendaftaran.store') }}">
            @csrf
            <div class="grup">
                <label for="periode_magang">Periode Kerja Praktik</label>
                <select class="input" id="periode_magang" name="periode_magang" required>
                    <option value="">-- Pilih periode --</option>
                    @for ($t = $awal; $t <= $akhir; $t++)
                        @php $nilai = $t . '/' . ($t + 1); @endphp
                        <option value="{{ $nilai }}"
                                @selected(old('periode_magang') === $nilai)
                                @disabled(in_array($nilai, $terdaftar, true))>{{ $nilai }}{{ in_array($nilai, $terdaftar, true) ? ' (sudah terdaftar)' : '' }}</option>
                    @endfor
                </select>
                @error('periode_magang') <div class="galat-field">{{ $message }}</div> @enderror
                <small>Pilih tahun ajaran pelaksanaan. Satu mahasiswa hanya dapat mendaftar satu kali per periode.</small>
            </div>
            <button class="btn" type="submit">Daftar</button>
        </form>
    </div>

    <div class="panel">
        <h3>Riwayat Pendaftaran</h3>
        @if ($daftar->isEmpty())
            <div class="kosong">Belum ada pendaftaran.</div>
        @else
            <table>
                <tr><th>Periode</th><th>Tanggal Daftar</th><th>Status</th></tr>
                @foreach ($daftar as $d)
                    <tr>
                        <td>{{ $d->periode_magang }}</td>
                        <td>{{ $d->tanggal_daftar->format('d/m/Y') }}</td>
                        <td>@include('partials.badge', ['status' => $d->status_pendaftaran])</td>
                    </tr>
                @endforeach
            </table>
            <p style="margin-top:14px"><a class="btn btn-kecil" href="{{ route('mahasiswa.pengajuan.create') }}">Ajukan Tempat Kerja Praktik</a></p>
        @endif
    </div>
@endsection
