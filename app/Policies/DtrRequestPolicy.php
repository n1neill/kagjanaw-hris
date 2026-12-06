<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\DtrRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may see and act on a DTR request: the employee who filed it, and
 * those who manage attendance (HR). Requests a user may not see respond as
 * "not found".
 */
class DtrRequestPolicy
{
    public function view(User $user, DtrRequest $request): Response
    {
        $allowed = $request->isFiledBy($user) || $user->can(Permission::ManageAttendance);

        return $allowed ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Approve or reject a pending request. Reviewers cannot decide their own.
     */
    public function decide(User $user, DtrRequest $request): bool
    {
        return $request->isPending()
            && $user->can(Permission::ManageAttendance)
            && ! $request->isFiledBy($user);
    }

    /**
     * The employee may withdraw a request still waiting for HR.
     */
    public function cancel(User $user, DtrRequest $request): bool
    {
        return $request->isPending() && $request->isFiledBy($user);
    }
}
