<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_PROMOS', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('content');
            $table->string('color', 20);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_PROMOS');
    }
};
