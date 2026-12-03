<?php

namespace App\Http\Requests\LoyaltyAwards;

use App\Enums\Permission;
use App\Services\LoyaltyAwards\LoyaltyAwardEligibility;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The qualifiers HR selected as loyalty awardees for a year, each with its
 * cash award. Rows are keyed by employee ID; only ticked rows are saved, and
 * every selected employee must still qualify for the year.
 */
class StoreLoyaltyAwardsRequest extends FormRequest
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
        $rows = is_array($this->input('awardees')) ? $this->input('awardees') : [];

        $this->merge([
            'awarded_on' => $this->filled('awarded_on') ? $this->input('awarded_on') : null,
            'awardees' => collect($rows)
                ->filter(fn (mixed $row): bool => is_array($row) && filter_var($row['selected'] ?? false, FILTER_VALIDATE_BOOLEAN))
                ->map(fn (array $row): array => ['amount' => $row['amount'] ?? null])
                ->all(),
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
            'award_year' => ['required', 'integer', 'between:2000,2100'],
            'awarded_on' => ['nullable', 'date_format:Y-m-d'],
            'awardees' => ['required', 'array'],
            'awardees.*.amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'awardees.required' => __('Select at least one employee to award.'),
            'awardees.*.amount.required' => __('Enter the cash award of every selected employee.'),
            'awardees.*.amount.numeric' => __('The cash award must be an amount in pesos.'),
            'awardees.*.amount.decimal' => __('The cash award can have at most two decimal places.'),
            'awardees.*.amount.min' => __('The cash award cannot be negative.'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $qualifierIds = app(LoyaltyAwardEligibility::class)->qualifiers($this->integer('award_year'))->modelKeys();
                $notQualified = array_diff(array_keys($this->input('awardees')), $qualifierIds);

                if ($notQualified !== []) {
                    $validator->errors()->add('awardees', __('Some selected employees do not qualify for a loyalty award in :year or have already received it.', ['year' => $this->integer('award_year')]));
                }
            },
        ];
    }

    /**
     * The cash award of each selected employee, keyed by employee ID.
     *
     * @return array<int, string>
     */
    public function selectedAmounts(): array
    {
        return collect($this->validated('awardees'))
            ->mapWithKeys(fn (array $row, int|string $employeeId): array => [(int) $employeeId => number_format((float) $row['amount'], 2, '.', '')])
            ->all();
    }
}
