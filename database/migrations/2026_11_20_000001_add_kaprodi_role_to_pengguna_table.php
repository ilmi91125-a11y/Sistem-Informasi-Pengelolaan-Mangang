<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE pengguna MODIFY role ENUM('Mahasiswa','Dosen','Kaprodi','Admin') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE pengguna MODIFY role ENUM('Mahasiswa','Dosen','Admin') NOT NULL");
    }
};
