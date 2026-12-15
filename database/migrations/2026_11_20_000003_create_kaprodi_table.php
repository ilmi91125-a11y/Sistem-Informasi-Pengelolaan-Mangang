<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kaprodi', function (Blueprint $table) {
            $table->uuid('id_kaprodi')->primary();
            $table->uuid('id_pengguna')->unique();
            $table->string('nidn', 20)->nullable()->unique();
            $table->string('program_studi', 50);          // harus sama dengan mahasiswa.program_studi

            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
            $table->index('program_studi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kaprodi');
    }
};
