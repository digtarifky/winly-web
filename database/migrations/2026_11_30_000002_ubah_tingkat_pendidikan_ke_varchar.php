<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Hapus check constraint ENUM terlebih dahulu
        DB::statement('ALTER TABLE peserta_profiles DROP CONSTRAINT IF EXISTS peserta_profiles_tingkat_pendidikan_check');
        // Kemudian ubah tipe kolom menjadi VARCHAR agar fleksibel
        DB::statement('ALTER TABLE peserta_profiles ALTER COLUMN tingkat_pendidikan TYPE VARCHAR(255)');
    }

    public function down(): void
    {
        // Kembalikan ke ENUM asli (hanya untuk rollback)
        DB::statement("ALTER TABLE peserta_profiles ALTER COLUMN tingkat_pendidikan TYPE ENUM('SD', 'SMP', 'SMA', 'Mahasiswa', 'Umum')");
    }
};
