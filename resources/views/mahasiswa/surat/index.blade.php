@extends('layouts.app')
@section('title', 'Surat Kerja Praktik')
@section('judul', 'Surat Kerja Praktik')
@section('menu') @include('partials.menu_mahasiswa') @endsection

@section('isi')
    @forelse ($daftar as $p)
        @php $surat = $p->surat; @endphp
        <div class="panel">
            <h3>{{ $p->tempat?->nama_instansi }}</h3>
            <table class="rincian">
                <tr><th>Periode</th><td>{{ $p->pendaftaran?->periode_magang }}</td></tr>
                <tr><th>Status Surat</th>
                    <td>@if ($surat) @include('partials.badge', ['status' => $surat->status_surat])
                        @else <span class="badge b-abu">Belum diminta</span> @endif</td></tr>
                @if ($surat?->nomor_surat)
                    <tr><th>Nomor Surat</th><td>{{ $surat->nomor_surat }}</td></tr>
                @endif
                @if ($surat?->status_surat === 'Perlu Dilengkapi' && $surat->catatan)
                    <tr><th>Catatan Akademik</th><td style="white-space:pre-line">{{ $surat->catatan }}</td></tr>
                @endif
            </table>

            @if (! $surat)
                <form method="POST" action="{{ route('mahasiswa.surat.store', $p->id_pengajuan) }}" style="margin-top:14px"
                      onsubmit="return confirm('Ajukan permohonan surat kerja praktik?')">
                    @csrf
                    <button class="btn" type="submit">Ajukan Surat Kerja Praktik</button>
                </form>
            @elseif ($surat->status_surat === 'Perlu Dilengkapi')
                <form method="POST" action="{{ route('mahasiswa.surat.lengkapi', $p->id_pengajuan) }}" enctype="multipart/form-data" style="margin-top:14px">
                    @csrf
                    <div class="grup">
                        <label>Unggah Kelengkapan (PDF/DOC/DOCX, maks. 5 MB per berkas)</label>
                        <input class="input" type="file" name="berkas_tambahan[]" multiple accept=".pdf,.doc,.docx" required>
                        @error('berkas_tambahan') <div class="galat-field">{{ $message }}</div> @enderror
                        @error('berkas_tambahan.*') <div class="galat-field">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn" type="submit">Kirim Kelengkapan</button>
                </form>
            @elseif ($surat->status_surat === 'Selesai' && $surat->url_berkas)
                <p style="margin-top:14px"><a class="btn" target="_blank"
                    href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($surat->url_berkas) }}">Unduh Surat</a></p>
            @endif

            @if ($surat?->status_surat === 'Selesai')
                @php
                    $konf = $p->konfirmasi->sortByDesc('tanggal_unggah');
                    $terakhir = $konf->first();
                    $boleh = ! $konf->whereIn('status_konfirmasi', ['Diunggah', 'Diterima'])->count();
                @endphp
                <hr style="border:0;border-top:1px solid #e5e7eb;margin:18px 0">
                <h3 style="font-size:15px">Surat Konfirmasi dari Instansi</h3>
                <p style="font-size:14px;color:#4b5563;margin:0 0 10px">Setelah menerima surat kerja praktik, bawa ke instansi. Unggah surat konfirmasi (balasan/penerimaan) dari instansi untuk diverifikasi Kaprodi.</p>

                @if ($terakhir)
                    <table class="rincian">
                        <tr><th>Status</th><td>@include('partials.badge', ['status' => $terakhir->status_konfirmasi])</td></tr>
                        <tr><th>Berkas</th><td><a target="_blank" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($terakhir->url_berkas) }}">{{ $terakhir->nama_berkas }}</a>
                            <span style="color:#6b7280">({{ $terakhir->tanggal_unggah?->format('d/m/Y') }})</span></td></tr>
                        @if ($terakhir->status_konfirmasi === 'Diterima')
                            <tr><th>Dosen Pembimbing</th><td>{{ $terakhir->dosenPembimbing?->pengguna?->nama_lengkap }}</td></tr>
                        @endif
                        @if ($terakhir->catatan)
                            <tr><th>Catatan Kaprodi</th><td style="white-space:pre-line">{{ $terakhir->catatan }}</td></tr>
                        @endif
                    </table>
                    @if ($terakhir->status_konfirmasi === 'Diunggah')
                        <form method="POST" action="{{ route('mahasiswa.konfirmasi.destroy', $terakhir->id_konfirmasi) }}" style="margin-top:12px"
                              onsubmit="return confirm('Hapus unggahan ini untuk mengunggah ulang?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-kecil" style="background:#dc2626" type="submit">Hapus Unggahan</button>
                        </form>
                    @endif
                @endif

                @if ($boleh)
                    <form method="POST" action="{{ route('mahasiswa.konfirmasi.store', $p->id_pengajuan) }}" enctype="multipart/form-data" style="margin-top:14px">
                        @csrf
                        <div class="grup">
                            <label>Berkas Surat Konfirmasi (PDF/JPG/PNG/DOC/DOCX, maks. 5 MB)</label>
                            <input class="input" type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                            @error('berkas') <div class="galat-field">{{ $message }}</div> @enderror
                        </div>
                        <button class="btn" type="submit">Unggah Surat Konfirmasi</button>
                    </form>
                @endif
            @endif
        </div>
    @empty
        <div class="panel">
            <div class="kosong">Belum ada pengajuan yang disetujui Kaprodi. Surat dapat diminta setelah pengajuan Anda disetujui dosen PA dan Kaprodi.</div>
        </div>
    @endforelse
@endsection
