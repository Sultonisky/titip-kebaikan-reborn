<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpyaReportCard extends Model
{
    protected $fillable = [
        'student_id',
        'semester',
        'academic_year',
        'avg_score',
        'ekskul_count',
        'attendance_count',
        'parent_income',
        'final_score',
        'notes',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(LpyaStudent::class, 'student_id');
    }

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'avg_score' => 'decimal:2',
            'ekskul_count' => 'integer',
            'attendance_count' => 'integer',
            'parent_income' => 'integer',
            'final_score' => 'decimal:2',
        ];
    }
}
