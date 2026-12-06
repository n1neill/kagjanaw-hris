<?php

namespace App\Models;

use App\Enums\DtrRequestStatus;
use App\Models\Concerns\Auditable;
use App\Services\Attendance\DayPunches;
use Database\Factories\DtrRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An employee's request to correct one day of their DTR, reviewed by an HR
 * Officer. Status and workflow fields are changed only by
 * App\Services\Attendance\DtrRequestService.
 */
#[Fillable([
    'employee_id',
    'work_date',
    'am_in',
    'am_out',
    'pm_in',
    'pm_out',
    'reason',
])]
#[Hidden(['attachment_path'])]
class DtrRequest extends Model
{
    /** @use HasFactory<DtrRequestFactory> */
    use Auditable, HasFactory;

    public const ATTACHMENT_DISK = 'uploads';

    /**
     * How the record is named in the audit log.
     */
    public function auditLabel(): string
    {
        return 'DTR request #'.$this->getKey().' of employee '.$this->employee?->employee_number
            .($this->work_date ? ' for '.$this->work_date->format('M j, Y') : '');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'status' => DtrRequestStatus::class,
            'decided_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'attachment_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function filer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isFiledBy(User $user): bool
    {
        return $this->employee?->user_id !== null && $this->employee->user_id === $user->id;
    }

    public function isPending(): bool
    {
        return $this->status === DtrRequestStatus::Pending;
    }

    public function hasAttachment(): bool
    {
        return $this->attachment_path !== null;
    }

    /**
     * The requested punches as "HH:MM" (null when left blank).
     *
     * @return array{am_in: ?string, am_out: ?string, pm_in: ?string, pm_out: ?string}
     */
    public function punchTimes(): array
    {
        return DayPunches::fromTimes($this->am_in, $this->am_out, $this->pm_in, $this->pm_out)->toTimes();
    }

    /**
     * @param  Builder<DtrRequest>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', DtrRequestStatus::Pending);
    }
}
