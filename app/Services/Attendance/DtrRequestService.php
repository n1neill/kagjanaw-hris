<?php

namespace App\Services\Attendance;

use App\Enums\DtrRequestStatus;
use App\Enums\Permission;
use App\Models\DtrRequest;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Notifications\DtrRequestNotification;
use App\Services\EmployeeFileNames;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Employees' requests to correct their own DTR (e.g. a punch missed while
 * out on an errand). The employee files the day as it should read; an HR
 * Officer approves it, which applies the punches as a DTR correction with
 * the audit trail, or rejects it. The employee is notified of the decision.
 */
class DtrRequestService
{
    public function __construct(
        private DtrCorrectionService $corrections,
        private AttendanceProcessor $processor,
        private EmployeeFileNames $fileNames,
    ) {}

    /**
     * Days may be requested from the first of the previous month up to today,
     * within the employee's service, and only on office days: not on a rest
     * day of the office hours or a holiday.
     */
    public function isRequestable(Employee $employee, CarbonInterface $date): bool
    {
        return $this->isWithinFilingWindow($employee, $date)
            && $this->processor->dayTypeFor($date, WorkSchedule::current()) === DayType::Working;
    }

    /**
     * The days of a month the employee may request, as "Y-m-d" (see isRequestable()).
     *
     * @return SupportCollection<int, string>
     */
    public function requestableDates(Employee $employee, CarbonImmutable $month): SupportCollection
    {
        $schedule = WorkSchedule::current();
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $holidayDates = Holiday::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->map(fn (Holiday $holiday): string => $holiday->date->toDateString());

        return collect(CarbonPeriod::create($start, $end))
            ->map(fn (CarbonInterface $date): CarbonImmutable => CarbonImmutable::instance($date))
            ->filter(fn (CarbonImmutable $date): bool => $this->isWithinFilingWindow($employee, $date)
                && $schedule->isWorkingDay($date->dayOfWeekIso)
                && ! $holidayDates->contains($date->toDateString()))
            ->map(fn (CarbonImmutable $date): string => $date->toDateString())
            ->values();
    }

    /**
     * @param  array{am_in: ?string, am_out: ?string, pm_in: ?string, pm_out: ?string}  $times  "HH:MM" or null.
     *
     * @throws ValidationException when the day cannot be requested or already has a pending request.
     */
    public function file(Employee $employee, CarbonImmutable $date, array $times, string $reason, ?UploadedFile $attachment, User $filedBy): DtrRequest
    {
        if (! $this->isWithinFilingWindow($employee, $date)) {
            throw ValidationException::withMessages(['date' => __('Corrections can only be requested for days from :from up to today.', [
                'from' => CarbonImmutable::today()->subMonthNoOverflow()->startOfMonth()->format('F j, Y'),
            ])]);
        }

        if (! $this->isRequestable($employee, $date)) {
            throw ValidationException::withMessages(['date' => __('Corrections cannot be requested for a holiday or a day without office hours.')]);
        }

        $attachmentPath = $attachment !== null ? $this->storeAttachment($employee, $attachment) : null;

        try {
            $request = DB::transaction(function () use ($employee, $date, $times, $reason, $attachment, $attachmentPath, $filedBy): DtrRequest {
                // Serialize filings per employee so two requests cannot open for the same day.
                Employee::query()->whereKey($employee->id)->lockForUpdate()->first();

                if ($employee->dtrRequests()->pending()->whereDate('work_date', $date->toDateString())->exists()) {
                    throw ValidationException::withMessages(['date' => __('You already have a pending request for this day.')]);
                }

                $request = new DtrRequest([
                    'employee_id' => $employee->id,
                    'work_date' => $date->toDateString(),
                    ...$times,
                    'reason' => $reason,
                ]);

                $request->forceFill([
                    'status' => DtrRequestStatus::Pending,
                    'filed_by' => $filedBy->id,
                    'attachment_path' => $attachmentPath,
                    'attachment_name' => $attachment?->getClientOriginalName(),
                    'attachment_mime' => $attachment?->getMimeType(),
                    'attachment_size' => $attachment?->getSize(),
                ])->save();

                return $request;
            });
        } catch (Throwable $exception) {
            if ($attachmentPath !== null) {
                Storage::disk(DtrRequest::ATTACHMENT_DISK)->delete($attachmentPath);
            }

            throw $exception;
        }

        $request->load('employee.user');

        Notification::send($this->reviewers($filedBy), new DtrRequestNotification($request, DtrRequestStatus::Pending));

        return $request;
    }

