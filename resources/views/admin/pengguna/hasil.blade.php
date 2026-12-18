@extends('layouts.app')
@section('title', 'Hasil Impor')
@section('judul', 'Hasil Impor Akun')
@section('menu') @include('partials.menu_admin') @endsection

@section('isi')
    <div class="info" style="background:#fef3c7;border-color:#fde68a;color:#92400e">
        <strong>Unduh password awal sekarang.</strong> Password ini hanya ditampilkan di halaman ini dan tidak dapat dilihat lagi setelah Anda keluar.
        Bagikan kepada pemiliknya dan sarankan segera menggantinya.
    </div>

    <p>
        <a class="btn" href="{{ route('admin.pengguna.impor.unduh') }}">Unduh Daftar Akun (CSV)</a>
        <a class="btn btn-abu" href="{{ route('admin.pengguna.index') }}">Ke Daftar Pengguna</a>
    </p>

    <div class="panel">
        <h3>{{ count($hasil) }} akun dibuat</h3>
        <div style="overflow-x:auto">
        <table>
            <tr><th>Baris</th><th>Role</th><th>Nama</th><th>Email</th><th>Password Awal</th></tr>
            @foreach ($hasil as $r)
                <tr>
                    <td>{{ $r['nomor'] }}</td>
                    <td>{{ $r['role'] }}</td>
                    <td>{{ $r['nama'] }}</td>
                    <td>{{ $r['email'] }}</td>
                    <td><code style="font-size:14px">{{ $r['password'] }}</code></td>
                </tr>
            @endforeach
        </table>
        </div>
    </div>
@endsection
