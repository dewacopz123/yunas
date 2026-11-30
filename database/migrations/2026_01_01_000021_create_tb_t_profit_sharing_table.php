<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_PROFIT_SHARING', function (Blueprint $table) {
            $table->id();
            $table->char('period_month', 7)->unique();
            $table->decimal('total_revenue', 14, 2)->default(0);
            $table->decimal('total_cash_expense', 14, 2)->default(0);
            $table->decimal('cash_profit', 14, 2)->default(0);
            $table->decimal('owner_share_80', 14, 2)->default(0);
            $table->decimal('manager_share_20', 14, 2)->default(0);
            $table->enum('status', ['draft', 'rugi_tanpa_bagi_hasil', 'final'])->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->date('bap_date')->nullable();
            $table->string('bap_file', 255)->nullable();
            $table->foreignId('journal_id')->nullable()->constrained('TB_T_JOURNALS')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_PROFIT_SHARING');
    }
};
