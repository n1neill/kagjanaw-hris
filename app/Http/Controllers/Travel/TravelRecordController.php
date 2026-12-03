<?php

namespace App\Http\Controllers\Travel;

use App\Enums\ChangeAction;
use App\Enums\TravelStatus;
use App\Http\Controllers\Concerns\SendsChangesForApproval;
use App\Http\Controllers\Controller;
use App\Http\Requests\Travel\TravelRecordIndexRequest;
use App\Http\Requests\Travel\TravelRecordRequest;
use App\Models\Employee;
use App\Models\TravelRecord;
use App\Services\Approvals\ChangeRequestService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Travel monitoring: the HR Office records employees' official travel and
 * sees who is on travel today. Changes go through ChangeRequestService, so a
 * granted user's changes wait for an HR Officer's approval.
 */
class TravelRecordController extends Controller
{
    use SendsChangesForApproval;

    public function __construct(private ChangeRequestService $changes) {}

    public function index(TravelRecordIndexRequest $request): View
    {
        $status = $request->status();
        $month = $request->month();
        $year = $request->year();

        $records = TravelRecord::query()
            ->with('employee')
            ->when($status, fn (Builder $query) => $query->inStatus($status))
            ->when($month, fn (Builder $query) => $query->whereMonth('departure_date', $month))
            ->when($year, fn (Builder $query) => $query->whereYear('departure_date', $year))
            ->orderByDesc('departure_date')
            ->orderByDesc('id')
            ->get();

        return view('travel.index', [
            'records' => $records,
            'onTravelCount' => TravelRecord::query()->inStatus(TravelStatus::OnTravel)->count(),
            'scheduledCount' => TravelRecord::query()->inStatus(TravelStatus::Scheduled)->count(),
            'pendingLiquidationCount' => TravelRecord::query()->inStatus(TravelStatus::Returned)->where('liquidation_submitted', false)->count(),
            'statuses' => ['all' => __('All')] + TravelStatus::options(),
            'months' => ['all' => __('All')] + collect(range(1, 12))
                ->mapWithKeys(fn (int $number): array => [$number => Carbon::create(2000, $number)->format('F')])
                ->all(),
            'years' => ['all' => __('All')] + $this->yearOptions(),
            'selectedStatus' => $status?->value ?? 'all',
            'selectedMonth' => $month ?? 'all',
            'selectedYear' => $year ?? 'all',
        ]);
    }

    public function create(): View
    {
        return view('travel.form', [
            'record' => new TravelRecord,
            'employees' => $this->employeeOptions(null),
        ]);
    }

    public function store(TravelRecordRequest $request): RedirectResponse
    {
        $outcome = $this->changes->perform($request->user(), ChangeAction::CreateTravelRecord, $request->validated());

        if ($outcome->isQueued()) {
            return $this->sentForApproval(route('travel.index'));
        }

        return redirect()->route('travel.index')->with('status', __('Travel of :name recorded.', ['name' => $outcome->result->employee->full_name]));
    }

    public function edit(TravelRecord $travel): View
    {
        return view('travel.form', [
            'record' => $travel,
            'employees' => $this->employeeOptions($travel),
        ]);
    }

    public function update(TravelRecordRequest $request, TravelRecord $travel): RedirectResponse
    {
        $outcome = $this->changes->perform($request->user(), ChangeAction::UpdateTravelRecord, $request->validated(), $travel);

        if ($outcome->isQueued()) {
            return $this->sentForApproval(route('travel.index'));
        }

        return redirect()->route('travel.index')->with('status', __('Travel of :name updated.', ['name' => $outcome->result->employee->full_name]));
    }

    public function destroy(Request $request, TravelRecord $travel): RedirectResponse
    {
        $outcome = $this->changes->perform($request->user(), ChangeAction::DeleteTravelRecord, [], $travel);

        if ($outcome->isQueued()) {
            return $this->sentForApproval(route('travel.index'));
        }

        return redirect()->route('travel.index')->with('status', __('Travel record deleted.'));
    }

    /**
     * Employees in service, plus the record's own employee when they have
     * since left, keyed by ID with their current position for the form.
     *
     * @return array<int, array{name: string, position: string}>
     */
    private function employeeOptions(?TravelRecord $record): array
    {
        return Employee::query()
            ->with('position')
            ->where(fn (Builder $query) => $query->inService()->when($record?->employee_id, fn (Builder $query, int $id) => $query->orWhereKey($id)))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (Employee $employee): array => [$employee->id => [
                'name' => $employee->sortable_name,
                'position' => $employee->position?->title ?? '',
            ]])
            ->all();
    }

    /**
     * Every year from the earliest recorded travel to next year.
     *
     * @return array<int, int>
     */
    private function yearOptions(): array
    {
        $earliest = TravelRecord::query()->min('departure_date');
        $first = $earliest !== null ? Carbon::parse($earliest)->year : now()->year;
        $last = max(now()->year + 1, Carbon::parse(TravelRecord::query()->max('departure_date') ?? now())->year);
        $years = range($last, min($first, now()->year));

        return array_combine($years, $years);
    }
}
