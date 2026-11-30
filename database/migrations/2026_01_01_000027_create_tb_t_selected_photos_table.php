<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_SELECTED_PHOTOS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('TB_T_SALES')->cascadeOnDelete();
            $table->foreignId('sale_addon_id')->nullable()->constrained('TB_T_SALE_ADDONS')->nullOnDelete();
            $table->string('file_url', 255);
            $table->enum('selection_type', ['edit', 'print', 'extra_addon']);
            $table->string('print_size', 50)->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->enum('status', ['submitted', 'approved', 'revisi'])->default('submitted');
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_SELECTED_PHOTOS');
    }
};
