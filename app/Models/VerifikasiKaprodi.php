<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class VerifikasiKaprodi extends Model
{
    use HasUuids;

    protected $table = 'verifikasi_kaprodi';
    protected $primaryKey = 'id_verifikasi_kaprodi';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['id_pengajuan', 'id_kaprodi', 'keputusan', 'catatan', 'tanggal_verifikasi'];

    protected function casts(): array
    {
        return ['tanggal_verifikasi' => 'datetime'];
    }

    public function uniqueIds(): array
    {
        return ['id_verifikasi_kaprodi'];
    }

    public function pengajuan()
    {
        return $this->belongsTo(PengajuanTempat::class, 'id_pengajuan');
    }

    public function kaprodi()
    {
        return $this->belongsTo(Kaprodi::class, 'id_kaprodi');
    }
}
