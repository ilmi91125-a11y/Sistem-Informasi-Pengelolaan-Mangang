@extends('layouts.app')
@section('title', 'Periksa Surat Konfirmasi')
@section('judul', 'Periksa Surat Konfirmasi')
@section('menu') @include('partials.menu_kaprodi') @endsection

@section('isi')
    @php $mhs = $k->pengajuan?->pendaftaran?->mahasiswa; @endphp

    <div class="panel">
        <h3>Surat Konfirmasi</h3>
        <table class="rincian">
            <tr><th>Mahasiswa</th><td>{{ $mhs?->pengguna?->nama_lengkap }} ({{ $mhs?->nim }})</td></tr>
            <tr><th>Instansi</th><td>{{ $k->pengajuan?->tempat?->nama_instansi }}</td></tr>
            <tr><th>Alamat</th><td>{{ $k->pengajuan?->tempat?->alamat }}</td></tr>
            <tr><th>Rencana</th><td>{{ $k->pengajuan?->rencana_mulai?->format('d/m/Y') }} s.d. {{ $k->pengajuan?->rencana_selesai?->format('d/m/Y') }}</td></tr>
            <tr><th>Diunggah</th><td>{{ $k->tanggal_unggah?->format('d/m/Y H:i') }}</td></tr>
            <tr><th>Status</th><td>@include('partials.badge', ['status' => $k->status_konfirmasi])</td></tr>
            <tr><th>Berkas</th><td><a class="btn btn-kecil" target="_blank"
                href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($k->url_berkas) }}">Buka {{ $k->nama_berkas }}</a></td></tr>
        </table>
    </div>

    @if ($k->status_konfirmasi === 'Diunggah')
        <div class="panel">
            <h3>Keputusan</h3>
            <form method="POST" action="{{ route('kaprodi.konfirmasi.putuskan', $k->id_konfirmasi) }}">
                @csrf
                <div class="opsi">
                    <label><input type="radio" name="keputusan" value="Diterima" @checked(old('keputusan') === 'Diterima') onchange="ubah()" required> Terima</label>
                    <label><input type="radio" name="keputusan" value="Ditolak" @checked(old('keputusan') === 'Ditolak') onchange="ubah()"> Tolak</label>
                </div>
                @error('keputusan') <div class="galat-field">{{ $message }}</div> @enderror

                <div class="grup" id="blok-pembimbing" style="margin-top:12px">
                    <label for="id_dosen_pembimbing">Dosen Pembimbing Kerja Praktik</label>
                    <select class="input" id="id_dosen_pembimbing" name="id_dosen_pembimbing">
                        <option value="">-- Pilih dosen pembimbing --</option>
                        @foreach ($dosenList as $d)
                            <option value="{{ $d->id_dosen }}" @selected(old('id_dosen_pembimbing') === $d->id_dosen)>{{ $d->pengguna?->nama_lengkap }}</option>
                        @endforeach
                    </select>
                    @error('id_dosen_pembimbing') <div class="galat-field">{{ $message }}</div> @enderror
                    <small>Pembimbing ditetapkan sekarang dan ikut tercatat saat Tim Akademik mencatat penempatan.</small>
                </div>

                <div class="grup" id="blok-catatan">
                    <label for="catatan">Catatan <span id="wajib" style="color:#b91c1c;display:none">* wajib jika ditolak</span></label>
                    <textarea class="input" id="catatan" name="catatan" placeholder="Alasan penolakan atau masukan">{{ old('catatan') }}</textarea>
                    @error('catatan') <div class="galat-field">{{ $message }}</div> @enderror
                </div>

                <button class="btn" type="submit" onclick="return confirm('Simpan keputusan? Keputusan tidak dapat diubah.')">Simpan Keputusan</button>
                <a class="btn btn-abu" href="{{ route('kaprodi.konfirmasi.index') }}">Kembali</a>
            </form>
        </div>
        <script>
            function ubah() {
                var p = document.querySelector('input[name="keputusan"]:checked');
                var terima = p && p.value === 'Diterima', tolak = p && p.value === 'Ditolak';
                document.getElementById('blok-pembimbing').style.display = tolak ? 'none' : 'block';
                document.getElementById('wajib').style.display = tolak ? 'inline' : 'none';
                document.getElementById('catatan').required = !!tolak;
                document.getElementById('id_dosen_pembimbing').required = !!terima;
            }
            ubah();
        </script>
    @else
        <div class="panel">
            <h3>Hasil</h3>
            <table class="rincian">
                @if ($k->status_konfirmasi === 'Diterima')
                    <tr><th>Dosen Pembimbing</th><td>{{ $k->dosenPembimbing?->pengguna?->nama_lengkap }}</td></tr>
                @endif
                <tr><th>Catatan</th><td style="white-space:pre-line">{{ $k->catatan ?: '-' }}</td></tr>
                <tr><th>Diputuskan</th><td>{{ $k->tanggal_verifikasi?->format('d/m/Y H:i') }}</td></tr>
            </table>
        </div>
        <a class="btn btn-abu" href="{{ route('kaprodi.konfirmasi.index') }}">Kembali</a>
    @endif
@endsection
