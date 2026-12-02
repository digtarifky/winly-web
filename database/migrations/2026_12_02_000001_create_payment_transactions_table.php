<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('external_id', 100)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('payment_type', 30);
            $table->unsignedBigInteger('reference_id');
            $table->string('xendit_invoice_id', 120)->nullable()->unique();
            $table->text('invoice_url')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('status', 30)->default('PENDING');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['payment_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
