<?php

namespace App\Http\Resources\Lpya;

use App\Models\LpyaStudent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LpyaStudent */
class LpyaStudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'gender' => $this->gender,
            'nis' => $this->nis,
            'jenjang' => $this->jenjang,
            'kelas' => $this->kelas,
            'school_name' => $this->school_name,
            'academic_year' => $this->academic_year,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'report_cards' => LpyaReportCardResource::collection($this->whenLoaded('reportCards')),
        ];
    }
}
