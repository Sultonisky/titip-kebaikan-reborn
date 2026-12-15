<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->restrictOnDelete();
            $table->foreignId('donor_id')->nullable()->constrained('donors')->nullOnDelete();
            $table->string('order_id')->unique();
            $table->string('no_ref')->unique()->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('type', ['one_time', 'monthly'])->default('one_time');
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'completed', 'failed', 'expired'])->default('pending');
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('agreement_accepted')->default(false);
            $table->timestamp('agreement_accepted_at')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status']);
            $table->index('status');
            $table->index('donor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
