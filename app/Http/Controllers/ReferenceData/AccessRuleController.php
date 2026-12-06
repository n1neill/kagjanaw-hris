<?php

namespace App\Http\Controllers\ReferenceData;

use App\Enums\ChangeAction;
use App\Enums\Permission;
use App\Http\Controllers\Concerns\SendsChangesForApproval;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReferenceData\AccessRuleRequest;
use App\Models\AccessRule;
use App\Models\Department;
use App\Models\Position;
use App\Services\Approvals\ChangeRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Attribute-based access rules: which positions (optionally only in one
 * department) may be granted each HR permission on top of their role.
 */
class AccessRuleController extends Controller
{
    use SendsChangesForApproval;

    public function __construct(private ChangeRequestService $changes) {}

    public function index(): View
    {
        return view('reference-data.access-rules.index', [
            'rules' => AccessRule::query()
                ->with(['position', 'department'])
                ->get()
                ->sortBy(fn (AccessRule $rule): string => $rule->permission->label().'|'.$rule->position->title)
                ->values(),
        ]);
    }

    public function create(): View
    {
        return view('reference-data.access-rules.form', [
            'permissions' => collect(Permission::grantable())
                ->mapWithKeys(fn (Permission $permission): array => [$permission->value => __($permission->label())]),
            'positions' => Position::query()->where('is_active', true)->orderBy('title')->pluck('title', 'id'),
            'departments' => Department::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(AccessRuleRequest $request): RedirectResponse
    {
        $outcome = $this->changes->perform($request->user(), ChangeAction::CreateAccessRule, $request->validated());

        if ($outcome->isQueued()) {
            return $this->sentForApproval(route('reference-data.access-rules.index'));
        }

        return redirect()
            ->route('reference-data.access-rules.index')
            ->with('status', __('Access role added.'));
    }

    public function destroy(Request $request, AccessRule $accessRule): RedirectResponse
    {
        $outcome = $this->changes->perform($request->user(), ChangeAction::DeleteAccessRule, [], $accessRule);

        if ($outcome->isQueued()) {
            return $this->sentForApproval(route('reference-data.access-rules.index'));
        }

        return redirect()
            ->route('reference-data.access-rules.index')
            ->with('status', __('Access role removed. Access it allowed was revoked from employees no other role covers.'));
    }
}
