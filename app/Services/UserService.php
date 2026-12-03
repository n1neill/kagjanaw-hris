<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Creates and maintains user accounts and their role assignment.
 * Each user holds exactly one role. A password chosen by someone other than
 * the account owner must be changed by the owner at the next sign-in.
 */
class UserService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{name: string, username: string, email?: string|null, password: string, role: string}  $data
     */
    public function create(array $data, bool $mustChangePassword = true): User
    {
        return DB::transaction(function () use ($data, $mustChangePassword): User {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $user->forceFill(['must_change_password' => $mustChangePassword])->save();

            $this->assignRole($user, Role::from($data['role']));

            return $user;
        });
    }

    /**
     * Update account details. Only the keys present are changed; a new password
     * set here must be changed by the user at the next sign-in.
     *
     * @param  array{name?: string, username?: string, email?: string|null, password?: string|null, role?: string|null}  $data
     */
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->fill(Arr::only($data, ['name', 'username', 'email']));

            if (! empty($data['password'])) {
                $user->password = $data['password'];
                $user->must_change_password = true;
            }

            $user->save();

            if (! empty($data['role'])) {
                $this->assignRole($user, Role::from($data['role']));
            }

            return $user;
        });
    }

    /**
     * Give the user this role in place of any other, recording the change in the audit log.
     */
    private function assignRole(User $user, Role $role): void
    {
        $previous = $user->primaryRole();

        if ($previous === $role) {
            return;
        }

        $user->syncRoles([$role]);

        $this->audit->record(AuditEvent::Updated, $user->auditLabel(), $user, ['role' => $previous?->label()], ['role' => $role->label()]);
    }

    /**
     * Replace the permissions given to the account on top of its role. Takes
     * effect immediately; changes the account then makes with these
     * permissions wait for an HR Officer's approval.
     *
     * @param  list<Permission>  $permissions
     */
    public function syncGrantedPermissions(User $user, array $permissions): User
    {
        $previous = $this->permissionLabels($user->grantedPermissions());

        $user->syncPermissions(array_map(fn (Permission $permission): string => $permission->value, $permissions));

        return $this->recordGrantedPermissions($user, $previous);
    }

    /**
     * Add one permission on top of the account's role, e.g. once an HR
     * Officer approves the System Administrator's request for it.
     */
    public function grantPermission(User $user, Permission $permission): User
    {
        $previous = $this->permissionLabels($user->grantedPermissions());

        $user->givePermissionTo($permission->value);

        return $this->recordGrantedPermissions($user, $previous);
    }

    /**
     * @param  list<string>  $previous
     */
    private function recordGrantedPermissions(User $user, array $previous): User
    {
        $user->unsetRelation('permissions');

        $current = $this->permissionLabels($user->grantedPermissions());

        if ($previous !== $current) {
            $this->audit->record(
                AuditEvent::Updated,
                $user->auditLabel(),
                $user,
                ['additional_access' => $previous === [] ? null : implode(', ', $previous)],
                ['additional_access' => $current === [] ? null : implode(', ', $current)],
            );
        }

        return $user;
    }

    /**
     * @param  list<Permission>  $permissions
     * @return list<string>
     */
    private function permissionLabels(array $permissions): array
    {
        $labels = array_map(fn (Permission $permission): string => $permission->label(), $permissions);
        sort($labels);

        return $labels;
    }

    public function setActive(User $user, bool $isActive): User
    {
        $user->forceFill(['is_active' => $isActive])->save();

        return $user;
    }
}
