<?php

namespace App\Http\Requests\Attendance;

use App\Http\Requests\Concerns\ValidatesDayPunches;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Corrected punches for one DTR day and the reason for the correction.
 */
class CorrectDtrRequest extends FormRequest
{
    use ValidatesDayPunches;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manageAttendance', $this->employee());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->punchRules(),
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * Punches must be in time order, and something must actually change.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validatePunchesAreOrderedAndChanged($validator),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->punchAttributes();
    }

    public function employee(): Employee
    {
        return $this->route('employee');
    }

    public function workDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->route('date'));
    }
}
