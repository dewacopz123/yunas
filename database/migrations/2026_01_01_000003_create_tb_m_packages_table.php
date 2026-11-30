<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_PACKAGES', function (Blueprint $table) {
            $table->id();
            $table->string('product_category', 50);
            $table->string('package_tier', 80);
            $table->text('description')->nullable();
            $table->decimal('current_price', 12, 2);
            $table->unsignedInteger('max_photos_for_edit');
            $table->unsignedInteger('duration_minutes');
            $table->string('image', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_PACKAGES');
    }
};
