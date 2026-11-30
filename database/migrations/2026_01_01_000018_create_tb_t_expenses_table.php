<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_EXPENSES', function (Blueprint $table) {
            $table->id();
            $table->string('expense_code', 25)->unique();
            $table->foreignId('recorded_by')->constrained('TB_M_USERS')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->dateTime('expense_date');
            $table->string('category', 60);
            $table->string('description', 191)->nullable();
            $table->enum('input_source', ['copy_prev', 'new']);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->enum('payment_status', ['belum_bayar', 'dp', 'lunas', 'batal'])->default('belum_bayar');
            $table->string('receipt_file', 255);
            $table->boolean('is_verified')->default(false);
            $table->foreignId('journal_id')->nullable()->constrained('TB_T_JOURNALS')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_EXPENSES');
    }
};
