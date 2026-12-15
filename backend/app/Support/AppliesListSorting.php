<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;

final class AppliesListSorting
{
    /**
     * @param  Builder<*>  $query
     * @param  array<string, mixed>  $filters
     * @param  array<string, string|Closure(Builder<*>, 'asc'|'desc'): void>  $sortable
     * @return Builder<*>
     */
    public static function apply(
        Builder $query,
        array $filters,
        array $sortable,
        string $default,
        string $defaultDirection = 'desc',
    ): Builder {
        $sortBy = (string) ($filters['sort_by'] ?? $default);
        $direction = strtolower((string) ($filters['sort_direction'] ?? $defaultDirection)) === 'asc'
            ? 'asc'
            : 'desc';

        if (! array_key_exists($sortBy, $sortable)) {
            $sortBy = $default;
        }

        $column = $sortable[$sortBy];

        if ($column instanceof Closure) {
            $column($query, $direction);

            return $query;
        }

        return $query->orderBy($column, $direction);
    }
}
