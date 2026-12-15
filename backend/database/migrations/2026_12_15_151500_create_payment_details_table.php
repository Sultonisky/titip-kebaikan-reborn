<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('donation_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('payment_type')->nullable();  // e.g. bank_transfer, qris
            $table->string('bank')->nullable();          // e.g. bsi, bca
            $table->string('va_number')->nullable();
            $table->string('qr_code_url')->nullable();
            $table->timestamp('expiry_time')->nullable();
            $table->string('transaction_status')->nullable(); // raw Midtrans status
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_details');
    }
};
