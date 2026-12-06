<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Account management rules. Administrators may not change their own role or
 * deactivate themselves, so the system can never be left without an admin
 * by accident.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageUsers);
    }

    /**
     * A profile photo is seen by its owner and by whoever may view the
     * owner's employee record.
     */
    public function viewProfilePhoto(User $user, User $account): Response
    {
        $allowed = $user->is($account)
            || ($account->employee !== null && $user->can('view', $account->employee));

        return $allowed ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageUsers);
    }

    public function update(User $user, User $account): bool
    {
        return $user->can(Permission::ManageUsers);
    }

    public function changeRole(User $user, User $account): bool
    {
        return $user->can(Permission::ManageUsers) && $user->isNot($account);
    }

    /**
     * Administrators may not grant extra access to their own account.
     */
    public function changePermissions(User $user, User $account): bool
    {
        return $user->can(Permission::ManageUsers) && $user->isNot($account);
    }

    public function changeStatus(User $user, User $account): bool
    {
        return $user->can(Permission::ManageUsers) && $user->isNot($account);
    }
}
