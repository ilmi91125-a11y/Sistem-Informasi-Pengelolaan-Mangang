<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE pengajuan_tempat MODIFY status_pengajuan
            ENUM('Diajukan','Menunggu Kaprodi','Revisi','Disetujui','Ditolak') NOT NULL DEFAULT 'Diajukan'");
    }

    public function down(): void
    {
        DB::statement("UPDATE pengajuan_tempat SET status_pengajuan = 'Diajukan' WHERE status_pengajuan = 'Menunggu Kaprodi'");
        DB::statement("ALTER TABLE pengajuan_tempat MODIFY status_pengajuan
            ENUM('Diajukan','Revisi','Disetujui','Ditolak') NOT NULL DEFAULT 'Diajukan'");
    }
};
