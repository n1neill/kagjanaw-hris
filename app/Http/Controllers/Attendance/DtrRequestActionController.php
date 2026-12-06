<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\ChangeAction;
use App\Http\Controllers\Concerns\SendsChangesForApproval;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\DtrRequestRemarksRequest;
use App\Models\DtrRequest;
use App\Services\Approvals\ChangeRequestService;
use App\Services\Attendance\DtrRequestService;
use Illuminate\Http\RedirectResponse;

/**
 * Approve, reject or withdraw a DTR request. Authorization per action is in
 * DtrRequestRemarksRequest (via DtrRequestPolicy).
 */
class DtrRequestActionController extends Controller
{
    use SendsChangesForApproval;

    public function __construct(
        private DtrRequestService $service,
        private ChangeRequestService $changes,
    ) {}

    public function approve(DtrRequestRemarksRequest $request, DtrRequest $dtrRequest): RedirectResponse
    {
        $outcome = $this->changes->perform($request->user(), ChangeAction::ApproveDtrRequest, $request->validated(), $dtrRequest);

        if ($outcome->isQueued()) {
            return $this->sentForApproval(route('attendance.requests.show', $dtrRequest));
        }

        return $this->backTo($dtrRequest, __('The request was approved and the DTR was corrected.'));
    }

    public function reject(DtrRequestRemarksRequest $request, DtrRequest $dtrRequest): RedirectResponse
    {
        $outcome = $this->changes->perform($request->user(), ChangeAction::RejectDtrRequest, $request->validated(), $dtrRequest);

        if ($outcome->isQueued()) {
            return $this->sentForApproval(route('attendance.requests.show', $dtrRequest));
        }

        return $this->backTo($dtrRequest, __('The request was rejected.'));
    }

    /**
     * The employee withdraws their own pending request.
     */
    public function cancel(DtrRequestRemarksRequest $request, DtrRequest $dtrRequest): RedirectResponse
    {
        $this->service->cancel($dtrRequest);

        return $this->backTo($dtrRequest, __('The request was withdrawn.'));
    }

    private function backTo(DtrRequest $dtrRequest, string $message): RedirectResponse
    {
        return redirect()->route('attendance.requests.show', $dtrRequest)->with('status', $message);
    }
}
