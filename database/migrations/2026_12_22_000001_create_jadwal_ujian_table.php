<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_ujian', function (Blueprint $table) {
            $table->uuid('id_jadwal')->primary();
            $table->uuid('id_penempatan')->unique();           // 1 penempatan = 1 jadwal ujian aktif
            $table->uuid('id_dosen_penguji');                  // penguji yang menetapkan jadwal
            $table->date('tanggal_ujian');
            $table->time('jam_mulai');
            $table->time('jam_selesai')->nullable();
            $table->string('tempat', 150);                     // ruang / lokasi / tautan pertemuan
            $table->text('keterangan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_penempatan')->references('id_penempatan')->on('penempatan_magang')->restrictOnDelete();
            $table->foreign('id_dosen_penguji')->references('id_dosen')->on('dosen')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_ujian');
    }
};
