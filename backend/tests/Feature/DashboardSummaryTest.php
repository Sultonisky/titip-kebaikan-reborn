<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWith(string ...$permissions): User
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::ADMIN->value]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_dashboard_summary_requires_authentication(): void
    {
        $this->getJson('/api/v1/dashboard/summary')->assertUnauthorized();
    }

    public function test_campaign_metrics_are_visible_only_with_campaign_permission(): void
    {
        Campaign::factory()->create();
        Campaign::factory()->create(['is_active' => false]);
        Campaign::factory()->create(['expires_at' => today()->subDay()]);

        $this->actingAs($this->userWith('campaigns.view'))
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.campaigns.active_count', 1)
            ->assertJsonPath('data.campaigns.total_count', 3)
            ->assertJsonPath('data.donations', null)
            ->assertJsonPath('data.donors', null);
    }

    public function test_donation_metrics_are_permission_filtered_and_only_completed_donations_are_collected(): void
    {
        $donor = Donor::factory()->create();
        $monthStart = now()->startOfMonth()->addDay();
        Donation::factory()->completed()->create([
            'donor_id' => $donor->id,
            'amount' => '12300.00',
            'created_at' => $monthStart,
        ]);
        Donation::factory()->completed()->create([
            'donor_id' => $donor->id,
            'amount' => '7700.00',
            'created_at' => $monthStart,
        ]);
        Donation::factory()->completed()->anonymous()->create([
            'amount' => '500.00',
            'created_at' => $monthStart,
        ]);
        Donation::factory()->create([
            'status' => DonationStatus::PENDING,
            'amount' => '4000.00',
        ]);
        Donation::factory()->failed()->create(['amount' => '9000.00']);

        $response = $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.campaigns', null)
            ->assertJsonPath('data.donors', null)
            ->assertJsonPath('data.donations.completed_amount', '20500.00')
            ->assertJsonPath('data.donations.pending_count', 1)
            ->assertJsonPath('data.donations.pending_amount', '4000.00')
            ->assertJsonCount(12, 'data.donations.monthly_completed_amounts');

        $monthIndex = now()->month - 1;
        $response->assertJsonPath(
            "data.donations.monthly_completed_amounts.{$monthIndex}.amount",
            '20500.00',
        );
    }

    public function test_super_admin_can_view_all_dashboard_metrics(): void
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::SUPER_ADMIN->value]);
        $campaign = Campaign::factory()->create();
        $donor = Donor::factory()->create();
        Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor->id,
            'order_id' => 'TKAT-SAMPLE-DASHBOARD-1001',
            'amount' => '10000.00',
            'type' => DonationType::ONE_TIME,
            'status' => DonationStatus::COMPLETED,
            'agreement_accepted' => true,
            'agreement_accepted_at' => now(),
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.campaigns.active_count', 1)
            ->assertJsonPath('data.donations.completed_amount', '10000.00')
            ->assertJsonPath('data.donors.registered_count', 1)
            ->assertJsonPath('data.donors.completed_donors_count', 1);
    }
}
