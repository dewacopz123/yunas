<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_CUSTOMERS', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 25)->unique();
            $table->string('email', 100)->nullable();
            $table->string('portal_password', 255)->nullable();
            $table->enum('source', ['web_booking', 'walk_in']);
            $table->unsignedBigInteger('legacy_user_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_CUSTOMERS');
    }
};
