<?php

use App\Enums\AuditEvent;
use App\Enums\ChangeAction;
use App\Enums\ChangeRequestStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\AccessRule;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\ChangeRequestNotification;
use Illuminate\Support\Facades\Notification;

/**
 * An employee account whose position an access rule allows the permissions for.
 */
function accountEligibleFor(Permission ...$permissions): User
{
    $employee = Employee::factory()->withAccount()->create();

    foreach ($permissions as $permission) {
        AccessRule::factory()->create(['permission' => $permission, 'position_id' => $employee->position_id]);
    }

    return $employee->user;
}

describe('edit', function () {
    it('offers only the permissions the employee\'s position allows, with the reason for the rest', function () {
        $admin = User::factory()->systemAdministrator()->create();
        $account = accountEligibleFor(Permission::ProcessPayroll);
        $employee = $account->employee()->with(['position', 'department'])->first();

        $response = $this->actingAs($admin)->get(route('admin.users.edit', $account));

        $response->assertSee('Additional access')
            ->assertSee('value="payroll.process"', escape: false)
            ->assertDontSee('value="employees.manage"', escape: false)
            ->assertDontSee('value="users.manage"', escape: false)
            ->assertSee("Not allowed for {$employee->position->title} in {$employee->department->name}.");
    });

    it('shows a permission waiting for approval as not selectable', function () {
        $admin = User::factory()->systemAdministrator()->create();
        $account = accountEligibleFor(Permission::ProcessPayroll);
        $this->actingAs($admin)->put(route('admin.users.permissions', $account), ['permissions' => [Permission::ProcessPayroll->value]]);

        $response = $this->actingAs($admin)->get(route('admin.users.edit', $account));

        $response->assertSee('Awaiting HR approval')
            ->assertDontSee('value="payroll.process"', escape: false);
    });

    it('does not offer additional access on the administrator\'s own account', function () {
        $admin = User::factory()->systemAdministrator()->create();

        $response = $this->actingAs($admin)->get(route('admin.users.edit', $admin));

        $response->assertOk()->assertDontSee('Additional access');
    });
});

