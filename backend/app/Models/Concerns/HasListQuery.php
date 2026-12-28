<?php

namespace App\Models\Concerns;

use App\Http\Requests\ListRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Search, sorting and pagination shared by list endpoints.
 * Models declare searchable() and sortable() column lists.
 */
trait HasListQuery
{
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $query) use ($like): void {
            foreach (static::searchable() as $column) {
                $query->orWhere($query->qualifyColumn($column), 'like', $like);
            }
        });
    }

    public function scopeListed(Builder $query, ListRequest $request, string $defaultSort = 'name'): LengthAwarePaginator
    {
        $sort = in_array($request->validated('sort'), static::sortable(), true)
            ? $request->validated('sort')
            : $defaultSort;

        return $query
            ->search($request->validated('search'))
            ->orderBy($sort, $request->validated('direction', 'asc'))
            ->orderBy($this->getQualifiedKeyName())
            ->paginate($request->perPage());
    }
}
