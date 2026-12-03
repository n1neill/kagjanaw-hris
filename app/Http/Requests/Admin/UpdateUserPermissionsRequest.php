<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\User;
use App\Services\Access\AccessEligibility;
use App\Services\Access\AccessGrantService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserPermissionsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        /** @var User $account */
        $account = $this->route('user');

        return $this->user()->can('changePermissions', $account);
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
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in(array_map(
                fn (Permission $permission): string => $permission->value,
                Permission::grantable(),
            ))],
        ];
    }

    /**
     * Attribute-based access control: a permission not yet held or requested
     * may only be requested when the account's employee qualifies for it.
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

                /** @var User $account */
                $account = $this->route('user');
                $held = [...$account->grantedPermissions(), ...app(AccessGrantService::class)->pendingGrants($account)];
                $eligibility = app(AccessEligibility::class)->evaluate($account);

                foreach ($this->permissions() as $permission) {
                    $reason = $eligibility[$permission->value] ?? null;

                    if ($reason !== null && ! in_array($permission, $held, true)) {
                        $validator->errors()->add('permissions', __(':permission: :reason', [
                            'permission' => __($permission->label()),
                            'reason' => $reason,
                        ]));
                    }
                }
            },
        ];
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return array_map(
            fn (string $value): Permission => Permission::from($value),
            array_values($this->validated('permissions') ?? []),
        );
    }
}
