<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_ASSETS', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code', 25)->unique();
            $table->string('asset_name', 100);
            $table->foreignId('requested_by')->constrained('TB_M_USERS')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
            $table->date('acquisition_date')->nullable();
            $table->decimal('acquisition_cost', 14, 2);
            $table->unsignedInteger('useful_life_months');
            $table->enum('status', ['pending', 'aktif', 'rawat', 'non_aktif', 'ditolak'])->default('pending');
            $table->text('rejection_note')->nullable();
            $table->foreignId('journal_id')->nullable()->constrained('TB_T_JOURNALS')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_ASSETS');
    }
};
