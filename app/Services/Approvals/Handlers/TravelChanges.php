<?php

namespace App\Services\Approvals\Handlers;

use App\Models\Employee;
use App\Models\TravelRecord;
use App\Services\Approvals\ChangeCannotBeApplied;
use App\Services\Approvals\ChangeContext;

/**
 * Applies changes to employees' travel records. The employee's position is
 * copied onto the record when it is added or moved to another employee.
 */
class TravelChanges
{
    public function createTravelRecord(ChangeContext $change): TravelRecord
    {
        $record = new TravelRecord($change->payload);
        $record->position = $this->positionOf($change->input('employee_id'));
        $record->forceFill(['created_by' => $change->author->id])->save();

        return $record;
    }

    public function updateTravelRecord(ChangeContext $change): TravelRecord
    {
        $record = $change->subject(TravelRecord::class);
        $record->fill($change->payload);

        if ($record->isDirty('employee_id')) {
            $record->position = $this->positionOf($record->employee_id);
        }

        $record->save();

        return $record;
    }

    public function deleteTravelRecord(ChangeContext $change): TravelRecord
    {
        $record = $change->subject(TravelRecord::class);
        $record->delete();

        return $record;
    }

    private function positionOf(mixed $employeeId): string
    {
        $employee = Employee::query()->with('position')->find($employeeId)
            ?? throw new ChangeCannotBeApplied(__('The employee this travel is for no longer exists.'));

        return $employee->position?->title ?? '';
    }
}
