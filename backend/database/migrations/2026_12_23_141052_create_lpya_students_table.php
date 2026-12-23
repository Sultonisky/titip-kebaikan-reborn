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
        Schema::create('lpya_students', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('gender', ['L', 'P']);
            $table->string('nis', 20)->nullable();
            $table->enum('jenjang', ['SD', 'SMP', 'SMA']);
            $table->unsignedTinyInteger('kelas');
            $table->string('school_name', 150)->nullable();
            $table->string('academic_year', 9);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['jenjang', 'kelas', 'academic_year'], 'lpya_students_class_year_idx');
            $table->index('academic_year', 'lpya_students_year_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lpya_students');
    }
};
