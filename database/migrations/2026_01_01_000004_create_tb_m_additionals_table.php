<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_ADDITIONALS', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('category', 50)->nullable();
            $table->decimal('current_price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_ADDITIONALS');
    }
};
