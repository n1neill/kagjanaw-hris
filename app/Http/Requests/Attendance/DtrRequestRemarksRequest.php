<?php

namespace App\Http\Requests\Attendance;

use App\Models\DtrRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Approve, reject or withdraw a DTR request, with remarks. Remarks are
 * required when rejecting.
 */
class DtrRequestRemarksRequest extends FormRequest
{
    /**
     * Route action → policy ability.
     *
     * @var array<string, string>
     */
    private const ABILITIES = [
        'approve' => 'decide',
        'reject' => 'decide',
        'cancel' => 'cancel',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can(self::ABILITIES[$this->action()], $this->dtrRequest());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'remarks' => [$this->action() === 'reject' ? 'required' : 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'remarks.required' => __('Give the reason in the remarks.'),
        ];
    }

    public function action(): string
    {
        return (string) str($this->route()->getName())->afterLast('.');
    }

    public function dtrRequest(): DtrRequest
    {
        return $this->route('dtrRequest');
    }
}
