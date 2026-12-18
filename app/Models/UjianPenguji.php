<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UjianPenguji extends Model
{
    use HasUuids;

    protected $table = 'ujian_penguji';
    protected $primaryKey = 'id_ujian';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['id_penempatan', 'id_dosen_penguji', 'nilai_ujian', 'catatan', 'tanggal_input'];

    protected function casts(): array
    {
        return ['nilai_ujian' => 'decimal:2', 'tanggal_input' => 'datetime'];
    }

    public function uniqueIds(): array
    {
        return ['id_ujian'];
    }

    public function penempatan()
    {
        return $this->belongsTo(PenempatanMagang::class, 'id_penempatan');
    }

    public function dosenPenguji()
    {
        return $this->belongsTo(Dosen::class, 'id_dosen_penguji');
    }
}
