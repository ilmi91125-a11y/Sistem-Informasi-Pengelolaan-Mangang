@extends('layouts.app')
@section('title', 'Pratinjau Impor')
@section('judul', 'Pratinjau Impor Akun')
@section('menu') @include('partials.menu_admin') @endsection

@section('isi')
    <p style="margin-top:0;color:#4b5563">Berkas: <strong>{{ $namaFile }}</strong></p>

    <div class="kartu-grid">
        <div class="kartu"><div class="label">Baris Data</div><div class="angka">{{ count($hasil['baris']) }}</div></div>
        <div class="kartu"><div class="label">Siap Diimpor</div><div class="angka" style="color:#065f46">{{ $hasil['jumlah_valid'] }}</div></div>
        <div class="kartu"><div class="label">Bermasalah</div><div class="angka" style="color:{{ $hasil['jumlah_galat'] ? '#b91c1c' : '#12306b' }}">{{ $hasil['jumlah_galat'] }}</div></div>
    </div>

    @foreach ($hasil['galat_umum'] as $g)
        <div class="flash flash-err">{{ $g }}</div>
    @endforeach

    @if ($hasil['baris'])
        <div class="panel">
            <div style="overflow-x:auto">
            <table>
                <tr><th>Baris</th><th>Role</th><th>Nama</th><th>Email</th><th>Data Lain</th><th>Status</th></tr>
                @foreach ($hasil['baris'] as $b)
                    @php
                        $d = $b['data'];
                        $lain = array_filter([
                            $d['nim'] ? 'NIM ' . $d['nim'] : null,
                            $d['nidn'] ? 'NIDN ' . $d['nidn'] : null,
                            $d['program_studi'] ?: null,
                            $d['angkatan'] ? 'angkatan ' . $d['angkatan'] : null,
                            $d['nidn_dosen_pa'] ? 'PA: ' . $d['nidn_dosen_pa'] : null,
                        ]);
                    @endphp
                    <tr style="{{ $b['galat'] ? 'background:#fef2f2' : '' }}">
                        <td>{{ $b['nomor'] }}</td>
                        <td>{{ $d['role'] }}</td>
                        <td>{{ $d['nama_lengkap'] }}</td>
                        <td>{{ $d['email'] }}</td>
                        <td style="font-size:13px">{{ implode(', ', $lain) }}</td>
                        <td>@if ($b['galat'])
                                <span class="badge b-merah">Bermasalah</span>
                                <ul style="margin:6px 0 0;padding-left:18px;font-size:13px;color:#991b1b">
                                    @foreach ($b['galat'] as $g) <li>{{ $g }}</li> @endforeach
                                </ul>
                            @else <span class="badge b-hijau">OK</span> @endif</td>
                    </tr>
                @endforeach
            </table>
            </div>
        </div>
    @endif

    @if ($hasil['jumlah_galat'] === 0 && $hasil['baris'])
        <form method="POST" action="{{ route('admin.pengguna.impor.simpan') }}"
              onsubmit="return confirm('Buat {{ count($hasil['baris']) }} akun sekarang? Prosesnya bisa beberapa saat, jangan tutup halaman.')">
            @csrf
            <button class="btn" type="submit">Impor {{ count($hasil['baris']) }} Akun</button>
            <a class="btn btn-abu" href="{{ route('admin.pengguna.impor') }}">Batal</a>
        </form>
    @else
        <div class="info">Perbaiki baris yang bermasalah pada berkas Excel Anda (nomor baris sesuai baris di Excel), lalu unggah ulang. Tidak ada akun yang dibuat sebelum semua baris benar.</div>
        <a class="btn" href="{{ route('admin.pengguna.impor') }}">Unggah Ulang</a>
    @endif
@endsection
