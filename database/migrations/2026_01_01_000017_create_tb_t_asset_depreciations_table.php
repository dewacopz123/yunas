<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_ASSET_DEPRECIATIONS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('TB_M_ASSETS')->restrictOnDelete();
            $table->foreignId('journal_id')->nullable()->constrained('TB_T_JOURNALS')->restrictOnDelete();
            $table->char('period_month', 7);
            $table->decimal('depreciation_amount', 12, 2);
            $table->decimal('accumulated_amount', 14, 2);
            $table->decimal('book_value', 14, 2);

            $table->unique(['asset_id', 'period_month'], 'uq_asset_depreciations_asset_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_ASSET_DEPRECIATIONS');
    }
};
