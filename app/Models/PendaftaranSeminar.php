<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PendaftaranSeminar extends Model
{
    use HasUuids;

    protected $table = 'pendaftaran_seminar';
    protected $primaryKey = 'id_seminar';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_penempatan', 'tanggal_daftar', 'nama_persetujuan', 'url_persetujuan',
        'nama_formulir', 'url_formulir', 'status_seminar', 'id_kaprodi', 'catatan', 'tanggal_verifikasi',
    ];

    protected function casts(): array
    {
        return ['tanggal_daftar' => 'datetime', 'tanggal_verifikasi' => 'datetime'];
    }

    public function uniqueIds(): array
    {
        return ['id_seminar'];
    }

    public function penempatan()
    {
        return $this->belongsTo(PenempatanMagang::class, 'id_penempatan');
    }

    public function kaprodi()
    {
        return $this->belongsTo(Kaprodi::class, 'id_kaprodi');
    }
}
