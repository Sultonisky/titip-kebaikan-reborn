<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('lpya_report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('lpya_students')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->string('academic_year', 9);
            $table->decimal('avg_score', 5, 2)->nullable();
            $table->unsignedTinyInteger('ekskul_count')->nullable();
            $table->unsignedTinyInteger('attendance_count')->nullable();
            $table->unsignedBigInteger('parent_income')->nullable();
            $table->decimal('final_score', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(
                ['student_id', 'semester', 'academic_year'],
                'lpya_report_cards_unique'
            );
            $table->index(['student_id', 'academic_year'], 'lpya_report_cards_student_year_idx');
            $table->index(['academic_year', 'semester'], 'lpya_report_cards_period_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lpya_report_cards');
    }
};
