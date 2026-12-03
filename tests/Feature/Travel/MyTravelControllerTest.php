<?php

use App\Enums\Role;
use App\Models\Employee;
use App\Models\TravelRecord;
use App\Models\User;

it('shows employees only their own travels', function () {
    $employee = Employee::factory()->withAccount()->create();
    TravelRecord::factory()->for($employee)->create(['destination' => 'Surigao City']);
    TravelRecord::factory()->create(['destination' => 'Butuan City']);

    $response = $this->actingAs($employee->user)->get(route('travel.my'));

    $response->assertOk()
        ->assertSee('Surigao City')
        ->assertDontSee('Butuan City')
        ->assertDontSee(route('travel.create'));
});

it('explains when the account has no employee record', function () {
    $user = User::factory()->employee()->create();

    $response = $this->actingAs($user)->get(route('travel.my'));

    $response->assertSee('Your account is not linked to an employee record.');
});

it('is not available to system administrators', function () {
    $admin = User::factory()->withRole(Role::SystemAdministrator)->create();

    $this->actingAs($admin)->get(route('travel.my'))->assertForbidden();
});
