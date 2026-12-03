<?php

use App\Enums\Permission;
use App\Models\AccessRule;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;

it('adds a rule allowing a position to be granted a permission', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $position = Position::factory()->create();
    $department = Department::factory()->create();

    $response = $this->actingAs($hrOfficer)->post(route('reference-data.access-rules.store'), [
        'permission' => Permission::ProcessPayroll->value,
        'position_id' => $position->id,
        'department_id' => $department->id,
    ]);

    $response->assertRedirect(route('reference-data.access-rules.index'))
        ->assertSessionHas('status', 'Access rule added.');
    expect(AccessRule::sole())
        ->permission->toBe(Permission::ProcessPayroll)
        ->position_id->toBe($position->id)
        ->department_id->toBe($department->id);
});

it('rejects a permission that cannot be granted on top of a role', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();

    $response = $this->actingAs($hrOfficer)->post(route('reference-data.access-rules.store'), [
        'permission' => Permission::ManageUsers->value,
        'position_id' => Position::factory()->create()->id,
    ]);

    $response->assertSessionHasErrors(['permission' => 'The selected permission is invalid.']);
    expect(AccessRule::query()->exists())->toBeFalse();
});

it('rejects a duplicate rule for any department', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $rule = AccessRule::factory()->create(['permission' => Permission::ProcessPayroll]);

    $response = $this->actingAs($hrOfficer)->post(route('reference-data.access-rules.store'), [
        'permission' => Permission::ProcessPayroll->value,
        'position_id' => $rule->position_id,
    ]);

    $response->assertSessionHasErrors(['permission' => 'This access rule already exists.']);
    expect(AccessRule::query()->count())->toBe(1);
});

it('lists the rules', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $position = Position::factory()->create(['title' => 'Accountant III']);
    AccessRule::factory()->create(['permission' => Permission::ProcessPayroll, 'position_id' => $position->id]);

    $response = $this->actingAs($hrOfficer)->get(route('reference-data.access-rules.index'));

    $response->assertOk()->assertSeeInOrder(['Process payroll', 'Accountant III', 'Any department']);
});

it('removes a rule and revokes the access only it allowed', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $department = Department::factory()->create();
    $position = Position::factory()->create();
    $rule = AccessRule::factory()->create(['permission' => Permission::ProcessPayroll, 'position_id' => $position->id]);
    AccessRule::factory()->create(['permission' => Permission::ProcessPayroll, 'position_id' => $position->id, 'department_id' => $department->id]);
    $stillCovered = Employee::factory()->withAccount()->create(['position_id' => $position->id, 'department_id' => $department->id])->user;
    $noLongerCovered = Employee::factory()->withAccount()->create(['position_id' => $position->id])->user;
    $stillCovered->givePermissionTo(Permission::ProcessPayroll->value);
    $noLongerCovered->givePermissionTo(Permission::ProcessPayroll->value);

    $response = $this->actingAs($hrOfficer)->delete(route('reference-data.access-rules.destroy', $rule));

    $response->assertRedirect(route('reference-data.access-rules.index'));
    expect(AccessRule::query()->whereKey($rule->id)->exists())->toBeFalse()
        ->and($stillCovered->fresh()->can(Permission::ProcessPayroll))->toBeTrue()
        ->and($noLongerCovered->fresh()->can(Permission::ProcessPayroll))->toBeFalse();
});
