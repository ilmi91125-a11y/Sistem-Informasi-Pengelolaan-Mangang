<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran_seminar', function (Blueprint $table) {
            $table->uuid('id_seminar')->primary();
            $table->uuid('id_penempatan');
            $table->timestamp('tanggal_daftar')->useCurrent();
            $table->string('nama_persetujuan', 150);              // persetujuan pembimbing yang sudah ditandatangani
            $table->text('url_persetujuan');
            $table->string('nama_formulir', 150);                 // formulir permohonan seminar
            $table->text('url_formulir');
            $table->enum('status_seminar', ['Diajukan', 'Diterima', 'Ditolak'])->default('Diajukan');
            $table->uuid('id_kaprodi')->nullable();               // pemverifikasi
            $table->text('catatan')->nullable();
            $table->timestamp('tanggal_verifikasi')->nullable();

            $table->foreign('id_penempatan')->references('id_penempatan')->on('penempatan_magang')->restrictOnDelete();
            $table->foreign('id_kaprodi')->references('id_kaprodi')->on('kaprodi')->restrictOnDelete();
            $table->index('status_seminar');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_seminar');
    }
};
