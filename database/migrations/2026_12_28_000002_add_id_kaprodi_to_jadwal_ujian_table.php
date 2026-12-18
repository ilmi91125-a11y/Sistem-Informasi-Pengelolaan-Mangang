<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_ujian', function (Blueprint $table) {
            $table->uuid('id_kaprodi')->nullable()->after('id_dosen_penguji');   // Kaprodi yang menetapkan jadwal
            $table->foreign('id_kaprodi', 'fk_jadwal_kaprodi')
                  ->references('id_kaprodi')->on('kaprodi')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_ujian', function (Blueprint $table) {
            $table->dropForeign('fk_jadwal_kaprodi');
            $table->dropColumn('id_kaprodi');
        });
    }
};
