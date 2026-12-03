<?php

namespace App\Services\LoyaltyAwards;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who qualifies for the CSC loyalty award (CSC MC No. 6, s. 2002): employees
 * in active service who complete 10 years of continuous service in the LGU,
 * then every 5 years after, within the award year. Service is counted from
 * the date hired to December 31 of the award year. Job Order, Contract of
 * Service and elective officials are not covered.
 */
class LoyaltyAwardEligibility
{
    public const FIRST_MILESTONE = 10;

    public const MILESTONE_INTERVAL = 5;

    /**
     * Employment type codes the award does not cover.
     *
     * @var list<string>
     */
    public const EXCLUDED_EMPLOYMENT_TYPES = ['elective', 'job-order', 'contract-of-service'];

    /**
     * The milestone (years of service) the employee completes in the year,
     * or null when the year is not a milestone for them.
     */
    public function milestoneFor(Employee $employee, int $year): ?int
    {
        $years = $year - $employee->date_hired->year;

        if ($years < self::FIRST_MILESTONE || ($years - self::FIRST_MILESTONE) % self::MILESTONE_INTERVAL !== 0) {
            return null;
        }

        return $years;
    }

    /**
     * Employees who reach a milestone in the year and have not been given the
     * award for it yet, by office then name.
     *
     * @return Collection<int, Employee>
     */
    public function qualifiers(int $year): Collection
    {
        return Employee::query()
            ->inService()
            ->with(['department', 'position', 'employmentType', 'loyaltyAwards'])
            ->whereHas('employmentType', fn (Builder $query) => $query->whereNotIn('code', self::EXCLUDED_EMPLOYMENT_TYPES))
            ->whereYear('date_hired', '<=', $year - self::FIRST_MILESTONE)
            ->join('departments', 'departments.id', '=', 'employees.department_id')
            ->orderBy('departments.name')
            ->orderBy('employees.last_name')
            ->orderBy('employees.first_name')
            ->orderBy('employees.id')
            ->select('employees.*')
            ->get()
            ->filter(function (Employee $employee) use ($year): bool {
                $milestone = $this->milestoneFor($employee, $year);

                return $milestone !== null && ! $employee->loyaltyAwards->contains('milestone_years', $milestone);
            })
            ->values();
    }

    /**
     * The cash award for a milestone: ₱10,000 for the first 10 years and
     * ₱5,000 for every 5 years after.
     */
    public function defaultAmount(int $milestone): string
    {
        return $milestone === self::FIRST_MILESTONE ? '10000.00' : '5000.00';
    }
}
