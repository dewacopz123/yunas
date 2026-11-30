<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_EDITING_CAPACITIES', function (Blueprint $table) {
            $table->id();
            $table->string('date_key', 20)->unique();
            $table->date('target_date')->nullable();
            $table->unsignedInteger('capacity');
            $table->string('note', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_EDITING_CAPACITIES');
    }
};
