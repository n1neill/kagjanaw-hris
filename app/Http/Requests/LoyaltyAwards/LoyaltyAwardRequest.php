<?php

namespace App\Http\Requests\LoyaltyAwards;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Corrections to a saved loyalty award: the cash award, the date given and
 * remarks. The employee, year and milestone are fixed.
 */
class LoyaltyAwardRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageLoyaltyAwards);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'awarded_on' => $this->filled('awarded_on') ? $this->input('awarded_on') : null,
            'remarks' => $this->filled('remarks') ? $this->input('remarks') : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'awarded_on' => ['nullable', 'date_format:Y-m-d'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ];
    }
}
