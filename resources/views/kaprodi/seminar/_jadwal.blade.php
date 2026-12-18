{{-- Form penetapan penguji + jadwal. Variabel: $s (pendaftaran seminar), $p (penempatan), $dosenList, $tombol --}}
@php $j = $p->jadwalUjian; @endphp
<form method="POST" action="{{ route('kaprodi.seminar.jadwalkan', $s->id_seminar) }}">
    @csrf
    <div class="grup">
        <label for="id_dosen_penguji">Dosen Penguji</label>
        <select class="input" id="id_dosen_penguji" name="id_dosen_penguji" required>
            <option value="">-- Pilih dosen penguji --</option>
            @foreach ($dosenList as $d)
                <option value="{{ $d->id_dosen }}" @selected(old('id_dosen_penguji', $p->id_dosen_penguji) === $d->id_dosen)
                        @disabled($d->id_dosen === $p->id_dosen_pembimbing)>{{ $d->pengguna?->nama_lengkap }}{{ $d->id_dosen === $p->id_dosen_pembimbing ? ' (pembimbing)' : '' }}</option>
            @endforeach
        </select>
        @error('id_dosen_penguji') <div class="galat-field">{{ $message }}</div> @enderror
    </div>
    <div class="baris" style="grid-template-columns:repeat(3,1fr)">
        <div class="grup">
            <label for="tanggal_ujian">Tanggal Seminar</label>
            <input class="input" type="date" id="tanggal_ujian" name="tanggal_ujian"
                   value="{{ old('tanggal_ujian', $j?->tanggal_ujian?->format('Y-m-d')) }}" required>
            @error('tanggal_ujian') <div class="galat-field">{{ $message }}</div> @enderror
        </div>
        <div class="grup">
            <label for="jam_mulai">Jam Mulai</label>
            <input class="input" type="time" id="jam_mulai" name="jam_mulai" value="{{ old('jam_mulai', $j?->jam_mulai_tampil) }}" required>
            @error('jam_mulai') <div class="galat-field">{{ $message }}</div> @enderror
        </div>
        <div class="grup">
            <label for="jam_selesai">Jam Selesai (opsional)</label>
            <input class="input" type="time" id="jam_selesai" name="jam_selesai" value="{{ old('jam_selesai', $j?->jam_selesai_tampil) }}">
            @error('jam_selesai') <div class="galat-field">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="grup">
        <label for="tempat">Tempat / Ruang</label>
        <input class="input" id="tempat" name="tempat" maxlength="150" value="{{ old('tempat', $j?->tempat) }}"
               placeholder="Contoh: Ruang Sidang Lt. 2 Gedung FST" required>
        @error('tempat') <div class="galat-field">{{ $message }}</div> @enderror
    </div>
    <div class="grup">
        <label for="keterangan">Keterangan (opsional)</label>
        <textarea class="input" id="keterangan" name="keterangan" placeholder="Hal yang perlu disiapkan mahasiswa">{{ old('keterangan', $j?->keterangan) }}</textarea>
        @error('keterangan') <div class="galat-field">{{ $message }}</div> @enderror
    </div>
    <button class="btn" type="submit">{{ $tombol }}</button>
</form>
