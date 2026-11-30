<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_DAILY_TASKS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('TB_M_USERS')->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('TB_T_SALES')->nullOnDelete();
            $table->date('task_date');
            $table->enum('task_type', ['checklist_kpi', 'apresiasi_non_kpi']);
            $table->string('description', 191);
            $table->boolean('is_completed')->default(false);
            $table->enum('verification_status', ['pending', 'approved', 'revisi', 'rejected'])->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->text('review_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_DAILY_TASKS');
    }
};
