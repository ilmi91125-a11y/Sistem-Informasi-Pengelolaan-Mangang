<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ujian_penguji', function (Blueprint $table) {
            $table->uuid('id_ujian')->primary();
            $table->uuid('id_penempatan')->unique();          // 1 penempatan = 1 nilai ujian
            $table->uuid('id_dosen_penguji');
            $table->decimal('nilai_ujian', 5, 2);
            $table->text('catatan')->nullable();
            $table->timestamp('tanggal_input')->useCurrent();

            $table->foreign('id_penempatan')->references('id_penempatan')->on('penempatan_magang')->restrictOnDelete();
            $table->foreign('id_dosen_penguji')->references('id_dosen')->on('dosen')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian_penguji');
    }
};
