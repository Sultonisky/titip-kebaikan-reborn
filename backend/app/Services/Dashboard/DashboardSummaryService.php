<?php

namespace App\Services\Dashboard;

use App\Enums\DonationStatus;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardSummaryService
{
    /**
     * @return array{
     *     year: int,
     *     campaigns: array{active_count: int, total_count: int}|null,
     *     donations: array{
     *         completed_amount: string,
     *         pending_count: int,
     *         pending_amount: string,
     *         monthly_completed_amounts: array<int, array{month: int, amount: string}>
     *     }|null,
     *     donors: array{registered_count: int, completed_donors_count: int}|null
     * }
     */
    public function summarize(User $user): array
    {
        $canViewCampaigns = Gate::forUser($user)->allows('campaigns.view');
        $canViewDonations = Gate::forUser($user)->allows('donations.view');
        $canViewDonors = Gate::forUser($user)->allows('donors.view');

        return [
            'year' => now()->year,
            'campaigns' => $canViewCampaigns ? $this->campaignSummary() : null,
            'donations' => $canViewDonations ? $this->donationSummary() : null,
            'donors' => $canViewDonors ? $this->donorSummary() : null,
        ];
    }

    /**
     * @return array{active_count: int, total_count: int}
     */
    private function campaignSummary(): array
    {
        $campaigns = Campaign::query();
        $activeCampaigns = (clone $campaigns)
            ->where('is_active', true)
            ->whereNull('completion_reason')
            ->where(static fn (Builder $query): Builder => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', today()));

        return [
            'active_count' => $activeCampaigns->count(),
            'total_count' => $campaigns->count(),
        ];
    }

    /**
     * @return array{
     *     completed_amount: string,
     *     pending_count: int,
     *     pending_amount: string,
     *     monthly_completed_amounts: array<int, array{month: int, amount: string}>
     * }
     */
    private function donationSummary(): array
    {
        $stats = Donation::query()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) as completed_amount,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_count,
                COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) as pending_amount',
                [
                    DonationStatus::COMPLETED->value,
                    DonationStatus::PENDING->value,
                    DonationStatus::PENDING->value,
                ],
            )
            ->firstOrFail();

        return [
            'completed_amount' => $this->formatAmount($stats->completed_amount),
            'pending_count' => (int) $stats->pending_count,
            'pending_amount' => $this->formatAmount($stats->pending_amount),
            'monthly_completed_amounts' => $this->monthlyCompletedAmounts(),
        ];
    }

    /**
     * @return array<int, array{month: int, amount: string}>
     */
    private function monthlyCompletedAmounts(): array
    {
        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%m', created_at) AS INTEGER)",
            'pgsql' => 'CAST(EXTRACT(MONTH FROM created_at) AS INTEGER)',
            default => 'MONTH(created_at)',
        };
        $startOfYear = now()->startOfYear();
        $startOfNextYear = $startOfYear->copy()->addYear();
        $monthlyTotals = Donation::query()
            ->where('status', DonationStatus::COMPLETED)
            ->where('created_at', '>=', $startOfYear)
            ->where('created_at', '<', $startOfNextYear)
            ->selectRaw("{$monthExpression} as month, SUM(amount) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $monthlyAmounts = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthlyAmounts[] = [
                'month' => $month,
                'amount' => '0.00',
            ];
        }

        foreach ($monthlyTotals as $monthlyTotal) {
            $index = (int) $monthlyTotal->month - 1;
            if (isset($monthlyAmounts[$index])) {
                $monthlyAmounts[$index]['amount'] = $this->formatAmount($monthlyTotal->total);
            }
        }

        return $monthlyAmounts;
    }

    /**
     * @return array{registered_count: int, completed_donors_count: int}
     */
    private function donorSummary(): array
    {
        return [
            'registered_count' => Donor::query()->count(),
            'completed_donors_count' => Donation::query()
                ->where('status', DonationStatus::COMPLETED)
                ->whereNotNull('donor_id')
                ->distinct()
                ->count('donor_id'),
        ];
    }

    private function formatAmount(mixed $amount): string
    {
        return number_format((float) ($amount ?? 0), 2, '.', '');
    }
}
