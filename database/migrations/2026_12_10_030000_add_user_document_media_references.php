<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignUuid('dokumen_ktp_media_id')
                ->nullable()
                ->constrained('media_files')
                ->nullOnDelete();
            $table->foreignUuid('dokumen_legalitas_media_id')
                ->nullable()
                ->constrained('media_files')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dokumen_legalitas_media_id');
            $table->dropConstrainedForeignId('dokumen_ktp_media_id');
        });
    }
};
