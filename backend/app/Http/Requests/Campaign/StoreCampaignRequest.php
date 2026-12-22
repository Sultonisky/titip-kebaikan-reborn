<?php

namespace App\Http\Requests\Campaign;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(
                    static fn ($query) => $query->where('is_active', true)->where('slug', '!=', 'kotak_amal'),
                ),
            ],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'description' => ['required', 'string', 'max:10000'],
            'goal' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'requirements' => ['sometimes', 'nullable', 'array', 'max:50'],
            'requirements.*' => ['nullable', 'string', 'max:500'],
            'target_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
            'expires_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:today'],
            'collected_amount' => ['prohibited'],
            'disbursed_amount' => ['prohibited'],
            'operational_amount' => ['prohibited'],
            'volunteer_amount' => ['prohibited'],
            'financials' => ['prohibited'],
        ];
    }
}
