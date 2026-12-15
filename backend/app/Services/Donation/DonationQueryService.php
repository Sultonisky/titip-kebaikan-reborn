<?php

namespace App\Services\Donation;

use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Support\AppliesListSorting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class DonationQueryService
{
    /** @var array<string, string> */
    public const DONATION_SORTABLE = [
        'number' => 'id',
        'order_id' => 'order_id',
        'amount' => 'amount',
        'type' => 'type',
        'status' => 'status',
        'created_at' => 'created_at',
    ];

    /** @var array<string, string> */
    public const DONOR_SORTABLE = [
        'number' => 'id',
        'name' => 'name',
        'email' => 'email',
        'phone' => 'phone',
        'donations_count' => 'donations_count',
        'completed_amount_total' => 'completed_amount_total',
        'last_donation' => 'last_donated_at',
        'created_at' => 'created_at',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<Donation>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Donation::query()
            ->with(['campaign.category', 'donor', 'paymentDetail'])
            ->when(
                isset($filters['campaign_id']),
                fn (Builder $q) => $q->where('campaign_id', $filters['campaign_id']),
            )
            ->when(
                isset($filters['donor_id']),
                fn (Builder $q) => $q->where('donor_id', $filters['donor_id']),
            )
            ->when(
                isset($filters['status']),
                fn (Builder $q) => $q->where('status', $filters['status']),
            )
            ->when(
                isset($filters['type']),
                fn (Builder $q) => $q->where('type', $filters['type']),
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
                        $inner->whereLike('order_id', $pattern)
                            ->orWhereLike('no_ref', $pattern)
                            ->orWhereHas('donor', fn (Builder $d) => $d->whereLike('name', $pattern));
                    });
                },
            );

        AppliesListSorting::apply($query, $filters, self::DONATION_SORTABLE, 'number', 'asc');

        return $query->paginate($filters['per_page'] ?? 15);
    }

    public function find(Donation $donation): Donation
    {
        return Donation::query()
            ->with(['campaign.category', 'donor', 'paymentDetail'])
            ->whereKey($donation->getKey())
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<Donor>
     */
    public function paginateDonors(array $filters): LengthAwarePaginator
    {
        $query = $this->donorWithStatsQuery()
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
                        $inner->whereLike('name', $pattern)
                            ->orWhereLike('email', $pattern)
                            ->orWhereLike('phone', $pattern);
                    });
                },
            );

        AppliesListSorting::apply($query, $filters, self::DONOR_SORTABLE, 'number', 'asc');

        return $query->paginate($filters['per_page'] ?? 15);
    }

    public function findDonor(Donor $donor): Donor
    {
        $model = $this->donorWithStatsQuery()
            ->whereKey($donor->getKey())
            ->firstOrFail();

        $top = Donation::query()
            ->select('campaign_id')
            ->selectRaw('COUNT(*) as donations_count')
            ->where('donor_id', $model->id)
            ->groupBy('campaign_id')
            ->orderByDesc('donations_count')
            ->orderBy('campaign_id')
            ->first();

        if ($top === null) {
            $model->setAttribute('top_campaign', null);

            return $model;
        }

        $campaign = Campaign::query()->whereKey($top->campaign_id)->first();

        $model->setAttribute(
            'top_campaign',
            $campaign === null
                ? null
                : [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'slug' => $campaign->slug,
                    'donations_count' => (int) $top->donations_count,
                ],
        );

        return $model;
    }

    /** @return Builder<Donor> */
    private function donorWithStatsQuery(): Builder
    {
        return Donor::query()
            ->withCount([
                'donations',
                'donations as completed_donations_count' => fn (Builder $q) => $q->where('status', DonationStatus::COMPLETED),
                'donations as one_time_donations_count' => fn (Builder $q) => $q->where('type', DonationType::ONE_TIME),
                'donations as monthly_donations_count' => fn (Builder $q) => $q->where('type', DonationType::MONTHLY),
            ])
            ->withSum(
                [
                    'donations as completed_amount_total' => fn (Builder $q) => $q->where('status', DonationStatus::COMPLETED),
                ],
                'amount',
            )
            ->withMax('donations as last_donated_at', 'created_at')
            ->with(['latestDonation.campaign']);
    }
}
