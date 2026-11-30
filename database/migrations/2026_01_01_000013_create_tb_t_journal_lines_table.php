<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_JOURNAL_LINES', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('TB_T_JOURNALS')->restrictOnDelete();
            $table->foreignId('coa_id')->constrained('TB_M_COA_ACCOUNTS')->restrictOnDelete();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_JOURNAL_LINES');
    }
};
