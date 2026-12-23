<?php

namespace App\Http\Resources\Lpya;

use App\Models\LpyaReportCard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LpyaReportCard */
class LpyaReportCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'semester' => $this->semester,
            'academic_year' => $this->academic_year,
            'avg_score' => $this->avg_score,
            'ekskul_count' => $this->ekskul_count,
            'attendance_count' => $this->attendance_count,
            'parent_income' => $this->parent_income,
            'final_score' => $this->final_score,
            'notes' => $this->notes,
        ];
    }
}
