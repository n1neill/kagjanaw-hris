<?php

use App\Enums\EmploymentStatus;
use App\Enums\Permission;
use App\Models\AccessRule;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Services\Access\AccessEligibility;
use App\Services\EmployeeService;

describe('evaluating', function () {
    it('allows a permission a rule gives the position in any department', function () {
        $employee = Employee::factory()->withAccount()->create();
        AccessRule::factory()->create(['permission' => Permission::ManageEmployees, 'position_id' => $employee->position_id]);

        $reason = app(AccessEligibility::class)->reasonIneligible($employee->user, Permission::ManageEmployees);

        expect($reason)->toBeNull();
    });

    it('allows a department-scoped rule only in that department', function () {
        $accounting = Department::factory()->create();
        $accountant = Position::factory()->create(['title' => 'Accountant III']);
        AccessRule::factory()->create([
            'permission' => Permission::ProcessPayroll,
            'position_id' => $accountant->id,
            'department_id' => $accounting->id,
        ]);
        $inAccounting = Employee::factory()->withAccount()->create(['position_id' => $accountant->id, 'department_id' => $accounting->id]);
        $elsewhere = Employee::factory()->withAccount()->create(['position_id' => $accountant->id]);

        $eligibility = app(AccessEligibility::class);

        expect($eligibility->reasonIneligible($inAccounting->user, Permission::ProcessPayroll))->toBeNull()
            ->and($eligibility->reasonIneligible($elsewhere->user, Permission::ProcessPayroll))
            ->toBe("Not allowed for Accountant III in {$elsewhere->department->name}.");
    });

    it('refuses an inactive account even when its position qualifies', function () {
        $employee = Employee::factory()->withAccount()->create();
        $employee->user->forceFill(['is_active' => false])->save();
        AccessRule::factory()->create(['permission' => Permission::ManageEmployees, 'position_id' => $employee->position_id]);

        $reason = app(AccessEligibility::class)->reasonIneligible($employee->user, Permission::ManageEmployees);

        expect($reason)->toBe('The account is inactive.');
    });

    it('refuses an employee who is no longer in service', function () {
        $employee = Employee::factory()->withAccount()->separated()->create();
        AccessRule::factory()->create(['permission' => Permission::ManageEmployees, 'position_id' => $employee->position_id]);

        $reason = app(AccessEligibility::class)->reasonIneligible($employee->user, Permission::ManageEmployees);

        expect($reason)->toBe('The employee is no longer in service.');
    });
});

describe('re-evaluating when the employee changes', function () {
    it('revokes granted access the new position does not allow, keeping the rest', function () {
        $employee = Employee::factory()->withAccount()->create();
        $newPosition = Position::factory()->create();
        AccessRule::factory()->create(['permission' => Permission::ProcessPayroll, 'position_id' => $employee->position_id]);
        AccessRule::factory()->create(['permission' => Permission::GenerateReports, 'position_id' => $employee->position_id]);
        AccessRule::factory()->create(['permission' => Permission::GenerateReports, 'position_id' => $newPosition->id]);
        $employee->user->givePermissionTo([Permission::ProcessPayroll->value, Permission::GenerateReports->value]);

        app(EmployeeService::class)->update($employee, ['position_id' => $newPosition->id]);

        $account = $employee->user->fresh();
        expect($account->can(Permission::ProcessPayroll))->toBeFalse()
            ->and($account->can(Permission::GenerateReports))->toBeTrue();
    });

    it('revokes all granted access when the employee separates from service', function () {
        $employee = Employee::factory()->withAccount()->create();
        AccessRule::factory()->create(['permission' => Permission::ProcessPayroll, 'position_id' => $employee->position_id]);
        $employee->user->givePermissionTo(Permission::ProcessPayroll->value);

        app(EmployeeService::class)->update($employee, [
            'employment_status' => EmploymentStatus::Resigned->value,
            'separation_date' => now()->toDateString(),
        ]);

        expect($employee->user->fresh()->can(Permission::ProcessPayroll))->toBeFalse();
    });
});
