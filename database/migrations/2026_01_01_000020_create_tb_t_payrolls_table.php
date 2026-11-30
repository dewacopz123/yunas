<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_PAYROLLS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('TB_M_USERS')->restrictOnDelete();
            $table->foreignId('kpi_id')->nullable()->constrained('TB_T_KPI_EVALUATIONS')->nullOnDelete();
            $table->char('period_month', 7);
            $table->decimal('base_salary', 14, 2);
            $table->decimal('bonus_a_omzet', 14, 2)->default(0);
            $table->decimal('bonus_b_kpi', 14, 2)->default(0);
            $table->decimal('total_payout', 14, 2);
            $table->date('paid_date')->nullable();
            $table->enum('payment_status', ['draft', 'paid'])->default('draft');
            $table->foreignId('journal_id')->nullable()->constrained('TB_T_JOURNALS')->restrictOnDelete();

            $table->unique(['user_id', 'period_month'], 'uq_payrolls_user_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_PAYROLLS');
    }
};
