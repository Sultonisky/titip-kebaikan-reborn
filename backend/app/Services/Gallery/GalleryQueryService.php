<?php

namespace App\Services\Gallery;

use App\Models\Category;
use App\Models\Gallery;
use App\Support\AppliesListSorting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class GalleryQueryService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<Gallery>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Gallery::query()
            ->with('category')
            ->withCount('items');
        $status = $filters['status'] ?? 'active';

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $query->when(isset($filters['search']) && $filters['search'] !== '', static function (Builder $builder) use ($filters): void {
            $pattern = '%'.trim($filters['search']).'%';
            $builder->where(static function (Builder $builder) use ($pattern): void {
                $builder->whereLike('title', $pattern)
                    ->orWhereLike('slug', $pattern);
            });
        });

        AppliesListSorting::apply($query, $filters, [
            'number' => 'galleries.id',
            'title' => 'galleries.title',
            'date' => 'galleries.date',
            'created_at' => 'galleries.created_at',
        ], 'number', 'asc');

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<Gallery>
     */
    public function paginatePublic(array $filters): LengthAwarePaginator
    {
        $query = Gallery::query()
            ->where('is_active', true)
            ->whereHas('category', static function (Builder $builder): void {
                $builder->where('is_active', true)
                    ->where('slug', '!=', 'kotak_amal');
            })
            ->with('category')
            ->withCount('items');

        $query->when(isset($filters['search']) && $filters['search'] !== '', static function (Builder $builder) use ($filters): void {
            $builder->whereLike('title', '%'.trim($filters['search']).'%');
        });
        $query->when(isset($filters['category']) && $filters['category'] !== '', static function (Builder $builder) use ($filters): void {
            $builder->whereHas('category', static function (Builder $categoryQuery) use ($filters): void {
                $categoryQuery->where('slug', $filters['category']);
            });
        });
        $query->when(isset($filters['type']), static function (Builder $builder) use ($filters): void {
            $builder->where('type', $filters['type']);
        });

        AppliesListSorting::apply($query, $filters, [
            'title' => 'galleries.title',
            'date' => 'galleries.date',
            'created_at' => 'galleries.created_at',
        ], 'created_at', 'desc');

        return $query->paginate($filters['per_page'] ?? 12);
    }

    public function find(Gallery $gallery): Gallery
    {
        return Gallery::query()
            ->with(['category', 'items'])
            ->withCount('items')
            ->whereKey($gallery->getKey())
            ->firstOrFail();
    }

    public function findPublicBySlug(string $slug): Gallery
    {
        return Gallery::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->whereHas('category', static function (Builder $builder): void {
                $builder->where('is_active', true)
                    ->where('slug', '!=', 'kotak_amal');
            })
            ->with(['category', 'items'])
            ->withCount('items')
            ->firstOrFail();
    }

    /**
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Category>
     */
    public function publicCategories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->where('slug', '!=', 'kotak_amal')
            ->orderBy('name')
            ->get();
    }
}
