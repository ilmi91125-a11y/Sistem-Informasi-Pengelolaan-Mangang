<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class KonfirmasiMagang extends Model
{
    use HasUuids;

    protected $table = 'konfirmasi_magang';
    protected $primaryKey = 'id_konfirmasi';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['id_pengajuan', 'nama_berkas', 'url_berkas', 'tanggal_unggah', 'status_konfirmasi', 'id_kaprodi', 'id_dosen_pembimbing', 'catatan', 'tanggal_verifikasi'];

    protected function casts(): array
    {
        return ['tanggal_unggah' => 'datetime', 'tanggal_verifikasi' => 'datetime'];
    }

    public function uniqueIds(): array
    {
        return ['id_konfirmasi'];
    }

    public function pengajuan()
    {
        return $this->belongsTo(PengajuanTempat::class, 'id_pengajuan');
    }

    public function kaprodi()
    {
        return $this->belongsTo(Kaprodi::class, 'id_kaprodi');
    }

    public function dosenPembimbing()
    {
        return $this->belongsTo(Dosen::class, 'id_dosen_pembimbing');
    }
}
