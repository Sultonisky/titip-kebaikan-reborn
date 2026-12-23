<?php

namespace App\Models;

use Database\Factories\LpyaStudentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LpyaStudent extends Model
{
    /** @use HasFactory<LpyaStudentFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'gender',
        'nis',
        'jenjang',
        'kelas',
        'school_name',
        'academic_year',
        'is_active',
    ];

    public function reportCards(): HasMany
    {
        return $this->hasMany(LpyaReportCard::class, 'student_id');
    }

    public static function maxKelas(string $jenjang): int
    {
        return $jenjang === 'SD' ? 6 : 3;
    }

    protected function casts(): array
    {
        return [
            'kelas' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
