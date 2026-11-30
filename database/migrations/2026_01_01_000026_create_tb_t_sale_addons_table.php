<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_SALE_ADDONS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('TB_T_SALES')->cascadeOnDelete();
            $table->foreignId('additional_id')->constrained('TB_M_ADDITIONALS')->restrictOnDelete();
            $table->string('item_name_snapshot', 120);
            $table->unsignedInteger('qty');
            $table->decimal('unit_price_snapshot', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->enum('request_source', ['kasir', 'portal_customer']);
            $table->enum('request_status', ['approved', 'pending', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_SALE_ADDONS');
    }
};
