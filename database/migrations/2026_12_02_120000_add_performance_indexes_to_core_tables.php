<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->index('user_id', 'competitions_user_id_idx');
            $table->index('status', 'competitions_status_idx');
            $table->index(['user_id', 'created_at'], 'competitions_user_id_created_at_idx');
        });

        Schema::table('competition_fields', function (Blueprint $table) {
            $table->index('competition_id', 'competition_fields_competition_id_idx');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->index('user_id', 'registrations_user_id_idx');
            $table->index('competition_field_id', 'registrations_competition_field_id_idx');
            $table->index('status_pembayaran', 'registrations_status_pembayaran_idx');
            $table->index(['competition_field_id', 'status_pembayaran'], 'registrations_field_status_idx');
        });

        if (Schema::hasTable('peserta_profiles')) {
            Schema::table('peserta_profiles', function (Blueprint $table) {
                $table->index('user_id', 'peserta_profiles_user_id_idx');
            });
        }

        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->index('user_id', 'payment_transactions_user_id_idx');
                $table->index(['payment_type', 'reference_id', 'status'], 'payment_transactions_type_ref_status_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->dropIndex('payment_transactions_type_ref_status_idx');
                $table->dropIndex('payment_transactions_user_id_idx');
            });
        }

        if (Schema::hasTable('peserta_profiles')) {
            Schema::table('peserta_profiles', function (Blueprint $table) {
                $table->dropIndex('peserta_profiles_user_id_idx');
            });
        }

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex('registrations_field_status_idx');
            $table->dropIndex('registrations_status_pembayaran_idx');
            $table->dropIndex('registrations_competition_field_id_idx');
            $table->dropIndex('registrations_user_id_idx');
        });

        Schema::table('competition_fields', function (Blueprint $table) {
            $table->dropIndex('competition_fields_competition_id_idx');
        });

        Schema::table('competitions', function (Blueprint $table) {
            $table->dropIndex('competitions_user_id_created_at_idx');
            $table->dropIndex('competitions_status_idx');
            $table->dropIndex('competitions_user_id_idx');
        });
    }
};
