@extends('layouts.app')
@section('title', 'Atur Pembimbing & Penguji')
@section('judul', 'Atur Dosen Pembimbing dan Penguji')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    @php $lap = $p->laporan->sortByDesc('tanggal_unggah')->first(); @endphp

    <div class="panel">
        <table class="rincian">
            <tr><th>Mahasiswa</th><td>{{ $p->mahasiswa?->pengguna?->nama_lengkap }} ({{ $p->mahasiswa?->nim }})</td></tr>
            <tr><th>Tempat</th><td>{{ $p->tempat?->nama_instansi }}</td></tr>
            <tr><th>Laporan</th><td>@if ($lap) @include('partials.badge', ['status' => $lap->status_laporan]) @else <span class="badge b-abu">Belum diunggah</span> @endif</td></tr>
        </table>
    </div>

    <form method="POST" action="{{ route('kaprodi.pembimbing.update', $p->id_penempatan) }}">
        @csrf @method('PUT')
        <div class="panel">
            <div class="grup">
                <label for="id_dosen_pembimbing">Dosen Pembimbing</label>
                <select class="input" id="id_dosen_pembimbing" name="id_dosen_pembimbing" required>
                    <option value="">-- Pilih dosen --</option>
                    @foreach ($dosenList as $d)
                        <option value="{{ $d->id_dosen }}" @selected(old('id_dosen_pembimbing', $p->id_dosen_pembimbing) === $d->id_dosen)>{{ $d->pengguna?->nama_lengkap }}</option>
                    @endforeach
                </select>
                @error('id_dosen_pembimbing') <div class="galat-field">{{ $message }}</div> @enderror
            </div>
            <div class="grup">
                <label for="id_dosen_penguji">Dosen Penguji (menguji laporan kerja praktik)</label>
                <select class="input" id="id_dosen_penguji" name="id_dosen_penguji">
                    <option value="">-- Belum ditetapkan --</option>
                    @foreach ($dosenList as $d)
                        <option value="{{ $d->id_dosen }}" @selected(old('id_dosen_penguji', $p->id_dosen_penguji) === $d->id_dosen)>{{ $d->pengguna?->nama_lengkap }}</option>
                    @endforeach
                </select>
                @error('id_dosen_penguji') <div class="galat-field">{{ $message }}</div> @enderror
                <small>Harus berbeda dengan dosen pembimbing. Tidak dapat diganti setelah penguji memberi nilai ujian.</small>
            </div>
        </div>
        <button class="btn" type="submit">Simpan</button>
        <a class="btn btn-abu" href="{{ route('kaprodi.pembimbing.index') }}">Batal</a>
    </form>
@endsection
