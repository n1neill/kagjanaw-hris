<?php

namespace App\Http\Requests\Attendance;

use App\Enums\DtrRequestStatus;
use App\Enums\Permission;
use App\Models\Department;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters for HR's list of DTR requests.
 */
class DtrRequestIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageAttendance);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(['all', ...array_column(DtrRequestStatus::cases(), 'value')])],
            'department' => ['nullable', 'integer', Rule::exists(Department::class, 'id')],
        ];
    }

    /**
     * HR's work queue is the default: requests waiting for review.
     */
    public function status(): ?DtrRequestStatus
    {
        $status = $this->validated('status') ?? DtrRequestStatus::Pending->value;

        return $status === 'all' ? null : DtrRequestStatus::from($status);
    }
}
