@extends('layouts.app')
@section('title', 'Ganti Password')
@section('judul', 'Ganti Password')
@section('menu') @include('partials.menu_' . strtolower(auth()->user()->role)) @endsection

@section('isi')
    <div class="panel">
        <h3>Akun Saya</h3>
        <table class="rincian">
            <tr><th>Nama</th><td>{{ auth()->user()->nama_lengkap }}</td></tr>
            <tr><th>Email (untuk login)</th><td>{{ auth()->user()->email }}</td></tr>
            <tr><th>Role</th><td>{{ auth()->user()->role }}</td></tr>
        </table>
    </div>

    <form method="POST" action="{{ route('akun.password.ubah') }}" autocomplete="off">
        @csrf @method('PUT')
        <div class="panel">
            <h3>Ubah Password</h3>
            <div class="grup">
                <label for="password_lama">Password Lama</label>
                <input class="input" type="password" id="password_lama" name="password_lama" autocomplete="current-password" required>
                @error('password_lama') <div class="galat-field">{{ $message }}</div> @enderror
            </div>
            <div class="grup">
                <label for="password_baru">Password Baru</label>
                <input class="input" type="password" id="password_baru" name="password_baru" autocomplete="new-password" minlength="8" required>
                <small>Minimal 8 karakter, mengandung huruf dan angka, serta berbeda dengan password lama.</small>
                @error('password_baru') <div class="galat-field">{{ $message }}</div> @enderror
            </div>
            <div class="grup">
                <label for="password_baru_confirmation">Ulangi Password Baru</label>
                <input class="input" type="password" id="password_baru_confirmation" name="password_baru_confirmation" autocomplete="new-password" required>
            </div>
            <label style="font-weight:400;font-size:14px">
                <input type="checkbox" onchange="['password_lama','password_baru','password_baru_confirmation'].forEach(function (id) {
                    document.getElementById(id).type = this.checked ? 'text' : 'password'; }, this)"> Tampilkan password
            </label>
        </div>
        <button class="btn" type="submit">Simpan Password Baru</button>
        <a class="btn btn-abu" href="{{ route('dashboard') }}">Batal</a>
    </form>

    <p style="margin-top:20px;color:#6b7280;font-size:13px">Lupa password lama? Hubungi Tim Akademik, yang dapat mengatur ulang password Anda lewat menu Pengguna &amp; Role.</p>
@endsection
