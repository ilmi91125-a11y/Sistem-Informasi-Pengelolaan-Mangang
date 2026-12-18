<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class JadwalUjian extends Model
{
    use HasUuids;

    protected $table = 'jadwal_ujian';
    protected $primaryKey = 'id_jadwal';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_penempatan', 'id_dosen_penguji', 'id_kaprodi', 'tanggal_ujian',
        'jam_mulai', 'jam_selesai', 'tempat', 'keterangan',
    ];

    protected function casts(): array
    {
        return ['tanggal_ujian' => 'date', 'created_at' => 'datetime'];
    }

    public function uniqueIds(): array
    {
        return ['id_jadwal'];
    }

    public function penempatan()
    {
        return $this->belongsTo(PenempatanMagang::class, 'id_penempatan');
    }

    public function dosenPenguji()
    {
        return $this->belongsTo(Dosen::class, 'id_dosen_penguji');
    }


    public function kaprodi()
    {
        return $this->belongsTo(Kaprodi::class, 'id_kaprodi');
    }

    /** Jam tanpa detik, mis. "09:00". */
    public function getJamMulaiTampilAttribute(): string
    {
        return substr((string) $this->jam_mulai, 0, 5);
    }

    public function getJamSelesaiTampilAttribute(): ?string
    {
        return $this->jam_selesai ? substr((string) $this->jam_selesai, 0, 5) : null;
    }

    /** Ringkasan satu baris, mis. "20/12/2026, 09:00 - 11:00 di Ruang Sidang A". */
    public function getRingkasAttribute(): string
    {
        $jam = $this->jam_mulai_tampil . ($this->jam_selesai_tampil ? ' - ' . $this->jam_selesai_tampil : '');

        return $this->tanggal_ujian->format('d/m/Y') . ', ' . $jam . ' di ' . $this->tempat;
    }
}
