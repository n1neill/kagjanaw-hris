<?php

namespace App\Http\Requests\ReferenceData;

use App\Enums\Permission;
use App\Models\AccessRule;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AccessRuleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageReferenceData);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Only HR administration permissions may be granted on top of a role.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'permission' => ['required', 'string', Rule::in(array_map(
                fn (Permission $permission): string => $permission->value,
                Permission::grantable(),
            ))],
            'position_id' => ['required', 'integer', Rule::exists(Position::class, 'id')],
            'department_id' => ['nullable', 'integer', Rule::exists(Department::class, 'id')],
        ];
    }

    /**
     * The same permission, position and department may be listed only once.
     * (A unique index does not catch duplicates with no department.)
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $isDuplicate = AccessRule::query()
                    ->where('permission', $this->validated('permission'))
                    ->where('position_id', $this->validated('position_id'))
                    ->where('department_id', $this->validated('department_id'))
                    ->exists();

                if ($isDuplicate) {
                    $validator->errors()->add('permission', __('This access rule already exists.'));
                }
            },
        ];
    }
}
