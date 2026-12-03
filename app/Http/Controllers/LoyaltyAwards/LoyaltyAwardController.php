<?php

namespace App\Http\Controllers\LoyaltyAwards;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoyaltyAwards\LoyaltyAwardIndexRequest;
use App\Http\Requests\LoyaltyAwards\LoyaltyAwardRequest;
use App\Http\Requests\LoyaltyAwards\StoreLoyaltyAwardsRequest;
use App\Models\Employee;
use App\Models\LoyaltyAward;
use App\Services\LoyaltyAwards\LoyaltyAwardEligibility;
use App\Services\Payroll\Money;
use App\Services\Reports\LoyaltyAwardReport;
use App\Services\Reports\ReportExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Loyalty awards: the HR Office sees who reaches a CSC loyalty award
 * milestone in a year, selects the awardees and keeps the list of awards.
 */
class LoyaltyAwardController extends Controller
{
    public function __construct(private LoyaltyAwardEligibility $eligibility) {}

    public function index(LoyaltyAwardIndexRequest $request): View
    {
        $year = $request->year();
        $awards = $this->awards($year);

        return view('loyalty-awards.index', [
            'year' => $year,
            'years' => $this->yearOptions(),
            'qualifiers' => $this->eligibility->qualifiers($year)->map(function (Employee $employee) use ($year): array {
                $milestone = $this->eligibility->milestoneFor($employee, $year);

                return [
                    'employee' => $employee,
                    'milestone' => $milestone,
                    'amount' => $this->eligibility->defaultAmount($milestone),
                ];
            }),
            'awards' => $awards,
            'totalAmount' => Money::format($awards->sum(fn (LoyaltyAward $award): int => Money::toCentavos($award->amount))),
        ]);
    }

    public function store(StoreLoyaltyAwardsRequest $request): RedirectResponse
    {
        $year = $request->integer('award_year');
        $amounts = $request->selectedAmounts();

        DB::transaction(function () use ($request, $year, $amounts): void {
            Employee::query()
                ->with('position')
                ->whereKey(array_keys($amounts))
                ->get()
                ->each(function (Employee $employee) use ($request, $year, $amounts): void {
                    $award = $employee->loyaltyAwards()->make([
                        'award_year' => $year,
                        'milestone_years' => $this->eligibility->milestoneFor($employee, $year),
                        'position' => $employee->position?->title ?? '',
                        'amount' => $amounts[$employee->id],
                        'awarded_on' => $request->validated('awarded_on'),
                    ]);
                    $award->forceFill(['created_by' => $request->user()->id])->save();
                });
        });

        return redirect()->route('loyalty-awards.index', ['year' => $year])
            ->with('status', trans_choice('{1} :count employee saved as a loyalty awardee.|[2,*] :count employees saved as loyalty awardees.', count($amounts), ['count' => count($amounts)]));
    }

    public function edit(LoyaltyAward $loyaltyAward): View
    {
        return view('loyalty-awards.form', ['award' => $loyaltyAward->load('employee')]);
    }

    public function update(LoyaltyAwardRequest $request, LoyaltyAward $loyaltyAward): RedirectResponse
    {
        $loyaltyAward->update($request->validated());

        return redirect()->route('loyalty-awards.index', ['year' => $loyaltyAward->award_year])
            ->with('status', __('Loyalty award of :name updated.', ['name' => $loyaltyAward->employee->full_name]));
    }

    public function destroy(LoyaltyAward $loyaltyAward): RedirectResponse
    {
        $loyaltyAward->delete();

        return redirect()->route('loyalty-awards.index', ['year' => $loyaltyAward->award_year])
            ->with('status', __('Loyalty award deleted.'));
    }

    public function export(LoyaltyAwardIndexRequest $request, string $format, LoyaltyAwardReport $report, ReportExporter $exporter): Response
    {
        $year = $request->year();

        return $exporter->download($report->report($this->awards($year), $year), $format);
    }

    /**
     * The awards given for the year, by office then name.
     *
     * @return Collection<int, LoyaltyAward>
     */
    private function awards(int $year): Collection
    {
        return LoyaltyAward::query()
            ->with('employee.department')
            ->where('award_year', $year)
            ->join('employees', 'employees.id', '=', 'loyalty_awards.employee_id')
            ->join('departments', 'departments.id', '=', 'employees.department_id')
            ->orderBy('departments.name')
            ->orderBy('employees.last_name')
            ->orderBy('employees.first_name')
            ->orderBy('loyalty_awards.id')
            ->select('loyalty_awards.*')
            ->get();
    }

    /**
     * Every year from the earliest award (or ten years back) to next year.
     *
     * @return array<int, int>
     */
    private function yearOptions(): array
    {
        $first = min(now()->year - 10, (int) (LoyaltyAward::query()->min('award_year') ?? now()->year));
        $last = max(now()->year + 1, (int) (LoyaltyAward::query()->max('award_year') ?? now()->year));
        $years = range($last, $first);

        return array_combine($years, $years);
    }
}
