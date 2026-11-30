<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_AUDIT_LOGS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->string('action', 50);
            $table->string('entity_type', 60);
            $table->unsignedBigInteger('entity_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_AUDIT_LOGS');
    }
};
