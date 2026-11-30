<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('TB_T_SALES', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 25)->unique();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('TB_M_CUSTOMERS')->restrictOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('TB_M_PACKAGES')->nullOnDelete();
            $table->foreignId('handled_by')->constrained('TB_M_USERS')->restrictOnDelete();
            $table->enum('order_source', ['web_booking', 'walk_in']);
            $table->string('package_name_snapshot', 120);
            $table->decimal('price_snapshot', 12, 2);
            $table->date('session_date')->nullable();
            $table->time('session_time')->nullable();
            $table->enum('process_status', ['belum_foto', 'pilih_foto', 'siap_edit', 'edit', 'cetak', 'selesai', 'batal'])->default('belum_foto');
            $table->enum('edit_selection_status', ['draft', 'submitted', 'approved', 'revisi'])->nullable();
            $table->timestamp('editing_queued_at')->nullable();
            $table->timestamp('editing_completed_at')->nullable();
            $table->string('drive_link_raw', 255)->nullable();
            $table->string('drive_link_result', 255)->nullable();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('additional_fee', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->enum('payment_status', ['belum_bayar', 'dp', 'lunas', 'batal'])->default('belum_bayar');
            $table->dateTime('revenue_recognized_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('TB_T_SALES');
    }
};
