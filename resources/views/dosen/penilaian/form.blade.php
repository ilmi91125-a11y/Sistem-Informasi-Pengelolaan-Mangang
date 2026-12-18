@extends('layouts.app')
@section('title', 'Beri Nilai')
@section('judul', 'Beri Nilai Kerja Praktik')
@section('menu') @include('partials.menu_dosen') @endsection

@section('isi')
    <div class="panel">
        <table class="rincian">
            <tr><th>Mahasiswa</th><td>{{ $p->mahasiswa?->pengguna?->nama_lengkap }} ({{ $p->mahasiswa?->nim }})</td></tr>
            <tr><th>Tempat</th><td>{{ $p->tempat?->nama_instansi }}</td></tr>
            <tr><th>Periode</th><td>{{ $p->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $p->tanggal_selesai?->format('d/m/Y') }}</td></tr>
            <tr><th>Status</th><td>@include('partials.badge', ['status' => $p->status_magang])</td></tr>
            <tr><th>Dosen Penguji</th><td>{{ $p->dosenPenguji?->pengguna?->nama_lengkap ?? 'Belum ditetapkan Kaprodi' }}</td></tr>
            <tr><th>Jadwal Ujian</th><td>{{ $p->jadwalUjian?->ringkas ?? 'Belum dijadwalkan Kaprodi' }}</td></tr>
        </table>
    </div>

    @unless ($laporanDiterima)
        <div class="info">Catatan: laporan mahasiswa ini belum berstatus Diperiksa (diterima). Anda tetap dapat memberi nilai, tetapi sebaiknya laporan diperiksa terlebih dahulu.</div>
    @endunless

    @if ($ujian)
        <div class="panel" style="background:#f0fdf4;border-color:#bbf7d0">
            <h3>Nilai dari Dosen Penguji</h3>
            <div style="font-size:24px;font-weight:700;color:#065f46">{{ number_format($ujian->nilai_ujian, 2, ',', '.') }}</div>
            @if ($ujian->catatan) <div style="white-space:pre-line;font-size:14px;margin-top:6px">{{ $ujian->catatan }}</div> @endif
            <small style="color:#6b7280">Diinput {{ $ujian->tanggal_input?->format('d/m/Y H:i') }}. Kolom nilai penguji di bawah terisi otomatis dan boleh Anda sesuaikan.</small>
        </div>
    @elseif ($p->id_dosen_penguji)
        <div class="info">Dosen penguji belum memberi nilai. Anda dapat menunggu, atau mengisi nilai penguji secara manual bila nilainya sudah Anda terima.</div>
    @else
        <div class="info">Dosen penguji belum ditetapkan Kaprodi. Isi nilai penguji secara manual bila sudah Anda terima.</div>
    @endif

    <form method="POST" action="{{ route('dosen.penilaian.simpan', $p->id_penempatan) }}">
        @csrf @method('PUT')
        <div class="panel">
            <div class="baris" style="grid-template-columns:repeat(3,1fr)">
                <div class="grup">
                    <label for="nilai_instansi">Nilai Instansi ({{ $bobotInstansi }}%)</label>
                    <input class="input" type="number" step="0.01" min="0" max="100" id="nilai_instansi" name="nilai_instansi"
                           value="{{ old('nilai_instansi', $nilai?->nilai_instansi) }}" oninput="hitung()" required>
                    @error('nilai_instansi') <div class="galat-field">{{ $message }}</div> @enderror
                </div>
                <div class="grup">
                    <label for="nilai_dosen">Nilai Dosen Pembimbing ({{ $bobotDosen }}%)</label>
                    <input class="input" type="number" step="0.01" min="0" max="100" id="nilai_dosen" name="nilai_dosen"
                           value="{{ old('nilai_dosen', $nilai?->nilai_dosen) }}" oninput="hitung()" required>
                    @error('nilai_dosen') <div class="galat-field">{{ $message }}</div> @enderror
                </div>
                <div class="grup">
                    <label for="nilai_penguji">Nilai Dosen Penguji ({{ $bobotPenguji }}%)</label>
                    <input class="input" type="number" step="0.01" min="0" max="100" id="nilai_penguji" name="nilai_penguji"
                           value="{{ old('nilai_penguji', $nilai?->nilai_penguji ?? $ujian?->nilai_ujian) }}" oninput="hitung()" required>
                    @error('nilai_penguji') <div class="galat-field">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="grup">
                <label>Nilai Akhir (otomatis)</label>
                <div style="font-size:24px;font-weight:700;color:#12306b" id="akhir">-</div>
                <small>Nilai akhir = {{ $bobotInstansi }}% instansi + {{ $bobotDosen }}% dosen pembimbing + {{ $bobotPenguji }}% dosen penguji.</small>
            </div>
            <div class="grup">
                <label for="catatan">Catatan (opsional)</label>
                <textarea class="input" id="catatan" name="catatan">{{ old('catatan', $nilai?->catatan) }}</textarea>
                @error('catatan') <div class="galat-field">{{ $message }}</div> @enderror
            </div>
        </div>
        <button class="btn" type="submit">Simpan Nilai</button>
        <a class="btn btn-abu" href="{{ route('dosen.penilaian.index') }}">Batal</a>
    </form>

    <script>
        var BI = {{ $bobotInstansi }} / 100, BD = {{ $bobotDosen }} / 100, BP = {{ $bobotPenguji }} / 100;
        function hitung() {
            var i = parseFloat(document.getElementById('nilai_instansi').value);
            var d = parseFloat(document.getElementById('nilai_dosen').value);
            var u = parseFloat(document.getElementById('nilai_penguji').value);
            var el = document.getElementById('akhir');
            el.textContent = (isNaN(i) || isNaN(d) || isNaN(u)) ? '-' : (i * BI + d * BD + u * BP).toFixed(2).replace('.', ',');
        }
        hitung();
    </script>
@endsection
