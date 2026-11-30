<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_RESCHEDULE_REQUESTS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->unique()->constrained('TB_T_SALES')->cascadeOnDelete();
            $table->date('old_schedule_date');
            $table->time('old_schedule_time');
            $table->date('new_schedule_date');
            $table->time('new_schedule_time');
            $table->text('reason')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_RESCHEDULE_REQUESTS');
    }
};
