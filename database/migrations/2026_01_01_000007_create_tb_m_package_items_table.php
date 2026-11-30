<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_PACKAGE_ITEMS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('TB_M_PACKAGES')->cascadeOnDelete();
            $table->enum('item_category', ['soft_file', 'cetak', 'busana', 'rias', 'durasi', 'lain']);
            $table->string('item_name', 120);
            $table->unsignedInteger('default_qty');
            $table->string('print_size_label', 50)->nullable();
            $table->text('note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_PACKAGE_ITEMS');
    }
};
