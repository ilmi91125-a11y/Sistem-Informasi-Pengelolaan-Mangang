@php
    $warna = match ($status ?? '') {
        'Diajukan', 'Diproses', 'Menunggu', 'Diunggah', 'Menunggu Kaprodi' => 'b-kuning',
        'Disetujui', 'Selesai', 'Ditanggapi', 'Diperiksa', 'Terdaftar', 'Diterima' => 'b-hijau',
        'Ditolak', 'Dibatalkan' => 'b-merah',
        'Revisi', 'Perlu Dilengkapi' => 'b-biru',
        default => 'b-abu',
    };
@endphp
<span class="badge {{ $warna }}">{{ $status ?: '-' }}</span>