    /**
     * Apply the requested punches to the DTR as a correction recorded under
     * the reviewer's name, with the employee's reason.
     */
    public function approve(DtrRequest $request, User $reviewer, ?string $remarks): DtrRequest
    {
        $request = $this->decide($request, function (DtrRequest $request) use ($reviewer, $remarks): void {
            $employee = $request->employee;
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $request->work_date->toDateString());
            $requested = $request->punchTimes();
            $current = $this->corrections->punchTimes($this->corrections->recordFor($employee, $date));

            if ($requested !== $current) {
                $this->corrections->correct(
                    $employee,
                    $date,
                    $requested,
                    __('DTR request #:id: :reason', ['id' => $request->id, 'reason' => $request->reason]),
                    $reviewer,
                );
            }

            $request->forceFill([
                'status' => DtrRequestStatus::Approved,
                'decided_by' => $reviewer->id,
                'decided_at' => now(),
                'decision_remarks' => $remarks,
            ])->save();
        });

        $this->notifyEmployee($request, DtrRequestStatus::Approved);

        return $request;
    }

    public function reject(DtrRequest $request, User $reviewer, string $remarks): DtrRequest
    {
        $request = $this->decide($request, function (DtrRequest $request) use ($reviewer, $remarks): void {
            $request->forceFill([
                'status' => DtrRequestStatus::Rejected,
                'decided_by' => $reviewer->id,
                'decided_at' => now(),
                'decision_remarks' => $remarks,
            ])->save();
        });

        $this->notifyEmployee($request, DtrRequestStatus::Rejected);

        return $request;
    }

    /**
     * The employee withdraws a request still waiting for HR.
     */
    public function cancel(DtrRequest $request): DtrRequest
    {
        return $this->decide($request, function (DtrRequest $request): void {
            $request->forceFill([
                'status' => DtrRequestStatus::Cancelled,
                'cancelled_at' => now(),
            ])->save();
        });
    }

    /**
     * From the first of the previous month up to today, within the employee's service.
     */
    private function isWithinFilingWindow(Employee $employee, CarbonInterface $date): bool
    {
        $today = CarbonImmutable::today();

        return $date->betweenIncluded($today->subMonthNoOverflow()->startOfMonth(), $today)
            && $employee->wasEmployedOn($date);
    }

    /**
     * Run a decision on a freshly locked copy of a pending request, refusing
     * it if someone else acted first.
     *
     * @param  callable(DtrRequest): void  $change
     */
    private function decide(DtrRequest $request, callable $change): DtrRequest
    {
        return DB::transaction(function () use ($request, $change): DtrRequest {
            $locked = DtrRequest::query()->whereKey($request->id)->lockForUpdate()->sole();

            if (! $locked->isPending()) {
                throw ValidationException::withMessages(['status' => __('This request is already :status.', ['status' => lcfirst($locked->status->label())])]);
            }

            $locked->load('employee.user');
            $change($locked);

            return $locked;
        });
    }

    /**
     * Active users who review attendance, other than the filer.
     *
     * @return Collection<int, User>
     */
    private function reviewers(User $filer): Collection
    {
        return User::query()->active()->permission(Permission::ManageAttendance->value)->whereKeyNot($filer->id)->get();
    }

    private function notifyEmployee(DtrRequest $request, DtrRequestStatus $status): void
    {
        $request->employee->user?->notify(new DtrRequestNotification($request, $status));
    }

    /**
     * Save the attachment under its own name in the employee's folder under
     * "dtr-requests/" (see EmployeeFileNames).
     */
    private function storeAttachment(Employee $employee, UploadedFile $attachment): string
    {
        $folder = $this->fileNames->folder('dtr-requests', $employee);
        $fileName = $this->fileNames->availableFileName(DtrRequest::ATTACHMENT_DISK, $folder, $attachment->getClientOriginalName());
        $path = $attachment->storeAs($folder, $fileName, DtrRequest::ATTACHMENT_DISK);

        if ($path === false) {
            throw ValidationException::withMessages(['attachment' => __('The attachment could not be saved. Try again.')]);
        }

        return $path;
    }
}
