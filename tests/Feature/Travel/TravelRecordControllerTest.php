<?php

use App\Enums\Role;
use App\Enums\TravelStatus;
use App\Models\Employee;
use App\Models\Position;
use App\Models\TravelRecord;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-07 09:00:00'));
});

/**
 * @return array<string, mixed>
 */
function travelInput(Employee $employee, array $overrides = []): array
{
    return [
        'employee_id' => $employee->id,
        'travel_order_number' => '2026-101',
        'destination' => 'Surigao City',
        'purpose' => 'Attend the provincial HR summit.',
        'departure_date' => '2026-10-12',
        'return_date' => '2026-10-14',
        'remarks' => '',
        'liquidation_submitted' => '0',
        'liquidation_submitted_on' => '',
        'is_cancelled' => '0',
        ...$overrides,
    ];
}

it('records a travel with the employee\'s current position', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $employee = Employee::factory()->for(Position::factory()->state(['title' => 'Community Affairs Officer II']))->create();

    $response = $this->actingAs($hrOfficer)->post(route('travel.store'), travelInput($employee));

    $response->assertRedirect(route('travel.index'))->assertSessionHasNoErrors();
    $record = TravelRecord::sole();
    expect($record->employee_id)->toBe($employee->id)
        ->and($record->position)->toBe('Community Affairs Officer II')
        ->and($record->destination)->toBe('Surigao City')
        ->and($record->created_by)->toBe($hrOfficer->id)
        ->and($record->status())->toBe(TravelStatus::Scheduled);
});

it('rejects a return date before the departure date', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $employee = Employee::factory()->create();

    $response = $this->actingAs($hrOfficer)->post(route('travel.store'), travelInput($employee, ['return_date' => '2026-10-11']));

    $response->assertSessionHasErrors(['return_date' => 'The return date cannot be before the departure date.']);
    expect(TravelRecord::count())->toBe(0);
});

it('rejects a travel that overlaps another travel of the same employee', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $employee = Employee::factory()->create();
    TravelRecord::factory()->for($employee)->between('2026-10-14', '2026-10-16')->create(['destination' => 'Butuan City']);

    $response = $this->actingAs($hrOfficer)->post(route('travel.store'), travelInput($employee));

    $response->assertSessionHasErrors(['departure_date' => 'This employee is already on travel to Butuan City from Oct 14, 2026 to Oct 16, 2026.']);
});

it('allows a travel on the dates of a cancelled one', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $employee = Employee::factory()->create();
    TravelRecord::factory()->for($employee)->between('2026-10-12', '2026-10-14')->cancelled()->create();

    $response = $this->actingAs($hrOfficer)->post(route('travel.store'), travelInput($employee));

    $response->assertSessionHasNoErrors();
    expect(TravelRecord::count())->toBe(2);
});

it('updates a travel, taking the position of a newly chosen employee', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $record = TravelRecord::factory()->between('2026-10-01', '2026-10-03')->create(['position' => 'Clerk I']);
    $replacement = Employee::factory()->for(Position::factory()->state(['title' => 'Administrative Aide IV']))->create();

    $response = $this->actingAs($hrOfficer)->put(route('travel.update', $record), travelInput($replacement, [
        'departure_date' => '2026-10-01',
        'return_date' => '2026-10-03',
        'liquidation_submitted' => '1',
        'liquidation_submitted_on' => '2026-10-06',
    ]));

    $response->assertRedirect(route('travel.index'))->assertSessionHasNoErrors();
    $record->refresh();
    expect($record->employee_id)->toBe($replacement->id)
        ->and($record->position)->toBe('Administrative Aide IV')
        ->and($record->liquidation_submitted)->toBeTrue()
        ->and($record->liquidation_submitted_on->toDateString())->toBe('2026-10-06');
});

it('keeps the recorded position when the same employee\'s travel is edited', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $record = TravelRecord::factory()->between('2026-10-12', '2026-10-14')->create(['position' => 'Clerk I']);

    $this->actingAs($hrOfficer)->put(route('travel.update', $record), travelInput($record->employee, ['destination' => 'Tandag City']));

    $record->refresh();
    expect($record->destination)->toBe('Tandag City')
        ->and($record->position)->toBe('Clerk I');
});

it('clears the liquidation date when the liquidation is unticked', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $record = TravelRecord::factory()->between('2026-10-01', '2026-10-03')->create(['liquidation_submitted' => true, 'liquidation_submitted_on' => '2026-10-05']);

    $this->actingAs($hrOfficer)->put(route('travel.update', $record), travelInput($record->employee, [
        'departure_date' => '2026-10-01',
        'return_date' => '2026-10-03',
        'liquidation_submitted' => '0',
        'liquidation_submitted_on' => '2026-10-05',
    ]));

    $record->refresh();
    expect($record->liquidation_submitted)->toBeFalse()
        ->and($record->liquidation_submitted_on)->toBeNull();
});

it('deletes a travel record', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $record = TravelRecord::factory()->create();

    $response = $this->actingAs($hrOfficer)->delete(route('travel.destroy', $record));

    $response->assertRedirect(route('travel.index'));
    $this->assertModelMissing($record);
});

it('shows each travel\'s status from its dates', function (string $departure, string $return, bool $cancelled, string $expected) {
    $hrOfficer = User::factory()->hrOfficer()->create();
    TravelRecord::factory()->between($departure, $return)->create(['is_cancelled' => $cancelled]);

    $response = $this->actingAs($hrOfficer)->get(route('travel.index'));

    $response->assertOk()->assertViewHas('records', fn ($records): bool => $records->sole()->status()->label() === $expected);
})->with([
    'departs tomorrow' => ['2026-10-08', '2026-10-09', false, 'Scheduled'],
    'departs today' => ['2026-10-07', '2026-10-09', false, 'On travel'],
    'returns today' => ['2026-10-05', '2026-10-07', false, 'On travel'],
    'returned yesterday' => ['2026-10-05', '2026-10-06', false, 'Returned'],
    'cancelled while it would be ongoing' => ['2026-10-06', '2026-10-08', true, 'Cancelled'],
]);

it('lists only the employees on travel today when filtered by that status', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $onTravel = TravelRecord::factory()->between('2026-10-06', '2026-10-08')->create();
    TravelRecord::factory()->between('2026-10-09', '2026-10-10')->create();
    TravelRecord::factory()->between('2026-10-01', '2026-10-02')->create();
    TravelRecord::factory()->between('2026-10-06', '2026-10-08')->cancelled()->create();

    $response = $this->actingAs($hrOfficer)->get(route('travel.index', ['status' => 'on-travel']));

    $response->assertViewHas('records', fn ($records): bool => $records->modelKeys() === [$onTravel->id])
        ->assertViewHas('onTravelCount', 1);
});

it('filters travels by the month and year of departure', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $match = TravelRecord::factory()->between('2026-09-29', '2026-10-01')->create();
    TravelRecord::factory()->between('2026-10-01', '2026-10-02')->create();
    TravelRecord::factory()->between('2025-09-10', '2025-09-11')->create();

    $response = $this->actingAs($hrOfficer)->get(route('travel.index', ['month' => 9, 'year' => 2026]));

    $response->assertViewHas('records', fn ($records): bool => $records->modelKeys() === [$match->id]);
});

it('is only available to HR officers', function (Role $role) {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)->get(route('travel.index'))->assertForbidden();
})->with(['system administrator' => Role::SystemAdministrator, 'department head' => Role::DepartmentHead, 'employee' => Role::Employee]);
