<?php

namespace App\Services\Approvals\Handlers;

use App\Models\AccessRule;
use App\Models\Department;
use App\Models\EmploymentType;
use App\Models\Position;
use App\Models\User;
use App\Services\Access\AccessEligibility;
use App\Services\Approvals\ChangeContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Applies changes to departments, positions, employment types and the
 * access rules that say which positions may be granted extra permissions.
 */
class ReferenceDataChanges
{
    public function __construct(private AccessEligibility $access) {}

    public function createDepartment(ChangeContext $change): Department
    {
        return Department::create($change->payload);
    }

    public function updateDepartment(ChangeContext $change): Department
    {
        $department = $change->subject(Department::class);
        $department->update($change->payload);

        return $department;
    }

    public function createPosition(ChangeContext $change): Position
    {
        return Position::create($change->payload);
    }

    public function updatePosition(ChangeContext $change): Position
    {
        $position = $change->subject(Position::class);
        $position->update($change->payload);

        return $position;
    }

    public function createEmploymentType(ChangeContext $change): EmploymentType
    {
        return EmploymentType::create($change->payload);
    }

    public function updateEmploymentType(ChangeContext $change): EmploymentType
    {
        $employmentType = $change->subject(EmploymentType::class);
        $employmentType->update($change->payload);

        return $employmentType;
    }

    public function createAccessRule(ChangeContext $change): AccessRule
    {
        return AccessRule::create($change->payload);
    }

    /**
     * Remove the rule and revoke the access it allowed from employees that no
     * other rule covers.
     */
    public function deleteAccessRule(ChangeContext $change): AccessRule
    {
        $rule = $change->subject(AccessRule::class);
        $rule->delete();

        User::query()
            ->whereHas('permissions', fn (Builder $query): Builder => $query->where('name', $rule->permission->value))
            ->whereHas('employee', fn (Builder $query): Builder => $query
                ->where('position_id', $rule->position_id)
                ->when($rule->department_id !== null, fn (Builder $query): Builder => $query->where('department_id', $rule->department_id)))
            ->with('permissions')
            ->get()
            ->each(fn (User $account): array => $this->access->revokeIneligible($account));

        return $rule;
    }
}
