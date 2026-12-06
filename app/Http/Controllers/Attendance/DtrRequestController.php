<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\DtrRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\DtrRequestIndexRequest;
use App\Http\Requests\Attendance\StoreDtrRequestRequest;
use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\DtrRequest;
use App\Models\Employee;
use App\Services\Attendance\DtrCorrectionService;
use App\Services\Attendance\DtrRequestService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Employees' requests to correct a day of their own DTR, and HR's review list.
 */
class DtrRequestController extends Controller
{
    public function __construct(
        private DtrRequestService $requests,
        private DtrCorrectionService $corrections,
    ) {}

    /**
     * HR's list of requests, by default those waiting for review.
     */
    public function index(DtrRequestIndexRequest $request): View
    {
        $status = $request->status();

        $requests = DtrRequest::query()
            ->with('employee.department')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($request->validated('department'), fn ($query, $department) => $query->whereHas('employee', fn ($employees) => $employees->where('department_id', $department)))
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->limit(1000)
            ->get();

        return view('attendance.requests.index', [
            'requests' => $requests,
            'status' => $status,
            'statuses' => DtrRequestStatus::options(),
            'departments' => Department::query()->orderBy('name')->pluck('name', 'id'),
            'filters' => $request->validated(),
        ]);
    }

    public function create(Request $request, string $date): View|RedirectResponse
    {
        $employee = $request->user()->employee;

        if ($employee === null) {
            return view('employees.no-record');
        }

        $day = $this->requestableDate($employee, $date);

        $pending = $employee->dtrRequests()->pending()->whereDate('work_date', $day->toDateString())->first();

        if ($pending !== null) {
            return redirect()
                ->route('attendance.requests.show', $pending)
                ->with('status', __('You already have a pending request for this day.'));
        }

        return view('attendance.requests.create', [
            'employee' => $employee,
            'day' => $day,
            'punches' => $this->corrections->punchTimes($this->corrections->recordFor($employee, $day)),
            'rawLogs' => $this->rawLogs($employee, $day),
        ]);
    }

    public function store(StoreDtrRequestRequest $request, string $date): RedirectResponse
    {
        $employee = $request->employee();
        $day = $this->requestableDate($employee, $date);

        $dtrRequest = $this->requests->file(
            $employee,
            $day,
            $request->punches(),
            $request->validated('reason'),
            $request->file('attachment'),
            $request->user(),
        );

        return redirect()
            ->route('attendance.requests.show', $dtrRequest)
            ->with('status', __('Your request was sent to the HR office for review.'));
    }

    public function show(Request $request, DtrRequest $dtrRequest): View
    {
        Gate::authorize('view', $dtrRequest);

        $dtrRequest->load(['employee.department', 'employee.position', 'filer', 'decider']);

        $user = $request->user();
        $employee = $dtrRequest->employee;
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $dtrRequest->work_date->toDateString());
        $record = $this->corrections->recordFor($employee, $day);

        return view('attendance.requests.show', [
            'dtrRequest' => $dtrRequest,
            'employee' => $employee,
            'record' => $record,
            'currentPunches' => $this->corrections->punchTimes($record),
            'requestedPunches' => $dtrRequest->punchTimes(),
            'rawLogs' => $this->rawLogs($employee, $day),
            'isOwn' => $dtrRequest->isFiledBy($user),
            'can' => [
                'decide' => $user->can('decide', $dtrRequest),
                'cancel' => $user->can('cancel', $dtrRequest),
                'viewDtr' => $user->can('viewAttendance', $employee),
            ],
        ]);
    }

    /**
     * The supporting document, shown only to those who may see the request.
     */
    public function attachment(DtrRequest $dtrRequest): StreamedResponse
    {
        Gate::authorize('view', $dtrRequest);

        $disk = Storage::disk(DtrRequest::ATTACHMENT_DISK);
        abort_unless($dtrRequest->hasAttachment() && $disk->exists($dtrRequest->attachment_path), 404);

        $inline = in_array($dtrRequest->attachment_mime, ['application/pdf', 'image/jpeg', 'image/png'], true);

        return $disk->response($dtrRequest->attachment_path, $dtrRequest->attachment_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Type' => $dtrRequest->attachment_mime ?? 'application/octet-stream',
        ], $inline ? 'inline' : 'attachment');
    }

    /**
     * Only days from the start of the previous month up to today, within the
     * employee's service, can be requested.
     */
    private function requestableDate(Employee $employee, string $date): CarbonImmutable
    {
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date);

        abort_if($day === false || $day->format('Y-m-d') !== $date, 404);
        abort_unless($this->requests->isRequestable($employee, $day), 404);

        return $day;
    }

    /**
     * The raw punches recorded by the device or CSV import on the day.
     *
     * @return Collection<int, AttendanceLog>
     */
    private function rawLogs(Employee $employee, CarbonImmutable $day): Collection
    {
        return $employee->attendanceLogs()
            ->whereBetween('logged_at', [$day->startOfDay(), $day->endOfDay()])
            ->orderBy('logged_at')
            ->get();
    }
}
