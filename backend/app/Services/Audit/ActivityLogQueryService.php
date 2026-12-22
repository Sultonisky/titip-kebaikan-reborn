<?php

namespace App\Services\Audit;

use App\Support\AppliesListSorting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\Activitylog\Models\Activity;

class ActivityLogQueryService
{
    /** @var array<string, string> */
    public const SORTABLE = [
        'number' => 'id',
        'id' => 'id',
        'log_name' => 'log_name',
        'event' => 'event',
        'description' => 'description',
        'created_at' => 'created_at',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Activity>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Activity::query()
            ->with(['causer', 'subject'])
            ->when(
                isset($filters['log_name']) && $filters['log_name'] !== '',
                fn (Builder $q) => $q->where('log_name', $filters['log_name']),
            )
            ->when(
                isset($filters['event']) && $filters['event'] !== '',
                fn (Builder $q) => $q->where('event', $filters['event']),
            )
            ->when(
                isset($filters['causer_id']),
                fn (Builder $q) => $q->where('causer_id', $filters['causer_id']),
            )
            ->when(
                isset($filters['date_from']),
                fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['date_from']),
            )
            ->when(
                isset($filters['date_to']),
                fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['date_to']),
            )
            ->when(
                isset($filters['search']) && $filters['search'] !== '',
                function (Builder $q) use ($filters): void {
                    $pattern = '%'.trim($filters['search']).'%';
                    $q->where(function (Builder $inner) use ($pattern): void {
                        $inner->whereLike('description', $pattern)
                            ->orWhereLike('event', $pattern)
                            ->orWhereLike('log_name', $pattern)
                            ->orWhereLike('subject_type', $pattern);
                    });
                },
            );

        AppliesListSorting::apply($query, $filters, self::SORTABLE, 'number', 'desc');

        return $query->paginate($filters['per_page'] ?? 25);
    }

    /**
     * @return list<string>
     */
    public function distinctEvents(?string $logName = null): array
    {
        return Activity::query()
            ->when(
                $logName !== null && $logName !== '',
                fn (Builder $q) => $q->where('log_name', $logName),
            )
            ->whereNotNull('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function distinctLogNames(): array
    {
        return Activity::query()
            ->whereNotNull('log_name')
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name')
            ->filter()
            ->values()
            ->all();
    }
}
