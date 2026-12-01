<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->foreignUuid('poster_media_id')
                ->nullable()
                ->constrained('media_files')
                ->nullOnDelete();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignUuid('bukti_follow_media_id')
                ->nullable()
                ->constrained('media_files')
                ->nullOnDelete();
            $table->foreignUuid('bukti_share_media_id')
                ->nullable()
                ->constrained('media_files')
                ->nullOnDelete();
            $table->foreignUuid('bukti_komentar_media_id')
                ->nullable()
                ->constrained('media_files')
                ->nullOnDelete();
            $table->foreignUuid('payment_proof_media_id')
                ->nullable()
                ->constrained('media_files')
                ->nullOnDelete();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignUuid('payment_proof_media_id')
                ->nullable()
                ->constrained('media_files')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_proof_media_id');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_proof_media_id');
            $table->dropConstrainedForeignId('bukti_komentar_media_id');
            $table->dropConstrainedForeignId('bukti_share_media_id');
            $table->dropConstrainedForeignId('bukti_follow_media_id');
        });

        Schema::table('competitions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('poster_media_id');
        });
    }
};
