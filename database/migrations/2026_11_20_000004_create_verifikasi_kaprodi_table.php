<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi_kaprodi', function (Blueprint $table) {
            $table->uuid('id_verifikasi_kaprodi')->primary();
            $table->uuid('id_pengajuan');
            $table->uuid('id_kaprodi');
            $table->enum('keputusan', ['Disetujui', 'Ditolak', 'Revisi']);
            $table->text('catatan')->nullable();
            $table->timestamp('tanggal_verifikasi')->useCurrent();

            $table->foreign('id_pengajuan')->references('id_pengajuan')->on('pengajuan_tempat')->restrictOnDelete();
            $table->foreign('id_kaprodi')->references('id_kaprodi')->on('kaprodi')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_kaprodi');
    }
};
