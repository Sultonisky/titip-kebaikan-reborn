<?php

namespace App\Services\Campaign;

use App\Enums\CampaignLedgerEntryType;
use App\Models\Campaign;
use App\Models\CampaignFinancial;
use App\Models\CampaignLedgerEntry;
use App\Models\Category;
use App\Support\AppliesListSorting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CampaignQueryService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<Campaign>
     */
    public function paginate(array $filters, bool $includeKotakAmal = false): LengthAwarePaginator
    {
        $status = $filters['status'] ?? 'active';
        $query = $this->withFinancialSummary(Campaign::query());

        if (! $includeKotakAmal) {
            $query->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('slug', '!=', 'kotak_amal'));
        }

        if ($status === 'trashed') {
            $query->onlyTrashed();
        } else {
            $this->applyStatus($query, $status);
        }

        $query
            ->when(isset($filters['category_id']), fn (Builder $builder) => $builder->where('category_id', $filters['category_id']))
            ->when(isset($filters['search']) && $filters['search'] !== '', static function (Builder $builder) use ($filters, $includeKotakAmal): void {
                $pattern = '%'.trim($filters['search']).'%';
                $builder->where(static function (Builder $builder) use ($pattern, $includeKotakAmal): void {
                    $builder->whereLike('name', $pattern)
                        ->orWhereLike('slug', $pattern);

                    if ($includeKotakAmal) {
                        $builder->orWhereLike('address', $pattern);
                    }
                });
            });

        AppliesListSorting::apply($query, $filters, [
            'number' => 'id',
            'name' => 'name',
            'created_at' => 'created_at',
            'expires_at' => 'expires_at',
            'target_amount' => static function (Builder $builder, string $direction): void {
                $builder->orderBy(
                    CampaignFinancial::query()
                        ->select('target_amount')
                        ->whereColumn('campaign_financials.campaign_id', 'campaigns.id')
                        ->limit(1),
                    $direction,
                );
            },
        ], 'number', 'asc');

        return $query->paginate($filters['per_page'] ?? 15);
    }

    public function find(Campaign $campaign): Campaign
    {
        return $this->withFinancialSummary(Campaign::query())
            ->whereKey($campaign->getKey())
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<CampaignLedgerEntry>
     */
    public function paginateLedgerEntries(Campaign $campaign, array $filters): LengthAwarePaginator
    {
        return $campaign->ledgerEntries()
            ->with('creator')
            ->withCount('reversals')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->where('slug', '!=', 'kotak_amal')
            ->orderBy('name')
            ->get();
    }

    private function withFinancialSummary(Builder $query): Builder
    {
        return $query
            ->with(['category', 'financial'])
            ->withSum([
                'ledgerEntries as disbursed_amount' => static fn (Builder $ledger): Builder => $ledger
                    ->where('entry_type', CampaignLedgerEntryType::DISBURSED->value),
            ], 'amount')
            ->withSum([
                'ledgerEntries as operational_amount' => static fn (Builder $ledger): Builder => $ledger
                    ->where('entry_type', CampaignLedgerEntryType::OPERATIONAL->value),
            ], 'amount')
            ->withSum([
                'ledgerEntries as volunteer_amount' => static fn (Builder $ledger): Builder => $ledger
                    ->where('entry_type', CampaignLedgerEntryType::VOLUNTEER->value),
            ], 'amount');
    }

    private function applyStatus(Builder $query, string $status): void
    {
        match ($status) {
            'active' => $query
                ->where('is_active', true)
                ->whereNull('completion_reason')
                ->where(static fn (Builder $builder) => $builder
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', today())),
            'inactive' => $query
                ->where('is_active', false)
                ->whereNull('completion_reason'),
            'completed' => $query->where(static function (Builder $builder): void {
                $builder->whereNotNull('completion_reason')
                    ->orWhere(static fn (Builder $expired) => $expired
                        ->where('is_active', true)
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '<', today()));
            }),
            default => null,
        };
    }
}