describe('update', function () {
    it('sends an eligible permission to HR Officers for approval instead of granting it', function () {
        Notification::fake();
        $admin = User::factory()->systemAdministrator()->create();
        $hrOfficer = User::factory()->hrOfficer()->create();
        $account = accountEligibleFor(Permission::ProcessPayroll);

        $response = $this->actingAs($admin)->put(route('admin.users.permissions', $account), [
            'permissions' => [Permission::ProcessPayroll->value],
        ]);

        $response->assertRedirect(route('admin.users.edit', $account))
            ->assertSessionHas('status', '1 access request was sent to an HR Officer for approval.');
        expect($account->fresh()->can(Permission::ProcessPayroll))->toBeFalse();
        expect(ChangeRequest::sole())
            ->action->toBe(ChangeAction::GrantPermission)
            ->status->toBe(ChangeRequestStatus::Pending)
            ->requested_by->toBe($admin->id)
            ->subject_id->toBe($account->id)
            ->payload->permission->toBe(Permission::ProcessPayroll->value);
        Notification::assertSentTo($hrOfficer, ChangeRequestNotification::class);
    });

    it('does not request a permission again while it waits for approval', function () {
        $admin = User::factory()->systemAdministrator()->create();
        $account = accountEligibleFor(Permission::ProcessPayroll);

        $this->actingAs($admin)->put(route('admin.users.permissions', $account), ['permissions' => [Permission::ProcessPayroll->value]]);
        $this->actingAs($admin)->put(route('admin.users.permissions', $account), ['permissions' => [Permission::ProcessPayroll->value]]);

        expect(ChangeRequest::query()->count())->toBe(1);
    });

    it('refuses a permission the employee\'s position does not allow', function () {
        $admin = User::factory()->systemAdministrator()->create();
        $account = accountEligibleFor(Permission::ProcessPayroll);
        $employee = $account->employee()->with(['position', 'department'])->first();

        $response = $this->actingAs($admin)->put(route('admin.users.permissions', $account), [
            'permissions' => [Permission::ManageEmployees->value],
        ]);

        $response->assertSessionHasErrors([
            'permissions' => "Manage employees: Not allowed for {$employee->position->title} in {$employee->department->name}.",
        ]);
        expect(ChangeRequest::query()->exists())->toBeFalse();
    });

    it('refuses any permission for an account with no employee record', function () {
        $admin = User::factory()->systemAdministrator()->create();
        $account = User::factory()->employee()->create();

        $response = $this->actingAs($admin)->put(route('admin.users.permissions', $account), [
            'permissions' => [Permission::ProcessPayroll->value],
        ]);

        $response->assertSessionHasErrors(['permissions' => 'Process payroll: The account is not linked to an employee record.']);
        expect(ChangeRequest::query()->exists())->toBeFalse();
    });

    it('removes access immediately, recording the change', function () {
        $admin = User::factory()->systemAdministrator()->create();
        $account = User::factory()->employee()->create(['name' => 'Ana Reyes']);
        $account->givePermissionTo([Permission::ManageAttendance->value, Permission::ManageEmployees->value]);

        $response = $this->actingAs($admin)->put(route('admin.users.permissions', $account), [
            'permissions' => [Permission::ManageEmployees->value],
        ]);

        $response->assertRedirect(route('admin.users.edit', $account))
            ->assertSessionHas('status', 'Access removed from Ana Reyes.');
        $account = $account->fresh();
        expect($account->can(Permission::ManageAttendance))->toBeFalse()
            ->and($account->can(Permission::ManageEmployees))->toBeTrue()
            ->and(ChangeRequest::query()->exists())->toBeFalse();

        $entry = AuditLog::query()->where('event', AuditEvent::Updated)->latest('id')->first();
        expect($entry->old_values)->toBe(['additional_access' => 'Manage attendance, Manage employees'])
            ->and($entry->new_values)->toBe(['additional_access' => 'Manage employees']);
    });

    it('removes every grant when no permission is checked', function () {
        $admin = User::factory()->systemAdministrator()->create();
        $account = User::factory()->employee()->create();
        $account->givePermissionTo(Permission::ManageEmployees->value);

        $this->actingAs($admin)->put(route('admin.users.permissions', $account), []);

        expect($account->fresh()->can(Permission::ManageEmployees))->toBeFalse();
    });

    it('rejects permissions outside HR administration', function (Permission $permission) {
        $admin = User::factory()->systemAdministrator()->create();
        $account = User::factory()->employee()->create();

        $response = $this->actingAs($admin)->put(route('admin.users.permissions', $account), [
            'permissions' => [$permission->value],
        ]);

        $response->assertSessionHasErrors('permissions.0');
        expect($account->fresh()->can($permission))->toBeFalse();
    })->with([
        'manage users' => Permission::ManageUsers,
        'manage backups' => Permission::ManageBackups,
        'approve changes' => Permission::ApproveChanges,
    ]);

    it('forbids administrators from granting access to themselves', function () {
        $admin = User::factory()->systemAdministrator()->create();

        $response = $this->actingAs($admin)->put(route('admin.users.permissions', $admin), [
            'permissions' => [Permission::ProcessPayroll->value],
        ]);

        $response->assertForbidden();
        expect($admin->fresh()->can(Permission::ProcessPayroll))->toBeFalse();
    });

    it('forbids roles without the manage users permission', function () {
        $hrOfficer = User::factory()->withRole(Role::HrOfficer)->create();
        $account = User::factory()->employee()->create();

        $response = $this->actingAs($hrOfficer)->put(route('admin.users.permissions', $account), [
            'permissions' => [Permission::ProcessPayroll->value],
        ]);

        $response->assertForbidden();
        expect($account->fresh()->can(Permission::ProcessPayroll))->toBeFalse();
    });
});
