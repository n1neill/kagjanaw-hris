<?php

namespace App\Http\Requests\Attendance;

use App\Enums\Permission;
use App\Http\Requests\Concerns\ValidatesDayPunches;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The signed-in employee's request to correct one day of their own DTR: the
 * day's punches as they should read, the reason and optional proof (e.g. a
 * pass slip or travel order). Which days may be requested is checked by
 * App\Services\Attendance\DtrRequestService.
 */
class StoreDtrRequestRequest extends FormRequest
{
    use ValidatesDayPunches;

    /**
     * Largest accepted attachment, in kilobytes (5 MB).
     */
    public const MAX_ATTACHMENT_KILOBYTES = 5120;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ViewOwnAttendance) && $this->user()->employee !== null;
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
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:'.self::MAX_ATTACHMENT_KILOBYTES],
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attachment.mimes' => __('Attach a PDF, JPG or PNG file.'),
            'attachment.extensions' => __('Attach a PDF, JPG or PNG file.'),
            'attachment.max' => __('The attachment may not be larger than 5 MB.'),
        ];
    }

    public function employee(): Employee
    {
        return $this->user()->employee;
    }

    public function workDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->route('date'));
    }
}
