<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_JOURNALS', function (Blueprint $table) {
            $table->id();
            $table->string('journal_code', 25)->unique();
            $table->string('transaction_code', 30)->nullable();
            $table->date('journal_date');
            $table->enum('reference_type', ['sale', 'payment', 'exp', 'asset', 'depr', 'pay', 'bap', 'adj']);
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('reversed_journal_id')->nullable()->constrained('TB_T_JOURNALS')->nullOnDelete();
            $table->string('pic_name', 100)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('TB_M_USERS')->restrictOnDelete();
            $table->boolean('is_balanced')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_JOURNALS');
    }
};
