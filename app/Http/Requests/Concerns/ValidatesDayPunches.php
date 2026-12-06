<?php

namespace App\Http\Requests\Concerns;

use App\Models\Employee;
use App\Services\Attendance\DtrCorrectionService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Validator;

/**
 * The four punches of one DTR day ("HH:MM", each optional), as entered to
 * correct the day: they must be in time order and differ from the day's
 * current punches. Using requests implement employee() and workDate().
 */
trait ValidatesDayPunches
{
    abstract public function employee(): Employee;

    abstract public function workDate(): CarbonImmutable;

    /**
     * @return array<string, list<string>>
     */
    protected function punchRules(): array
    {
        return array_fill_keys(DtrCorrectionService::PUNCH_FIELDS, ['nullable', 'date_format:H:i']);
    }

    protected function validatePunchesAreOrderedAndChanged(Validator $validator): void
    {
        if ($validator->errors()->hasAny(DtrCorrectionService::PUNCH_FIELDS)) {
            return;
        }

        $previousField = null;

        foreach (DtrCorrectionService::PUNCH_FIELDS as $field) {
            $value = $this->input($field);

            if (blank($value)) {
                continue;
            }

            if ($previousField !== null && $value <= $this->input($previousField)) {
                $validator->errors()->add($field, __('This punch must be later than the one before it.'));

                return;
            }

            $previousField = $field;
        }

        $service = app(DtrCorrectionService::class);
        $current = $service->punchTimes($service->recordFor($this->employee(), $this->workDate()));

        $unchanged = collect(DtrCorrectionService::PUNCH_FIELDS)
            ->every(fn (string $field): bool => $current[$field] === ($this->input($field) ?: null));

        if ($unchanged) {
            $validator->errors()->add('am_in', __('No punches were changed.'));
        }
    }

    /**
     * @return array<string, string>
     */
    protected function punchAttributes(): array
    {
        return [
            'am_in' => 'morning arrival',
            'am_out' => 'morning departure',
            'pm_in' => 'afternoon arrival',
            'pm_out' => 'afternoon departure',
        ];
    }

    /**
     * @return array{am_in: ?string, am_out: ?string, pm_in: ?string, pm_out: ?string}
     */
    public function punches(): array
    {
        $validated = $this->validated();

        return [
            'am_in' => $validated['am_in'] ?? null,
            'am_out' => $validated['am_out'] ?? null,
            'pm_in' => $validated['pm_in'] ?? null,
            'pm_out' => $validated['pm_out'] ?? null,
        ];
    }
}
