@extends('layouts.app')
@section('title', 'Ganti Pembimbing')
@section('judul', 'Ganti Dosen Pembimbing')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    <div class="panel">
        <table class="rincian">
            <tr><th>Mahasiswa</th><td>{{ $p->mahasiswa?->pengguna?->nama_lengkap }} ({{ $p->mahasiswa?->nim }})</td></tr>
            <tr><th>Tempat</th><td>{{ $p->tempat?->nama_instansi }}</td></tr>
            <tr><th>Pembimbing Saat Ini</th><td>{{ $p->dosenPembimbing?->pengguna?->nama_lengkap ?? '-' }}</td></tr>
        </table>
    </div>

    <form method="POST" action="{{ route('kaprodi.pembimbing.update', $p->id_penempatan) }}">
        @csrf @method('PUT')
        <div class="panel">
            <div class="grup">
                <label for="id_dosen_pembimbing">Dosen Pembimbing Baru</label>
                <select class="input" id="id_dosen_pembimbing" name="id_dosen_pembimbing" required>
                    <option value="">-- Pilih dosen --</option>
                    @foreach ($dosenList as $d)
                        <option value="{{ $d->id_dosen }}" @selected(old('id_dosen_pembimbing', $p->id_dosen_pembimbing) === $d->id_dosen)>{{ $d->pengguna?->nama_lengkap }}</option>
                    @endforeach
                </select>
                @error('id_dosen_pembimbing') <div class="galat-field">{{ $message }}</div> @enderror
            </div>
        </div>
        <button class="btn" type="submit">Simpan</button>
        <a class="btn btn-abu" href="{{ route('kaprodi.pembimbing.index') }}">Batal</a>
    </form>
@endsection
