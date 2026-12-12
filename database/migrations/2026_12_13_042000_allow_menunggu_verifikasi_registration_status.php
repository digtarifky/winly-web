<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE registrations DROP CONSTRAINT IF EXISTS registrations_status_pembayaran_check');
        DB::statement(
            "ALTER TABLE registrations ADD CONSTRAINT registrations_status_pembayaran_check
            CHECK (status_pembayaran IN ('menunggu', 'menunggu_verifikasi', 'sukses', 'gagal'))"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::table('registrations')
            ->where('status_pembayaran', 'menunggu_verifikasi')
            ->update(['status_pembayaran' => 'menunggu']);

        DB::statement('ALTER TABLE registrations DROP CONSTRAINT IF EXISTS registrations_status_pembayaran_check');
        DB::statement(
            "ALTER TABLE registrations ADD CONSTRAINT registrations_status_pembayaran_check
            CHECK (status_pembayaran IN ('menunggu', 'sukses', 'gagal'))"
        );
    }
};
