@extends('layouts.app')
@section('title', 'Impor Akun')
@section('judul', 'Impor Akun dari Excel')
@section('menu') @include('partials.menu_admin') @endsection

@section('isi')
    <div class="panel">
        <h3>Langkah</h3>
        <ol style="margin:0;padding-left:20px;line-height:1.9;font-size:14px">
            <li>Unduh templat Excel, lalu isi lembar <strong>Akun</strong> mulai dari baris 2 (satu akun per baris).</li>
            <li>Simpan sebagai <strong>.xlsx</strong> (atau .csv), lalu unggah di bawah.</li>
            <li>Sistem memeriksa semua baris dan menampilkan <strong>pratinjau</strong> sebelum akun dibuat.</li>
            <li>Setelah dikonfirmasi, akun dibuat dan <strong>password awal</strong> dapat diunduh (hanya tampil sekali).</li>
        </ol>
        <p style="margin:14px 0 0"><a class="btn" href="{{ route('admin.pengguna.impor.templat') }}">Unduh Templat Excel</a></p>
    </div>

    <div class="panel">
        <h3>Unggah Berkas</h3>
        <form method="POST" action="{{ route('admin.pengguna.impor.periksa') }}" enctype="multipart/form-data">
            @csrf
            <div class="grup">
                <label for="berkas">Berkas Excel (.xlsx) atau CSV, maksimal 2 MB dan {{ $maksBaris }} baris</label>
                <input class="input" type="file" id="berkas" name="berkas" accept=".xlsx,.csv" required>
                @error('berkas') <div class="galat-field">{{ $message }}</div> @enderror
            </div>
            <button class="btn" type="submit">Periksa Berkas</button>
            <a class="btn btn-abu" href="{{ route('admin.pengguna.index') }}">Batal</a>
        </form>
    </div>

    <div class="panel">
        <h3>Kolom yang Diisi</h3>
        <div style="overflow-x:auto">
        <table>
            <tr><th>Kolom</th><th>Mahasiswa</th><th>Dosen</th><th>Kaprodi</th><th>Admin</th><th>Keterangan</th></tr>
            <tr><td>role</td><td>wajib</td><td>wajib</td><td>wajib</td><td>wajib</td><td>Mahasiswa, Dosen, Kaprodi, atau Admin</td></tr>
            <tr><td>nama_lengkap</td><td>wajib</td><td>wajib</td><td>wajib</td><td>wajib</td><td></td></tr>
            <tr><td>email</td><td>wajib</td><td>wajib</td><td>wajib</td><td>wajib</td><td>untuk login, harus unik</td></tr>
            <tr><td>no_telepon</td><td>-</td><td>-</td><td>-</td><td>-</td><td>opsional</td></tr>
            <tr><td>password</td><td>-</td><td>-</td><td>-</td><td>-</td><td>opsional, minimal 8 karakter; kosong = dibuatkan otomatis</td></tr>
            <tr><td>nim</td><td>wajib</td><td></td><td></td><td></td><td>unik</td></tr>
            <tr><td>program_studi</td><td>wajib</td><td></td><td>wajib</td><td></td><td>pilih: Sistem Informasi atau Matematika</td></tr>
            <tr><td>angkatan</td><td>wajib</td><td></td><td></td><td></td><td>tahun, mis. 2024</td></tr>
            <tr><td>nidn_dosen_pa</td><td>wajib</td><td></td><td></td><td></td><td>NIDN dosen PA (sudah ada di sistem atau ada barisnya di berkas)</td></tr>
            <tr><td>nidn</td><td></td><td>wajib</td><td>opsional</td><td></td><td>unik</td></tr>
            <tr><td>bidang_keahlian</td><td></td><td>opsional</td><td></td><td></td><td></td></tr>
        </table>
        </div>
        <small style="color:#6b7280;display:block;margin-top:8px">Tip: bila mahasiswa dan dosen PA-nya diimpor bersamaan, cukup tulis baris dosennya di berkas yang sama. Bila ada satu baris yang bermasalah, tidak ada akun yang dibuat.</small>
    </div>
@endsection
