<?php

use App\Models\Employee;
use App\Models\EmploymentType;
use App\Models\LoyaltyAward;
use App\Models\Position;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-07 09:00:00'));
});

it('lists employees who complete 10 or 15 years of service in the year', function () {
    $tenYears = Employee::factory()->create(['date_hired' => '2016-12-31']);
    $fifteenYears = Employee::factory()->create(['date_hired' => '2011-01-01']);
    Employee::factory()->create(['date_hired' => '2014-06-01']);
    Employee::factory()->create(['date_hired' => '2017-01-01']);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->get(route('loyalty-awards.index', ['year' => 2026]));

    $response->assertOk();
    expect($response->viewData('qualifiers')->map(fn (array $row): array => [$row['employee']->id, $row['milestone'], $row['amount']])->sort()->values()->all())
        ->toEqualCanonicalizing([
            [$tenYears->id, 10, '10000.00'],
            [$fifteenYears->id, 15, '5000.00'],
        ]);
});

it('leaves out employment types the award does not cover', function (string $code) {
    Employee::factory()->for(EmploymentType::factory()->state(['code' => $code]))->create(['date_hired' => '2016-03-01']);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->get(route('loyalty-awards.index', ['year' => 2026]));

    expect($response->viewData('qualifiers'))->toBeEmpty();
})->with([
    'elective officials' => 'elective',
    'job order' => 'job-order',
    'contract of service' => 'contract-of-service',
]);

it('leaves out separated employees', function () {
    Employee::factory()->separated()->create(['date_hired' => '2016-03-01']);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->get(route('loyalty-awards.index', ['year' => 2026]));

    expect($response->viewData('qualifiers'))->toBeEmpty();
});

it('leaves out employees already awarded for the milestone', function () {
    $employee = Employee::factory()->create(['date_hired' => '2016-03-01']);
    LoyaltyAward::factory()->for($employee)->milestone(10)->create(['award_year' => 2026]);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->get(route('loyalty-awards.index', ['year' => 2026]));

    expect($response->viewData('qualifiers'))->toBeEmpty()
        ->and($response->viewData('awards')->modelKeys())->toBe([LoyaltyAward::sole()->id]);
});

it('saves the selected qualifiers as awardees with their milestone, cash award and position', function () {
    $hrOfficer = User::factory()->hrOfficer()->create();
    $selected = Employee::factory()->for(Position::factory()->state(['title' => 'Administrative Officer IV']))->create(['date_hired' => '2011-05-01']);
    $notSelected = Employee::factory()->create(['date_hired' => '2016-05-01']);

    $response = $this->actingAs($hrOfficer)->post(route('loyalty-awards.store'), [
        'award_year' => 2026,
        'awarded_on' => '2026-12-15',
        'awardees' => [
            $selected->id => ['selected' => '1', 'amount' => '7500'],
            $notSelected->id => ['amount' => '10000.00'],
        ],
    ]);

    $response->assertRedirect(route('loyalty-awards.index', ['year' => 2026]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', '1 employee saved as a loyalty awardee.');
    $award = LoyaltyAward::sole();
    expect($award->employee_id)->toBe($selected->id)
        ->and($award->award_year)->toBe(2026)
        ->and($award->milestone_years)->toBe(15)
        ->and($award->amount)->toBe('7500.00')
        ->and($award->position)->toBe('Administrative Officer IV')
        ->and($award->awarded_on->toDateString())->toBe('2026-12-15')
        ->and($award->created_by)->toBe($hrOfficer->id);
});

it('rejects an employee who does not reach a milestone in the year', function () {
    $employee = Employee::factory()->create(['date_hired' => '2014-05-01']);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->post(route('loyalty-awards.store'), [
        'award_year' => 2026,
        'awardees' => [$employee->id => ['selected' => '1', 'amount' => '10000.00']],
    ]);

    $response->assertSessionHasErrors(['awardees' => 'Some selected employees do not qualify for a loyalty award in 2026 or have already received it.']);
    expect(LoyaltyAward::count())->toBe(0);
});

it('rejects an employee already awarded for the milestone', function () {
    $employee = Employee::factory()->create(['date_hired' => '2016-05-01']);
    LoyaltyAward::factory()->for($employee)->milestone(10)->create(['award_year' => 2026]);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->post(route('loyalty-awards.store'), [
        'award_year' => 2026,
        'awardees' => [$employee->id => ['selected' => '1', 'amount' => '10000.00']],
    ]);

    $response->assertSessionHasErrors(['awardees' => 'Some selected employees do not qualify for a loyalty award in 2026 or have already received it.']);
    expect(LoyaltyAward::count())->toBe(1);
});

it('asks for at least one selected employee', function () {
    $employee = Employee::factory()->create(['date_hired' => '2016-05-01']);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->post(route('loyalty-awards.store'), [
        'award_year' => 2026,
        'awardees' => [$employee->id => ['amount' => '10000.00']],
    ]);

    $response->assertSessionHasErrors(['awardees' => 'Select at least one employee to award.']);
    expect(LoyaltyAward::count())->toBe(0);
});

it('rejects a negative cash award', function () {
    $employee = Employee::factory()->create(['date_hired' => '2016-05-01']);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->post(route('loyalty-awards.store'), [
        'award_year' => 2026,
        'awardees' => [$employee->id => ['selected' => '1', 'amount' => '-1']],
    ]);

    $response->assertSessionHasErrors(["awardees.{$employee->id}.amount" => 'The cash award cannot be negative.']);
    expect(LoyaltyAward::count())->toBe(0);
});

it('updates the cash award, date given and remarks of an award', function () {
    $award = LoyaltyAward::factory()->milestone(10)->create(['award_year' => 2026]);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->put(route('loyalty-awards.update', $award), [
        'amount' => '12000.50',
        'awarded_on' => '2026-12-20',
        'remarks' => 'Given at the Christmas program.',
    ]);

    $response->assertRedirect(route('loyalty-awards.index', ['year' => 2026]))->assertSessionHasNoErrors();
    $award->refresh();
    expect($award->amount)->toBe('12000.50')
        ->and($award->awarded_on->toDateString())->toBe('2026-12-20')
        ->and($award->remarks)->toBe('Given at the Christmas program.');
});

it('deletes an award so the employee qualifies again', function () {
    $award = LoyaltyAward::factory()->milestone(10)->create(['award_year' => 2026]);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->delete(route('loyalty-awards.destroy', $award));

    $response->assertRedirect(route('loyalty-awards.index', ['year' => 2026]));
    $this->assertModelMissing($award);
});

it('exports the awardees of the year', function () {
    $employee = Employee::factory()->create(['last_name' => 'Dela Cruz', 'first_name' => 'Juan', 'middle_name' => null]);
    LoyaltyAward::factory()->for($employee)->milestone(10)->create(['award_year' => 2026]);
    $otherYear = Employee::factory()->create(['last_name' => 'Santos', 'first_name' => 'Maria', 'middle_name' => null]);
    LoyaltyAward::factory()->for($otherYear)->milestone(10)->create(['award_year' => 2025]);

    $response = $this->actingAs(User::factory()->hrOfficer()->create())->get(route('loyalty-awards.export', ['format' => 'csv', 'year' => 2026]));

    $response->assertOk()->assertDownload('loyalty-awardees-2026.csv');
    expect($response->streamedContent())->toContain('Dela Cruz, Juan')
        ->toContain('10000.00')
        ->not->toContain('Santos, Maria');
});

it('forbids employees from opening loyalty awards', function () {
    $this->actingAs(User::factory()->employee()->create())
        ->get(route('loyalty-awards.index'))
        ->assertForbidden();
});
