<?php

namespace App\Services\Reports;

use App\Models\LoyaltyAward;
use App\Services\Payroll\Money;
use Illuminate\Support\Collection;

/**
 * The list of loyalty awardees for a year, with the cash award and its total.
 */
class LoyaltyAwardReport
{
    /**
     * @param  Collection<int, LoyaltyAward>  $awards
     */
    public function report(Collection $awards, int $year): Report
    {
        $total = $awards->sum(fn (LoyaltyAward $award): int => Money::toCentavos($award->amount));

        return new Report(
            title: __('Loyalty Awardees'),
            subtitle: __('Award year :year · as of :date', ['year' => $year, 'date' => now()->format('F j, Y')]),
            sections: [new ReportSection(
                columns: ['No.', 'Employee ID', 'Name', 'Position', 'Office', 'Date hired', 'Years of service', 'Amount', 'Date given'],
                rows: $awards->values()->map(fn (LoyaltyAward $award, int $index): array => [
                    $index + 1,
                    $award->employee->employee_number,
                    $award->employee->sortable_name,
                    $award->position,
                    $award->employee->department->name,
                    $award->employee->date_hired->format('Y-m-d'),
                    $award->milestone_years,
                    $award->amount,
                    $award->awarded_on?->format('Y-m-d') ?? '',
                ])->all(),
                totals: ['', '', 'Total', '', '', '', '', Money::toDecimal($total), ''],
                moneyColumns: [7],
                numberColumns: [0, 6],
            )],
            filename: 'loyalty-awardees-'.$year,
        );
    }
}
