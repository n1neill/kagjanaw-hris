<?php

namespace App\Services\Access;

use App\Enums\Permission;
use App\Models\AccessRule;
use App\Models\Employee;
use App\Models\User;
use App\Services\UserService;

/**
 * Attribute-based access control for permissions granted on top of a role.
 *
 * An account may hold a granted permission only while it is active, linked to
 * an employee who is in service, and an access rule covers the employee's
 * position in their department. Grants that stop qualifying are revoked.
 */
class AccessEligibility
{
    public function __construct(private UserService $users) {}

    /**
     * Why the account may not hold the permission, or null when it may.
     */
    public function reasonIneligible(User $account, Permission $permission): ?string
    {
        $eligibility = $this->evaluate($account);

        return array_key_exists($permission->value, $eligibility)
            ? $eligibility[$permission->value]
            : __('This access cannot be granted.');
    }

    /**
     * The reason each grantable permission is withheld from the account, or
     * null for those it may be granted.
     *
     * @return array<string, ?string>
     */
    public function evaluate(User $account): array
    {
        $employee = $account->employee()->with(['position', 'department'])->first();
        $reason = $this->accountReason($account, $employee);
        $allowed = $reason === null ? $this->allowedPermissions($employee) : [];

        $notAllowed = $reason ?? __('Not allowed for :position in :department.', [
            'position' => $employee->position?->title ?? __('this position'),
            'department' => $employee->department?->name ?? __('this department'),
        ]);

        $results = [];

        foreach (Permission::grantable() as $permission) {
            $results[$permission->value] = in_array($permission, $allowed, true) ? null : $notAllowed;
        }

        return $results;
    }

    /**
     * Remove granted permissions the account no longer qualifies for.
     *
     * @return list<Permission>
     */
    public function revokeIneligible(User $account): array
    {
        $granted = $account->grantedPermissions();

        if ($granted === []) {
            return [];
        }

        $eligibility = $this->evaluate($account);
        $isEligible = fn (Permission $permission): bool => array_key_exists($permission->value, $eligibility)
            && $eligibility[$permission->value] === null;

        $kept = array_values(array_filter($granted, $isEligible));

        if (count($kept) === count($granted)) {
            return [];
        }

        $this->users->syncGrantedPermissions($account, $kept);

        return array_values(array_filter($granted, fn (Permission $permission): bool => ! $isEligible($permission)));
    }

    private function accountReason(User $account, ?Employee $employee): ?string
    {
        return match (true) {
            ! $account->is_active => __('The account is inactive.'),
            $employee === null => __('The account is not linked to an employee record.'),
            ! $employee->employment_status->isInService() => __('The employee is no longer in service.'),
            default => null,
        };
    }

    /**
     * @return list<Permission>
     */
    private function allowedPermissions(Employee $employee): array
    {
        return AccessRule::query()
            ->covering($employee->position_id, $employee->department_id)
            ->get(['permission'])
            ->map(fn (AccessRule $rule): Permission => $rule->permission)
            ->all();
    }
}
