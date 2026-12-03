<?php

namespace App\Services;

use App\Enums\EmploymentStatus;
use App\Enums\LeaveLedgerEntryType;
use App\Enums\Role;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Services\Access\AccessEligibility;
use App\Services\Attendance\AttendanceSyncService;
use App\Services\Leave\LeaveDays;
use App\Services\Leave\LeaveLedger;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Maintains employee records and the login account that belongs to each one.
 *
 * Every employee gets an Employee-role account whose username is the employee
 * number. The account's name and username follow the employee record, and the
 * account is deactivated when the employee separates from service. Granted
 * access the employee no longer qualifies for after a change of position,
 * department or status is revoked. When an employee is given a biometric
 * user ID, earlier punches from that unknown ID are attached to them. A new
 * employee whose employment type earns leave credits starts with 15 days
 * each of vacation and sick leave.
 */
class EmployeeService
{
    /**
     * Days of vacation leave and of sick leave a new employee starts with.
     */
    public const INITIAL_LEAVE_CREDITS = '15.000';

    public function __construct(
        private UserService $users,
        private AttendanceSyncService $attendance,
        private LeaveLedger $ledger,
        private AccessEligibility $access,
    ) {}

    /**
     * Create the employee, their login account and their starting leave credits.
     *
     * @param  array<string, mixed>  $data  Validated employee attributes plus an optional "email" for the account.
     * @return array{employee: Employee, temporaryPassword: string}
     */
    public function create(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $employee = new Employee(Arr::except($data, ['email', 'employee_number']));
            $employee->employee_number = $this->nextEmployeeNumber((string) $data['date_hired']);

            $temporaryPassword = $this->generateTemporaryPassword();

            $user = $this->users->create([
                'name' => $employee->full_name,
                'username' => $employee->employee_number,
                'email' => $data['email'] ?? null,
                'password' => $temporaryPassword,
                'role' => Role::Employee->value,
            ]);

            $employee->user()->associate($user);
            $employee->save();

            $this->syncAccountStatus($employee);
            $this->attendance->linkUnknownLogs($employee);
            $this->grantInitialLeaveCredits($employee);

            return ['employee' => $employee, 'temporaryPassword' => $temporaryPassword];
        });
    }

    /**
     * @param  array<string, mixed>  $data  Validated employee attributes plus an optional "email" for the account.
     */
    public function update(Employee $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data): Employee {
            $statusChanged = isset($data['employment_status'])
                && EmploymentStatus::from($data['employment_status']) !== $employee->employment_status;

            $employee->update(Arr::except($data, ['email', 'employee_number']));

            if ($employee->wasChanged('biometric_user_id')) {
                $this->attendance->linkUnknownLogs($employee);
            }

            if ($employee->user !== null) {
                $employee->user->update([
                    'name' => $employee->full_name,
                    'username' => $employee->employee_number,
                    'email' => $data['email'] ?? null,
                ]);

                if ($statusChanged) {
                    $this->syncAccountStatus($employee);
                }

                if ($employee->wasChanged(['position_id', 'department_id', 'employment_status'])) {
                    $this->access->revokeIneligible($employee->user);
                }
            }

            return $employee;
        });
    }

    /**
     * Opens the leave card with the starting vacation and sick leave credits,
     * dated the day before hire so the first month of service still earns
     * its prorated credits.
     */
    private function grantInitialLeaveCredits(Employee $employee): void
    {
        if (! $employee->earnsLeaveCredits()) {
            return;
        }

        $days = LeaveDays::toThousandths(self::INITIAL_LEAVE_CREDITS);
        $entryDate = $employee->date_hired->toImmutable()->subDay();
        $particulars = __('Initial leave credits');

        foreach ([LeaveType::vacation(), LeaveType::sick()] as $ledgerType) {
            $this->ledger->post($employee, $ledgerType, LeaveLedgerEntryType::OpeningBalance, $days, $particulars, $entryDate);
        }
    }

    /**
     * The next employee ID for the year of hire, formatted YYYY-NNNN. The
     * sequence restarts each year; the latest row is locked so two employees
     * added at once cannot receive the same number.
     */
    private function nextEmployeeNumber(string $dateHired): string
    {
        $year = Carbon::parse($dateHired)->year;

        $latest = Employee::query()
            ->where('employee_number', 'like', $year.'-%')
            ->lockForUpdate()
            ->pluck('employee_number')
            ->map(fn (string $number): int => (int) substr($number, 5))
            ->max() ?? 0;

        return sprintf('%d-%04d', $year, $latest + 1);
    }

    /**
     * Separated employees cannot sign in; returning to service restores access.
     */
    private function syncAccountStatus(Employee $employee): void
    {
        $employee->user?->forceFill([
            'is_active' => $employee->employment_status->isInService(),
        ])->save();
    }

    /**
     * A 12-character password that satisfies the password policy, without
     * look-alike characters, so HR can read it out or write it down.
     */
    private function generateTemporaryPassword(): string
    {
        $pools = [
            'ABCDEFGHJKLMNPQRSTUVWXYZ',
            'abcdefghijkmnpqrstuvwxyz',
            '23456789',
            '!@#$%*?',
        ];

        $characters = array_map(fn (string $pool): string => $pool[random_int(0, strlen($pool) - 1)], $pools);

        $all = implode('', $pools);

        while (count($characters) < 12) {
            $characters[] = $all[random_int(0, strlen($all) - 1)];
        }

        for ($index = count($characters) - 1; $index > 0; $index--) {
            $swapIndex = random_int(0, $index);
            [$characters[$index], $characters[$swapIndex]] = [$characters[$swapIndex], $characters[$index]];
        }

        return implode('', $characters);
    }
}
