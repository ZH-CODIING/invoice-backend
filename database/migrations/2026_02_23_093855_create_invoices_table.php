<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taxpayer_id')->constrained('taxpayers');
            $table->string('invoice_number')->unique();
            $table->enum('invoice_type', ['388', '383', '381', '382']); // 388: Standard, 383: Simplified
            $table->dateTime('invoice_date');
            $table->dateTime('due_date')->nullable();
            $table->enum('status', ['draft', 'submitted', 'cleared', 'rejected', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('vat_amount', 12, 2);
            $table->decimal('total', 12, 2);
            $table->string('customer_vat_number')->nullable();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('customer_city')->nullable();
            $table->string('customer_street')->nullable();
            $table->string('customer_building_number')->nullable();
            $table->string('customer_postal_code')->nullable();
            $table->text('notes')->nullable();
            $table->string('uuid')->unique();
            $table->string('invoice_hash')->nullable();
            $table->string('qr_code')->nullable();
            $table->text('zatca_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};