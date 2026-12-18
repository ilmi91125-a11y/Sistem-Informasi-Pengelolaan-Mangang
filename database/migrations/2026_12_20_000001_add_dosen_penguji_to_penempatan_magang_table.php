<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penempatan_magang', function (Blueprint $table) {
            $table->uuid('id_dosen_penguji')->nullable()->after('id_dosen_pembimbing');   // ditetapkan Kaprodi
            $table->foreign('id_dosen_penguji', 'fk_penempatan_penguji')
                  ->references('id_dosen')->on('dosen')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('penempatan_magang', function (Blueprint $table) {
            $table->dropForeign('fk_penempatan_penguji');
            $table->dropColumn('id_dosen_penguji');
        });
    }
};
