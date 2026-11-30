<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_PROMO_SHARES', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_id')->constrained('TB_M_PROMOS')->restrictOnDelete();
            $table->foreignId('sale_id')->constrained('TB_T_SALES')->cascadeOnDelete();
            $table->string('phone_number', 30)->nullable();
            $table->foreignId('shared_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->timestamp('shared_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_PROMO_SHARES');
    }
};
