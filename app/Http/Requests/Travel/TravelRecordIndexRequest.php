<?php

namespace App\Http\Requests\Travel;

use App\Enums\Permission;
use App\Enums\TravelStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Optional filters for the travel monitoring list. Month and year apply to
 * the departure date.
 */
class TravelRecordIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageTravel);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(['all', ...array_column(TravelStatus::cases(), 'value')])],
            'month' => ['nullable', Rule::in(['all', ...range(1, 12)])],
            'year' => ['nullable', 'exclude_if:year,all', 'integer', 'between:2000,2100'],
        ];
    }

    public function status(): ?TravelStatus
    {
        $status = $this->validated('status') ?? 'all';

        return $status === 'all' ? null : TravelStatus::from($status);
    }

    public function month(): ?int
    {
        $month = $this->validated('month') ?? 'all';

        return $month === 'all' ? null : (int) $month;
    }

    public function year(): ?int
    {
        $year = $this->validated('year') ?? 'all';

        return $year === 'all' ? null : (int) $year;
    }
}
