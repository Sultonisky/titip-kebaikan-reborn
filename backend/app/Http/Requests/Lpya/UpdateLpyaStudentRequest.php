<?php

namespace App\Http\Requests\Lpya;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLpyaStudentRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:L,P'],
            'nis' => ['nullable', 'string', 'max:20'],
            'jenjang' => ['required', 'in:SD,SMP,SMA'],
            'kelas' => ['required', 'integer', 'min:1'],
            'school_name' => ['nullable', 'string', 'max:150'],
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
