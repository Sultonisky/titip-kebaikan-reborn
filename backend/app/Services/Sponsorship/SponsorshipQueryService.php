<?php

namespace App\Services\Sponsorship;

use App\Models\Sponsorship;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SponsorshipQueryService
{
    /**
     * @param  array{status?: string, search?: string, page?: int, per_page?: int, sort_by?: string, sort_direction?: string}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $status = $filters['status'] ?? 'active';
        $query = Sponsorship::query();

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('title', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        $sortBy = $filters['sort_by'] ?? 'number';
        $sortColumn = match ($sortBy) {
            'title' => 'title',
            'created_at' => 'created_at',
            default => 'id',
        };
        $sortDirection = ($filters['sort_direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query
            ->orderBy($sortColumn, $sortDirection)
            ->paginate(min((int) ($filters['per_page'] ?? 15), 100));
    }

    public function find(int $id): Sponsorship
    {
        return Sponsorship::query()->findOrFail($id);
    }
}
