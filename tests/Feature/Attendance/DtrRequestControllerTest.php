<?php

use App\Enums\DtrRequestStatus;
use App\Enums\DtrStatus;
use App\Enums\Role;
use App\Models\DailyTimeRecord;
use App\Models\DtrRequest;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\User;
use App\Notifications\DtrRequestNotification;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-07 18:00:00'));
});

function dtrRequestEmployee(): Employee
{
    return Employee::factory()->withAccount()->create(['date_hired' => '2020-01-06']);
}

/**
 * @return array<string, string>
 */
function fullDayPunches(array $overrides = []): array
{
    return [
        'am_in' => '07:55',
        'am_out' => '12:01',
        'pm_in' => '12:55',
        'pm_out' => '17:00',
        'reason' => 'Delivered payroll documents to the provincial office; came back after office hours.',
        ...$overrides,
    ];
}

describe('filing', function () {
    it('files a request for a missed punch and tells HR', function () {
        Notification::fake();
        $hrOfficer = User::factory()->hrOfficer()->create();
        $employee = dtrRequestEmployee();
        DailyTimeRecord::factory()->for($employee)->missingPunch()->create(['work_date' => '2026-10-06']);

        $response = $this->actingAs($employee->user)->post(route('attendance.requests.store', '2026-10-06'), fullDayPunches());

        $dtrRequest = DtrRequest::sole();
        $response->assertRedirect(route('attendance.requests.show', $dtrRequest))
            ->assertSessionHas('status', 'Your request was sent to the HR office for review.');
        expect($dtrRequest->employee_id)->toBe($employee->id)
            ->and($dtrRequest->status)->toBe(DtrRequestStatus::Pending)
            ->and($dtrRequest->punchTimes())->toBe(['am_in' => '07:55', 'am_out' => '12:01', 'pm_in' => '12:55', 'pm_out' => '17:00'])
            ->and($dtrRequest->filed_by)->toBe($employee->user_id);
        expect($employee->dailyTimeRecords()->sole()->pm_out)->toBeNull();
        Notification::assertSentTo($hrOfficer, DtrRequestNotification::class, fn ($notification) => $notification->status === DtrRequestStatus::Pending);
    });

    it('keeps the proof and shows it only to the employee and HR', function () {
        Storage::fake('uploads');
        $hrOfficer = User::factory()->hrOfficer()->create();
        $employee = dtrRequestEmployee();
        $colleague = dtrRequestEmployee();

        $this->actingAs($employee->user)->post(route('attendance.requests.store', '2026-10-06'), fullDayPunches([
            'attachment' => UploadedFile::fake()->create('pass-slip.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasNoErrors();

        $dtrRequest = DtrRequest::sole();
        Storage::disk('uploads')->assertExists($dtrRequest->attachment_path);
        expect($dtrRequest->attachment_name)->toBe('pass-slip.pdf');

        $this->actingAs($employee->user)->get(route('attendance.requests.attachment', $dtrRequest))->assertOk();
        $this->actingAs($hrOfficer)->get(route('attendance.requests.attachment', $dtrRequest))->assertOk();
        $this->actingAs($colleague->user)->get(route('attendance.requests.attachment', $dtrRequest))->assertNotFound();
    });

    it('only accepts days from the start of last month up to today', function (string $date) {
        $employee = dtrRequestEmployee();

        $this->actingAs($employee->user)->get(route('attendance.requests.create', $date))->assertNotFound();
        $this->actingAs($employee->user)->post(route('attendance.requests.store', $date), fullDayPunches())->assertNotFound();

        expect(DtrRequest::count())->toBe(0);
    })->with([
        'before last month' => '2026-08-31',
        'tomorrow' => '2026-10-08',
    ]);

    it('refuses holidays and days without office hours', function (string $date) {
        Holiday::factory()->create(['date' => '2026-10-02', 'name' => 'Municipal Foundation Day']);
        $employee = dtrRequestEmployee();

        $this->actingAs($employee->user)->get(route('attendance.requests.create', $date))->assertNotFound();
        $this->actingAs($employee->user)->post(route('attendance.requests.store', $date), fullDayPunches())->assertNotFound();

        expect(DtrRequest::count())->toBe(0);
    })->with([
        'holiday' => '2026-10-02',
        'Saturday' => '2026-10-03',
        'Sunday' => '2026-10-04',
    ]);

    it('accepts a day from last month', function () {
        $employee = dtrRequestEmployee();

        $this->actingAs($employee->user)->get(route('attendance.requests.create', '2026-09-01'))->assertOk();
        $this->actingAs($employee->user)->post(route('attendance.requests.store', '2026-09-01'), fullDayPunches())->assertSessionHasNoErrors();

        expect(DtrRequest::sole()->work_date->toDateString())->toBe('2026-09-01');
    });

    it('allows one pending request per day', function () {
        $employee = dtrRequestEmployee();
        $pending = DtrRequest::factory()->for($employee)->create(['work_date' => '2026-10-06']);

        $this->actingAs($employee->user)->get(route('attendance.requests.create', '2026-10-06'))
            ->assertRedirect(route('attendance.requests.show', $pending));

        $this->actingAs($employee->user)->post(route('attendance.requests.store', '2026-10-06'), fullDayPunches())
            ->assertSessionHasErrors(['date' => 'You already have a pending request for this day.']);

        expect(DtrRequest::count())->toBe(1);
    });

    it('requires a reason and a change to the day', function () {
        $employee = dtrRequestEmployee();
        DailyTimeRecord::factory()->for($employee)->create(['work_date' => '2026-10-06', 'pm_out' => '17:00']);

        $this->actingAs($employee->user)->post(route('attendance.requests.store', '2026-10-06'), fullDayPunches(['reason' => '']))
            ->assertSessionHasErrors(['reason' => 'The reason field is required.', 'am_in' => 'No punches were changed.']);

        expect(DtrRequest::count())->toBe(0);
    });

    it('lets the employee request a correction from My Attendance', function () {
        Holiday::factory()->create(['date' => '2026-10-02', 'name' => 'Municipal Foundation Day']);
        $employee = dtrRequestEmployee();
        $pending = DtrRequest::factory()->for($employee)->create(['work_date' => '2026-10-05']);

        $this->actingAs($employee->user)->get(route('attendance.my', ['month' => '2026-10']))
            ->assertOk()
            ->assertSee(route('attendance.requests.create', '2026-10-06'))
            ->assertSee(route('attendance.requests.create', '2026-10-01'))
            ->assertSee(route('attendance.requests.show', $pending))
            ->assertDontSee(route('attendance.requests.create', '2026-10-05'))
            ->assertDontSee(route('attendance.requests.create', '2026-10-02'))
            ->assertDontSee(route('attendance.requests.create', '2026-10-03'))
            ->assertDontSee(route('attendance.requests.create', '2026-10-04'))
            ->assertDontSee(route('attendance.requests.create', '2026-10-08'));
    });
});

describe('review', function () {
    it('corrects the DTR on approval, recording the reviewer and the employee\'s reason', function () {
        Notification::fake();
        $hrOfficer = User::factory()->hrOfficer()->create();
        $employee = dtrRequestEmployee();
        $record = DailyTimeRecord::factory()->for($employee)->missingPunch()->create(['work_date' => '2026-10-06']);
        $dtrRequest = DtrRequest::factory()->for($employee)->create(['work_date' => '2026-10-06']);

        $this->actingAs($hrOfficer)->post(route('attendance.requests.approve', $dtrRequest), ['remarks' => 'Pass slip on file.'])
            ->assertRedirect(route('attendance.requests.show', $dtrRequest))
            ->assertSessionHas('status', 'The request was approved and the DTR was corrected.');

        $record->refresh();
        expect($record->pm_out)->toBe('17:00:00')
            ->and($record->status)->toBe(DtrStatus::Present)
            ->and($record->is_adjusted)->toBeTrue();

        $adjustment = $record->adjustments()->sole();
        expect($adjustment->user_id)->toBe($hrOfficer->id)
            ->and($adjustment->changes)->toBe(['pm_out' => ['from' => null, 'to' => '17:00']])
            ->and($adjustment->reason)->toBe("DTR request #{$dtrRequest->id}: {$dtrRequest->reason}");

        $dtrRequest->refresh();
        expect($dtrRequest->status)->toBe(DtrRequestStatus::Approved)
            ->and($dtrRequest->decided_by)->toBe($hrOfficer->id)
            ->and($dtrRequest->decision_remarks)->toBe('Pass slip on file.');
        Notification::assertSentTo($employee->user, DtrRequestNotification::class, fn ($notification) => $notification->status === DtrRequestStatus::Approved);
    });

    it('leaves the DTR as it is on rejection, which needs a reason', function () {
        Notification::fake();
        $hrOfficer = User::factory()->hrOfficer()->create();
        $employee = dtrRequestEmployee();
        $record = DailyTimeRecord::factory()->for($employee)->missingPunch()->create(['work_date' => '2026-10-06']);
        $dtrRequest = DtrRequest::factory()->for($employee)->create(['work_date' => '2026-10-06']);

        $this->actingAs($hrOfficer)->post(route('attendance.requests.reject', $dtrRequest), ['remarks' => ''])
            ->assertSessionHasErrors(['remarks' => 'Give the reason in the remarks.']);
        expect($dtrRequest->fresh()->status)->toBe(DtrRequestStatus::Pending);

        $this->actingAs($hrOfficer)->post(route('attendance.requests.reject', $dtrRequest), ['remarks' => 'No pass slip was filed for that day.'])
            ->assertSessionHasNoErrors();

        expect($dtrRequest->fresh()->status)->toBe(DtrRequestStatus::Rejected)
            ->and($record->fresh()->pm_out)->toBeNull()
            ->and($record->adjustments()->count())->toBe(0);
        Notification::assertSentTo($employee->user, DtrRequestNotification::class, fn ($notification) => $notification->status === DtrRequestStatus::Rejected);
    });

    it('does not let HR decide a request twice', function () {
        $hrOfficer = User::factory()->hrOfficer()->create();
        $dtrRequest = DtrRequest::factory()->rejected()->create(['employee_id' => dtrRequestEmployee()->id]);

        $this->actingAs($hrOfficer)->post(route('attendance.requests.approve', $dtrRequest))->assertForbidden();
    });

    it('does not let an HR Officer decide their own request', function () {
        $hrEmployee = Employee::factory()->withAccount(Role::HrOfficer)->create(['date_hired' => '2020-01-06']);
        $dtrRequest = DtrRequest::factory()->for($hrEmployee)->create(['work_date' => '2026-10-06']);

        $this->actingAs($hrEmployee->user)->post(route('attendance.requests.approve', $dtrRequest))->assertForbidden();
        expect($dtrRequest->fresh()->status)->toBe(DtrRequestStatus::Pending);
    });

    it('lists pending requests for HR', function () {
        $hrOfficer = User::factory()->hrOfficer()->create();
        $pending = DtrRequest::factory()->create(['employee_id' => dtrRequestEmployee()->id]);
        $rejected = DtrRequest::factory()->rejected()->create(['employee_id' => dtrRequestEmployee()->id]);

        $this->actingAs($hrOfficer)->get(route('attendance.requests.index'))
            ->assertOk()
            ->assertSee(route('attendance.requests.show', $pending))
            ->assertDontSee(route('attendance.requests.show', $rejected));
    });
});

describe('withdrawing', function () {
    it('lets the employee withdraw a pending request', function () {
        $employee = dtrRequestEmployee();
        $dtrRequest = DtrRequest::factory()->for($employee)->create();

        $this->actingAs($employee->user)->post(route('attendance.requests.cancel', $dtrRequest))
            ->assertSessionHas('status', 'The request was withdrawn.');

        expect($dtrRequest->fresh()->status)->toBe(DtrRequestStatus::Cancelled);
    });

    it('does not let anyone else withdraw it', function () {
        $hrOfficer = User::factory()->hrOfficer()->create();
        $dtrRequest = DtrRequest::factory()->create(['employee_id' => dtrRequestEmployee()->id]);

        $this->actingAs($hrOfficer)->post(route('attendance.requests.cancel', $dtrRequest))->assertForbidden();
        $this->actingAs(dtrRequestEmployee()->user)->get(route('attendance.requests.show', $dtrRequest))->assertNotFound();

        expect($dtrRequest->fresh()->status)->toBe(DtrRequestStatus::Pending);
    });
});
