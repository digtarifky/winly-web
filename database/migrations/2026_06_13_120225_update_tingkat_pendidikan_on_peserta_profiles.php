<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('peserta_profiles', function (Blueprint $table) {
            $table->string('tingkat_pendidikan')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('peserta_profiles', function (Blueprint $table) {
            $table->enum('tingkat_pendidikan', ['SD', 'SMP', 'SMA', 'Mahasiswa', 'Umum'])->nullable()->change();
        });
    }
};