<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_APP_SETTINGS', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('TB_M_USERS')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_APP_SETTINGS');
    }
};
