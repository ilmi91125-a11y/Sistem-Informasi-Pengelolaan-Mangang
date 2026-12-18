@extends('layouts.app')
@section('title', 'Seminar Kerja Praktik')
@section('judul', 'Seminar Kerja Praktik')
@section('menu') @include('partials.menu_mahasiswa') @endsection

@section('isi')
    @if (! $penempatan)
        <div class="info">Anda belum memiliki penempatan kerja praktik. Pendaftaran seminar dapat dilakukan setelah penempatan dicatat.</div>
    @else
        <div class="panel">
            <h3>Seminar / Ujian Laporan</h3>
            <table class="rincian">
                <tr><th>Tempat</th><td>{{ $penempatan->tempat?->nama_instansi }}</td></tr>
                <tr><th>Dosen Pembimbing</th><td>{{ $penempatan->dosenPembimbing?->pengguna?->nama_lengkap ?? 'Belum ditetapkan' }}</td></tr>
                <tr><th>Dosen Penguji</th><td>{{ $penempatan->dosenPenguji?->pengguna?->nama_lengkap ?? 'Ditetapkan Kaprodi saat seminar dijadwalkan' }}</td></tr>
                <tr><th>Jadwal</th>
                    <td>@if ($penempatan->jadwalUjian)
                            <strong>{{ $penempatan->jadwalUjian->ringkas }}</strong>
                            @if ($penempatan->jadwalUjian->keterangan)
                                <div style="white-space:pre-line;color:#4b5563;font-size:14px">{{ $penempatan->jadwalUjian->keterangan }}</div>
                            @endif
                        @else
                            <span class="badge b-kuning">Belum dijadwalkan</span>
                            <small style="color:#6b7280">Jadwal ditetapkan Kaprodi setelah pendaftaran Anda diterima. Seminar dilaksanakan tatap muka.</small>
                        @endif</td></tr>
            </table>
        </div>

        <div class="panel">
            <h3>Persyaratan Mendaftar</h3>
            <ul style="list-style:none;padding:0;margin:0;font-size:14px;line-height:1.9">
                <li>{!! $syarat['penempatan'] ? '✅' : '⬜' !!} Penempatan kerja praktik sudah tercatat</li>
                <li>{!! $syarat['laporan'] ? '✅' : '⬜' !!} Laporan kerja praktik sudah diunggah (<a href="{{ route('mahasiswa.laporan.index') }}">menu Laporan</a>)</li>
                <li>{!! $syarat['tanpaPendaftaranAktif'] ? '✅' : '⬜' !!} Tidak ada pendaftaran seminar yang sedang diproses</li>
                <li>⬜ Persetujuan pembimbing yang sudah ditandatangani (dipindai/difoto, diunggah di bawah)</li>
                <li>⬜ Formulir permohonan seminar (diunggah di bawah)</li>
            </ul>
        </div>

        @if ($syarat['boleh'])
            <div class="panel">
                <h3>Daftar Seminar ke Prodi</h3>
                <form method="POST" action="{{ route('mahasiswa.seminar.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="grup">
                        <label for="persetujuan_pembimbing">Persetujuan Pembimbing (sudah ditandatangani) <span style="color:#b91c1c">*</span></label>
                        <input class="input" type="file" id="persetujuan_pembimbing" name="persetujuan_pembimbing" accept=".pdf,.jpg,.jpeg,.png" required>
                        <small>PDF, JPG, atau PNG, maksimal 5 MB.</small>
                        @error('persetujuan_pembimbing') <div class="galat-field">{{ $message }}</div> @enderror
                    </div>
                    <div class="grup">
                        <label for="formulir_seminar">Formulir Permohonan Seminar <span style="color:#b91c1c">*</span></label>
                        <input class="input" type="file" id="formulir_seminar" name="formulir_seminar" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                        <small>PDF, JPG, PNG, DOC, atau DOCX, maksimal 5 MB.</small>
                        @error('formulir_seminar') <div class="galat-field">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn" type="submit">Kirim Pendaftaran</button>
                </form>
            </div>
        @endif

        <h3 style="margin:24px 0 12px">Riwayat Pendaftaran ({{ $daftar->count() }})</h3>
        @forelse ($daftar as $s)
            <div class="panel">
                <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap">
                    <div><strong>Pendaftaran {{ $s->tanggal_daftar?->format('d/m/Y H:i') }}</strong></div>
                    <div>@include('partials.badge', ['status' => $s->status_seminar])</div>
                </div>
                <div style="font-size:14px;margin-top:8px">
                    Persetujuan pembimbing:
                    <a target="_blank" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($s->url_persetujuan) }}">{{ $s->nama_persetujuan }}</a><br>
                    Formulir permohonan:
                    <a target="_blank" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($s->url_formulir) }}">{{ $s->nama_formulir }}</a>
                </div>
                @if ($s->catatan)
                    <div style="margin-top:12px;padding:10px 12px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;font-size:14px">
                        <strong>Catatan Kaprodi</strong>
                        <div style="white-space:pre-line;margin-top:4px">{{ $s->catatan }}</div>
                    </div>
                @endif
                @if ($s->status_seminar === 'Diajukan')
                    <form method="POST" action="{{ route('mahasiswa.seminar.destroy', $s->id_seminar) }}" style="margin-top:12px"
                          onsubmit="return confirm('Hapus pendaftaran ini untuk mengunggah ulang?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-kecil" style="background:#dc2626" type="submit">Hapus</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="panel"><div class="kosong">Belum ada pendaftaran seminar.</div></div>
        @endforelse
    @endif
@endsection
