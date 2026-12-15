<?php

namespace App\Http\Requests\Campaign;

use App\Enums\CampaignLedgerEntryType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignLedgerEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'entry_type' => ['required', Rule::enum(CampaignLedgerEntryType::class)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }
}
