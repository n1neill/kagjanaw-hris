<?php

namespace App\Services\Access;

use App\Enums\ChangeAction;
use App\Enums\Permission;
use App\Models\ChangeRequest;
use App\Models\User;
use App\Services\Approvals\ChangeRequestService;
use App\Services\UserService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The System Administrator's changes to an account's additional access
 * (maker-checker). Removing access applies at once; each permission added
 * becomes a request an HR Officer must approve before it is granted.
 */
class AccessGrantService
{
    public function __construct(
        private UserService $users,
        private ChangeRequestService $changes,
    ) {}

    /**
     * @param  list<Permission>  $submitted  The permissions the account should hold on top of its role.
     * @return array{revoked: list<Permission>, requested: list<ChangeRequest>}
     */
    public function update(User $admin, User $account, array $submitted): array
    {
        return DB::transaction(function () use ($admin, $account, $submitted): array {
            $granted = $account->grantedPermissions();

            $revoked = array_values(array_filter($granted, fn (Permission $permission): bool => ! in_array($permission, $submitted, true)));
            $added = array_values(array_filter($submitted, fn (Permission $permission): bool => ! in_array($permission, $granted, true)));

            if ($revoked !== []) {
                $this->users->syncGrantedPermissions($account, array_values(array_filter(
                    $granted,
                    fn (Permission $permission): bool => in_array($permission, $submitted, true),
                )));
            }

            $pending = $this->pendingGrants($account);
            $requested = [];

            foreach ($added as $permission) {
                if (! in_array($permission, $pending, true)) {
                    $requested[] = $this->requestGrant($admin, $account, $permission);
                }
            }

            return ['revoked' => $revoked, 'requested' => $requested];
        });
    }

    /**
     * Permissions already requested for the account and waiting for approval.
     *
     * @return list<Permission>
     */
    public function pendingGrants(User $account): array
    {
        return $this->pendingGrantRequests($account)
            ->map(fn (ChangeRequest $change): ?Permission => Permission::tryFrom((string) ($change->payload['permission'] ?? '')))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Pending grant requests for the account, keyed by permission value.
     *
     * @return Collection<string, ChangeRequest>
     */
    public function pendingGrantRequestsByPermission(User $account): Collection
    {
        return $this->pendingGrantRequests($account)
            ->keyBy(fn (ChangeRequest $change): string => (string) ($change->payload['permission'] ?? ''))
            ->toBase();
    }

    /**
     * @return EloquentCollection<int, ChangeRequest>
     */
    private function pendingGrantRequests(User $account): EloquentCollection
    {
        return ChangeRequest::query()
            ->pending()
            ->where('action', ChangeAction::GrantPermission)
            ->whereMorphedTo('subject', $account)
            ->get();
    }

    private function requestGrant(User $admin, User $account, Permission $permission): ChangeRequest
    {
        $employee = $account->employee()->with(['position', 'department'])->first();

        return $this->changes->request($admin, ChangeAction::GrantPermission, [
            'permission' => $permission->value,
            'employee' => $employee?->auditLabel(),
            'position' => $employee?->position?->title,
            'department' => $employee?->department?->name,
        ], $account);
    }
}
