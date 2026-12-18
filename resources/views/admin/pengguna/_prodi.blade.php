{{-- Pilihan program studi. Variabel: $id, $terpilih --}}
<select class="input" id="{{ $id }}" name="program_studi" required>
    <option value="">-- Pilih program studi --</option>
    @foreach (\App\Support\Prodi::DAFTAR as $prodi)
        <option value="{{ $prodi }}" @selected($terpilih === $prodi)>{{ $prodi }}</option>
    @endforeach
    @if ($terpilih && ! in_array($terpilih, \App\Support\Prodi::DAFTAR, true))
        <option value="{{ $terpilih }}" selected>{{ $terpilih }} (di luar daftar)</option>
    @endif
</select>
