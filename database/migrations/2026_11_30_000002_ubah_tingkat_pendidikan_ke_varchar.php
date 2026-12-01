<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // Hapus check constraint ENUM terlebih dahulu
            DB::statement('ALTER TABLE peserta_profiles DROP CONSTRAINT IF EXISTS peserta_profiles_tingkat_pendidikan_check');
            // Kemudian ubah tipe kolom menjadi VARCHAR agar fleksibel
            DB::statement('ALTER TABLE peserta_profiles ALTER COLUMN tingkat_pendidikan TYPE VARCHAR(255)');
        } else {
            // SQLite doesn't have ENUM type, column is already TEXT/VARCHAR
            Schema::table('peserta_profiles', function (Blueprint $table) {
                $table->string('tingkat_pendidikan')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE peserta_profiles ALTER COLUMN tingkat_pendidikan TYPE ENUM('SD', 'SMP', 'SMA', 'Mahasiswa', 'Umum')");
        } else {
            Schema::table('peserta_profiles', function (Blueprint $table) {
                $table->enum('tingkat_pendidikan', ['SD', 'SMP', 'SMA', 'Mahasiswa', 'Umum'])->nullable()->change();
            });
        }
    }
};
