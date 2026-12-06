<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\MonthRequest;
use App\Models\DtrRequest;
use App\Models\WorkSchedule;
use App\Services\Attendance\AttendanceReportService;
use App\Services\Attendance\DtrRequestService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The signed-in employee's own Daily Time Record for a month, with their
 * requests to correct it.
 */
class MyAttendanceController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(MonthRequest $request, AttendanceReportService $reports, DtrRequestService $dtrRequests): View
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return view('employees.no-record');
        }

        Gate::authorize('viewAttendance', $employee);

        $month = $request->month();

        $requests = $employee->dtrRequests()
            ->whereBetween('work_date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->get();

        return view('attendance.my', [
            'employee' => $employee,
            'month' => $month,
            'schedule' => WorkSchedule::current(),
            ...$reports->monthlyRecord($employee, $month),
            'dtrRequests' => $requests,
            'pendingRequestsByDate' => $requests
                ->filter(fn (DtrRequest $dtrRequest): bool => $dtrRequest->isPending())
                ->keyBy(fn (DtrRequest $dtrRequest): string => $dtrRequest->work_date->toDateString()),
            'requestableDates' => $dtrRequests->requestableDates($employee, $month),
        ]);
    }
}
