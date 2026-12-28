<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Records are deactivated, never deleted, so their history stays. */
trait Deactivatable
{
    public function initializeDeactivatable(): void
    {
        $this->attributes['is_active'] ??= true;
        $this->mergeCasts(['is_active' => 'boolean', 'deactivated_at' => 'datetime']);
    }

    public function setActive(bool $active, User $by): static
    {
        $this->forceFill([
            'is_active' => $active,
            'deactivated_at' => $active ? null : now(),
            'deactivated_by' => $active ? null : $by->id,
        ])->save();

        return $this;
    }

    public function assertActive(string $message): void
    {
        abort_unless($this->is_active, 409, $message);
    }

    /** Filters by the "status" list parameter: active or inactive. */
    public function scopeStatus(Builder $query, ?string $status): void
    {
        if ($status !== null) {
            $query->where($this->qualifyColumn('is_active'), $status === 'active');
        }
    }
}
