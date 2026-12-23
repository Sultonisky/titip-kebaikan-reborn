<?php

namespace App\Http\Requests\Lpya;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLpyaManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', 'integer', 'in:1,2'],
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*.name' => ['required', 'string', 'max:100'],
            'rows.*.gender' => ['required', 'in:L,P'],
            'rows.*.jenjang' => ['required', 'in:SD,SMP,SMA'],
            'rows.*.kelas' => ['required', 'integer', 'min:1'],
            'rows.*.school_name' => ['nullable', 'string', 'max:150'],
            'rows.*.nis' => ['nullable', 'string', 'max:20'],
            'rows.*.avg_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'rows.*.ekskul_count' => ['required', 'integer', 'min:0', 'max:20'],
            'rows.*.attendance_count' => ['required', 'integer', 'min:0', 'max:31'],
            'rows.*.parent_income' => ['required', 'integer', 'min:0', 'max:100000000'],
            'rows.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
