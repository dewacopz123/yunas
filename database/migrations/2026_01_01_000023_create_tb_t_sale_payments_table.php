<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_SALE_PAYMENTS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('TB_T_SALES')->restrictOnDelete();
            $table->string('payment_code', 50)->unique();
            $table->enum('payment_type', ['dp', 'pelunasan', 'lunas', 'tambahan', 'refund']);
            $table->enum('payment_method', ['kas', 'transfer', 'qris', 'payment_gateway']);
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['pending', 'paid', 'failed', 'expired', 'void'])->default('pending');
            $table->dateTime('paid_at')->nullable();
            $table->string('gateway_order_id', 100)->nullable()->unique();
            $table->string('gateway_token', 255)->nullable();
            $table->enum('source', ['kasir', 'gateway', 'backfill']);
            $table->string('proof_file', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->dateTime('voided_at')->nullable();
            $table->string('void_reason', 191)->nullable();
            $table->string('backfill_key', 40)->nullable()->unique();
            $table->text('note')->nullable();
            $table->foreignId('journal_id')->nullable()->constrained('TB_T_JOURNALS')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_SALE_PAYMENTS');
    }
};
