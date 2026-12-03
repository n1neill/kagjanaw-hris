<?php

namespace App\Models;

use App\Enums\TravelStatus;
use App\Models\Concerns\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\TravelRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An employee's official travel, monitored by the HR Office.
 */
#[Fillable([
    'employee_id',
    'travel_order_number',
    'position',
    'destination',
    'purpose',
    'departure_date',
    'return_date',
    'is_cancelled',
    'remarks',
    'liquidation_submitted',
    'liquidation_submitted_on',
])]
class TravelRecord extends Model
{
    /** @use HasFactory<TravelRecordFactory> */
    use Auditable, HasFactory;

    /**
     * How the record is named in the audit log.
     */
    public function auditLabel(): string
    {
        $employee = $this->employee;

        return collect([
            $this->travel_order_number ? 'TO '.$this->travel_order_number : 'Travel #'.$this->getKey(),
            $employee?->sortable_name,
        ])->filter()->implode(' — ');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'departure_date' => 'date',
            'return_date' => 'date',
            'is_cancelled' => 'boolean',
            'liquidation_submitted' => 'boolean',
            'liquidation_submitted_on' => 'date',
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Where the travel stands on the given day (today by default).
     */
    public function status(?CarbonInterface $today = null): TravelStatus
    {
        $today = ($today ?? now())->toDateString();

        return match (true) {
            $this->is_cancelled => TravelStatus::Cancelled,
            $this->departure_date->toDateString() > $today => TravelStatus::Scheduled,
            $this->return_date->toDateString() < $today => TravelStatus::Returned,
            default => TravelStatus::OnTravel,
        };
    }

    /**
     * Travels in the given status today.
     *
     * @param  Builder<TravelRecord>  $query
     */
    #[Scope]
    protected function inStatus(Builder $query, TravelStatus $status): void
    {
        $today = now()->toDateString();

        if ($status === TravelStatus::Cancelled) {
            $query->where('is_cancelled', true);

            return;
        }

        $query->where('is_cancelled', false);

        match ($status) {
            TravelStatus::Scheduled => $query->whereDate('departure_date', '>', $today),
            TravelStatus::Returned => $query->whereDate('return_date', '<', $today),
            TravelStatus::OnTravel => $query->whereDate('departure_date', '<=', $today)->whereDate('return_date', '>=', $today),
        };
    }
}
