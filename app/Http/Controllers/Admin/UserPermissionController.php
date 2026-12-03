<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserPermissionsRequest;
use App\Models\User;
use App\Services\Access\AccessGrantService;
use Illuminate\Http\RedirectResponse;

/**
 * Grants or removes HR administration access on top of an account's role.
 * Removing access takes effect immediately; each permission added is sent to
 * an HR Officer, who grants it on approval (maker-checker).
 */
class UserPermissionController extends Controller
{
    public function update(UpdateUserPermissionsRequest $request, User $user, AccessGrantService $grants): RedirectResponse
    {
        $result = $grants->update($request->user(), $user, $request->permissions());

        $messages = array_filter([
            $result['revoked'] === [] ? null : __('Access removed from :name.', ['name' => $user->name]),
            $result['requested'] === [] ? null : trans_choice(
                '{1} :count access request was sent to an HR Officer for approval.|[2,*] :count access requests were sent to an HR Officer for approval.',
                count($result['requested']),
            ),
        ]);

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('status', $messages === [] ? __('No changes to the additional access of :name.', ['name' => $user->name]) : implode(' ', $messages));
    }
}
