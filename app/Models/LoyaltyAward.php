<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\LoyaltyAwardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A CSC loyalty award given to an employee for a milestone of continuous
 * service in the LGU (10 years, then every 5 years).
 */
#[Fillable([
    'employee_id',
    'award_year',
    'milestone_years',
    'position',
    'amount',
    'awarded_on',
    'remarks',
])]
class LoyaltyAward extends Model
{
    /** @use HasFactory<LoyaltyAwardFactory> */
    use Auditable, HasFactory;

    /**
     * How the record is named in the audit log.
     */
    public function auditLabel(): string
    {
        return collect([
            'Loyalty award ('.$this->milestone_years.' years, '.$this->award_year.')',
            $this->employee?->sortable_name,
        ])->filter()->implode(' — ');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'award_year' => 'integer',
            'milestone_years' => 'integer',
            'amount' => 'decimal:2',
            'awarded_on' => 'date',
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
}
