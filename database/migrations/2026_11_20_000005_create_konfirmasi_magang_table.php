<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konfirmasi_magang', function (Blueprint $table) {
            $table->uuid('id_konfirmasi')->primary();
            $table->uuid('id_pengajuan');
            $table->string('nama_berkas', 150);
            $table->text('url_berkas');
            $table->timestamp('tanggal_unggah')->useCurrent();
            $table->enum('status_konfirmasi', ['Diunggah', 'Diterima', 'Ditolak'])->default('Diunggah');
            $table->uuid('id_kaprodi')->nullable();               // pemverifikasi
            $table->uuid('id_dosen_pembimbing')->nullable();      // ditetapkan Kaprodi saat menerima
            $table->text('catatan')->nullable();
            $table->timestamp('tanggal_verifikasi')->nullable();

            $table->foreign('id_pengajuan')->references('id_pengajuan')->on('pengajuan_tempat')->restrictOnDelete();
            $table->foreign('id_kaprodi')->references('id_kaprodi')->on('kaprodi')->restrictOnDelete();
            $table->foreign('id_dosen_pembimbing')->references('id_dosen')->on('dosen')->restrictOnDelete();
            $table->index('status_konfirmasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfirmasi_magang');
    }
};
