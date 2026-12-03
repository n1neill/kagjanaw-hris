<?php

namespace App\Services\Approvals\Handlers;

use App\Enums\Permission;
use App\Models\User;
use App\Services\Access\AccessEligibility;
use App\Services\Approvals\ChangeCannotBeApplied;
use App\Services\Approvals\ChangeContext;
use App\Services\UserService;

/**
 * Applies additional access requested by the System Administrator once an
 * HR Officer approves it. Eligibility is checked again at approval, since
 * the employee's position, department or status may have changed meanwhile.
 */
class AccessChanges
{
    public function __construct(
        private AccessEligibility $eligibility,
        private UserService $users,
    ) {}

    public function grantPermission(ChangeContext $change): User
    {
        $account = $change->subject(User::class);
        $permission = Permission::tryFrom((string) $change->input('permission'));

        if ($permission === null || ! $permission->isGrantable()) {
            throw new ChangeCannotBeApplied(__('This access cannot be granted.'));
        }

        $reason = $this->eligibility->reasonIneligible($account, $permission);

        if ($reason !== null) {
            throw new ChangeCannotBeApplied($reason);
        }

        return $this->users->grantPermission($account, $permission);
    }
}
