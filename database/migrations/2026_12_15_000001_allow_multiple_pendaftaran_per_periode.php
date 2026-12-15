<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran_magang', function (Blueprint $table) {
            // Index biasa dulu, agar foreign key id_mahasiswa tetap punya index
            // setelah unique key gabungan dihapus (MySQL mewajibkannya).
            $table->index('id_mahasiswa', 'idx_pendaftaran_mhs');
            $table->dropUnique('uq_pendaftaran_mhs_periode');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftaran_magang', function (Blueprint $table) {
            $table->unique(['id_mahasiswa', 'periode_magang'], 'uq_pendaftaran_mhs_periode');
            $table->dropIndex('idx_pendaftaran_mhs');
        });
    }
};
