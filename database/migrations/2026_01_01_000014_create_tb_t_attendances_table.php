<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_ATTENDANCES', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('TB_M_USERS')->restrictOnDelete();
            $table->date('attendance_date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->enum('sync_source', ['adms', 'manual_retry']);
            $table->enum('status', ['hadir', 'izin', 'alpha', 'libur']);

            $table->unique(['user_id', 'attendance_date'], 'uq_attendances_user_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_ATTENDANCES');
    }
};
