<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_M_USERS', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('TB_M_ROLES')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('username', 100)->unique();
            $table->string('email', 100)->nullable()->unique();
            $table->string('password', 255);
            $table->enum('employment_type', ['tetap', 'freelance']);
            $table->decimal('base_salary', 14, 2)->default(0);
            $table->string('fingerprint_uid', 50)->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_M_USERS');
    }
};
