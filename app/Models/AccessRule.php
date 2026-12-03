<?php

namespace App\Models;

use App\Enums\Permission;
use App\Models\Concerns\Auditable;
use Database\Factories\AccessRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An attribute-based access rule: employees holding the position (in the
 * department, or in any department when none is set) may be granted the
 * permission on top of their role, subject to an HR Officer's approval.
 */
#[Fillable(['permission', 'position_id', 'department_id'])]
class AccessRule extends Model
{
    /** @use HasFactory<AccessRuleFactory> */
    use Auditable, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permission' => Permission::class,
        ];
    }

    /**
     * @return BelongsTo<Position, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Rules that cover an employee holding the position in the department.
     *
     * @param  Builder<AccessRule>  $query
     */
    #[Scope]
    protected function covering(Builder $query, int $positionId, int $departmentId): void
    {
        $query
            ->where('position_id', $positionId)
            ->where(fn (Builder $query): Builder => $query->whereNull('department_id')->orWhere('department_id', $departmentId));
    }

    public function auditLabel(): string
    {
        $position = $this->relationLoaded('position')
            ? $this->position?->title
            : Position::query()->whereKey($this->position_id)->value('title');

        return $this->permission->label().' — '.($position ?? __('position #:id', ['id' => $this->position_id]));
    }
}
