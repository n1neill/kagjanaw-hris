<?php

namespace App\Http\Requests\Travel;

use App\Enums\Permission;
use App\Models\Employee;
use App\Models\TravelRecord;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An employee's official travel. An employee cannot be on two travels that
 * overlap, unless one of them is cancelled.
 */
class TravelRecordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageTravel);
    }

    protected function prepareForValidation(): void
    {
        $liquidationSubmitted = $this->boolean('liquidation_submitted');

        $this->merge([
            'travel_order_number' => $this->filled('travel_order_number') ? trim((string) $this->input('travel_order_number')) : null,
            'remarks' => $this->filled('remarks') ? $this->input('remarks') : null,
            'is_cancelled' => $this->boolean('is_cancelled'),
            'liquidation_submitted' => $liquidationSubmitted,
            'liquidation_submitted_on' => $liquidationSubmitted && $this->filled('liquidation_submitted_on') ? $this->input('liquidation_submitted_on') : null,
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
            'employee_id' => ['required', 'integer', Rule::exists(Employee::class, 'id')],
            'travel_order_number' => ['nullable', 'string', 'max:50'],
            'destination' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:1000'],
            'departure_date' => ['required', 'date_format:Y-m-d'],
            'return_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:departure_date'],
            'is_cancelled' => ['required', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'liquidation_submitted' => ['required', 'boolean'],
            'liquidation_submitted_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:departure_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_id.required' => __('Choose the employee who will travel.'),
            'return_date.after_or_equal' => __('The return date cannot be before the departure date.'),
            'liquidation_submitted_on.after_or_equal' => __('The liquidation cannot be submitted before the travel.'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->boolean('is_cancelled')) {
                    return;
                }

                /** @var TravelRecord|null $current */
                $current = $this->route('travel');

                $overlapping = TravelRecord::query()
                    ->where('employee_id', $this->integer('employee_id'))
                    ->where('is_cancelled', false)
                    ->when($current, fn ($query) => $query->whereKeyNot($current->id))
                    ->whereDate('departure_date', '<=', $this->input('return_date'))
                    ->whereDate('return_date', '>=', $this->input('departure_date'))
                    ->orderBy('departure_date')
                    ->first();

                if ($overlapping !== null) {
                    $validator->errors()->add('departure_date', __('This employee is already on travel to :destination from :from to :to.', [
                        'destination' => $overlapping->destination,
                        'from' => $overlapping->departure_date->format('M j, Y'),
                        'to' => $overlapping->return_date->format('M j, Y'),
                    ]));
                }
            },
        ];
    }
}
