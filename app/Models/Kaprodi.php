<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Kaprodi extends Model
{
    use HasUuids;

    protected $table = 'kaprodi';
    protected $primaryKey = 'id_kaprodi';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['id_pengguna', 'nidn', 'program_studi'];

    public function uniqueIds(): array
    {
        return ['id_kaprodi'];
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }
}
