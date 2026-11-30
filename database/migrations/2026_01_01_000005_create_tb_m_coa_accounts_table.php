<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_COA_ACCOUNTS', function (Blueprint $table) {
            $table->id();
            $table->string('account_code', 15)->unique();
            $table->string('account_name', 100);
            $table->enum('account_type', ['aset', 'kwj', 'eku', 'pnd', 'bbn']);
            $table->enum('normal_balance', ['D', 'K']);
            $table->text('usage_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_COA_ACCOUNTS');
    }
};
