<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_SALE_CHECKLISTS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('TB_T_SALES')->cascadeOnDelete();
            $table->enum('item_category', ['soft_file', 'cetak', 'busana', 'rias', 'lainnya']);
            $table->string('item_name', 120);
            $table->unsignedInteger('target_qty');
            $table->boolean('is_completed')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_SALE_CHECKLISTS');
    }
};
