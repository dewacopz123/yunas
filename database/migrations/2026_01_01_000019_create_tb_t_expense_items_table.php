<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_EXPENSE_ITEMS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained('TB_T_EXPENSES')->cascadeOnDelete();
            $table->foreignId('coa_id')->constrained('TB_M_COA_ACCOUNTS')->restrictOnDelete();
            $table->string('item_name', 100);
            $table->unsignedInteger('qty');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 14, 2);
            $table->boolean('is_verified')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_EXPENSE_ITEMS');
    }
};
