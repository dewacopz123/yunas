<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_KPI_EVALUATIONS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('TB_M_USERS')->restrictOnDelete();
            $table->foreignId('evaluator_id')->constrained('TB_M_USERS')->restrictOnDelete();
            $table->char('period_month', 7);
            $table->decimal('base_score', 5, 2)->default(0);
            $table->decimal('appreciation_pts', 5, 2)->default(0);
            $table->decimal('total_score', 5, 2)->default(0);
            $table->enum('objection_status', ['none', 'open', 'resolved'])->default('none');
            $table->boolean('major_violation')->default(false);
            $table->enum('status', ['draft', 'revisi', 'approved'])->default('draft');
            $table->dateTime('objection_deadline')->nullable();

            $table->unique(['user_id', 'period_month'], 'uq_kpi_evaluations_user_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_KPI_EVALUATIONS');
    }
};
