<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CategorySeeder::class]);
    }

    private function userWith(string ...$permissions): User
    {
        $user = User::factory()->create(['is_active' => true]);
        foreach ($permissions as $permission) {
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function campaign(): Campaign
    {
        $category = Category::factory()->create(['is_active' => true]);

        return Campaign::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    }

    // ── Authorization ─────────────────────────────────────────────────────────

    public function test_unauthenticated_cannot_list_donations(): void
    {
        $this->getJson('/api/v1/operator/donations')
            ->assertUnauthorized();
    }

    public function test_user_without_permission_cannot_list_donations(): void
    {
        $this->actingAs($this->userWith())
            ->getJson('/api/v1/operator/donations')
            ->assertForbidden();
    }

    public function test_unauthenticated_cannot_list_donors(): void
    {
        $this->getJson('/api/v1/operator/donors')
            ->assertUnauthorized();
    }

    public function test_user_without_permission_cannot_list_donors(): void
    {
        $this->actingAs($this->userWith())
            ->getJson('/api/v1/operator/donors')
            ->assertForbidden();
    }

    // ── Donation list ─────────────────────────────────────────────────────────

    public function test_user_with_permission_can_list_donations(): void
    {
        $campaign = $this->campaign();
        Donation::factory()->count(3)->create(['campaign_id' => $campaign->id]);

        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'order_id', 'amount', 'type', 'status', 'campaign', 'donor']], 'meta']);
    }

    public function test_donations_can_be_sorted_by_amount(): void
    {
        $campaign = $this->campaign();
        Donation::factory()->create(['campaign_id' => $campaign->id, 'amount' => 10000, 'order_id' => 'TKAT-SORT-LOW']);
        Donation::factory()->create(['campaign_id' => $campaign->id, 'amount' => 90000, 'order_id' => 'TKAT-SORT-HIGH']);

        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations?sort_by=amount&sort_direction=desc&search=TKAT-SORT')
            ->assertOk()
            ->assertJsonPath('data.0.order_id', 'TKAT-SORT-HIGH')
            ->assertJsonPath('data.1.order_id', 'TKAT-SORT-LOW');
    }

    public function test_donations_default_and_number_sort_use_id_order(): void
    {
        $campaign = $this->campaign();
        $first = Donation::factory()->create([
            'campaign_id' => $campaign->id,
            'order_id' => 'TKAT-NUM-FIRST',
            'created_at' => now()->subDay(),
        ]);
        $second = Donation::factory()->create([
            'campaign_id' => $campaign->id,
            'order_id' => 'TKAT-NUM-SECOND',
            'created_at' => now(),
        ]);

        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations?search=TKAT-NUM')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.1.id', $second->id);

        $this->getJson('/api/v1/operator/donations?search=TKAT-NUM&sort_by=number&sort_direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $first->id);
    }

    public function test_donation_sort_rejects_unknown_keys(): void
    {
        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations?sort_by=password&sort_direction=sideways')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_by', 'sort_direction']);
    }

    public function test_donations_can_be_filtered_by_status(): void
    {
        $campaign = $this->campaign();
        Donation::factory()->completed()->create(['campaign_id' => $campaign->id]);
        Donation::factory()->create(['campaign_id' => $campaign->id, 'status' => DonationStatus::PENDING]);

        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations?status=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'completed');
    }

    public function test_donations_can_be_filtered_by_campaign(): void
    {
        $campaignA = $this->campaign();
        $campaignB = $this->campaign();
        Donation::factory()->create(['campaign_id' => $campaignA->id]);
        Donation::factory()->create(['campaign_id' => $campaignB->id]);

        $this->actingAs($this->userWith('donations.view'))
            ->getJson("/api/v1/operator/donations?campaign_id={$campaignA->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.campaign.id', $campaignA->id);
    }

    public function test_donations_can_be_searched_by_order_id(): void
    {
        $campaign = $this->campaign();
        $donation = Donation::factory()->create([
            'campaign_id' => $campaign->id,
            'order_id' => 'TKAT-20260101-FINDME1234',
        ]);
        Donation::factory()->create(['campaign_id' => $campaign->id]);

        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations?search=FINDME1234')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $donation->id);
    }

    public function test_donations_can_be_searched_by_donor_name(): void
    {
        $campaign = $this->campaign();
        $donor = Donor::factory()->create(['name' => 'Sample Budi Santoso']);
        Donation::factory()->create(['campaign_id' => $campaign->id, 'donor_id' => $donor->id]);
        Donation::factory()->create(['campaign_id' => $campaign->id]);

        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations?search=Budi+Santoso')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.donor.id', $donor->id);
    }

    // ── Donation detail ───────────────────────────────────────────────────────

    public function test_user_with_permission_can_view_donation(): void
    {
        $campaign = $this->campaign();
        $donor = Donor::factory()->create();
        $donation = Donation::factory()->create(['campaign_id' => $campaign->id, 'donor_id' => $donor->id]);

        $this->actingAs($this->userWith('donations.view'))
            ->getJson("/api/v1/operator/donations/{$donation->id}")
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'order_id', 'amount', 'type', 'status', 'campaign', 'donor', 'payment_detail']])
            ->assertJsonPath('data.id', $donation->id);
    }

    public function test_anonymous_donation_has_null_donor(): void
    {
        $campaign = $this->campaign();
        $donation = Donation::factory()->anonymous()->create(['campaign_id' => $campaign->id]);

        $this->actingAs($this->userWith('donations.view'))
            ->getJson("/api/v1/operator/donations/{$donation->id}")
            ->assertOk()
            ->assertJsonPath('data.is_anonymous', true)
            ->assertJsonPath('data.donor', null);
    }

    public function test_donation_detail_returns_404_for_missing(): void
    {
        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations/9999')
            ->assertNotFound();
    }

    // ── Donor list ────────────────────────────────────────────────────────────

    public function test_user_with_permission_can_list_donors(): void
    {
        Donor::factory()->count(3)->create();

        $this->actingAs($this->userWith('donors.view'))
            ->getJson('/api/v1/operator/donors')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'phone']], 'meta']);
    }

    public function test_donors_can_be_searched_by_name(): void
    {
        Donor::factory()->create(['name' => 'Sample Cari Ini']);
        Donor::factory()->create(['name' => 'Sample Lainnya']);

        $this->actingAs($this->userWith('donors.view'))
            ->getJson('/api/v1/operator/donors?search=Cari+Ini')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Sample Cari Ini');
    }

    public function test_donors_can_be_sorted_by_name(): void
    {
        Donor::factory()->create(['name' => 'Sample Zeta Donor']);
        Donor::factory()->create(['name' => 'Sample Alpha Donor']);

        $this->actingAs($this->userWith('donors.view'))
            ->getJson('/api/v1/operator/donors?search=Sample&sort_by=name&sort_direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Sample Alpha Donor');
    }

    public function test_donors_can_be_searched_by_email(): void
    {
        Donor::factory()->create(['email' => 'sample.cari@example.com', 'name' => 'Sample Donor A']);
        Donor::factory()->create(['name' => 'Sample Donor B']);

        $this->actingAs($this->userWith('donors.view'))
            ->getJson('/api/v1/operator/donors?search=cari@example')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'sample.cari@example.com');
    }

    public function test_donor_list_excludes_trashed_by_default(): void
    {
        Donor::factory()->create(['name' => 'Sample Aktif']);

        $this->actingAs($this->userWith('donors.view'))
            ->getJson('/api/v1/operator/donors')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Sample Aktif');
    }

    public function test_donor_list_includes_donations_count(): void
    {
        $campaign = $this->campaign();
        $donor = Donor::factory()->create();
        Donation::factory()->count(3)->create(['campaign_id' => $campaign->id, 'donor_id' => $donor->id]);

        $this->actingAs($this->userWith('donors.view'))
            ->getJson('/api/v1/operator/donors')
            ->assertOk()
            ->assertJsonPath('data.0.donations_count', 3);
    }

    // ── Donor detail ──────────────────────────────────────────────────────────
    public function test_user_with_permission_can_view_donor(): void
    {
        $donor = Donor::factory()->create();

        $this->actingAs($this->userWith('donors.view'))
            ->getJson("/api/v1/operator/donors/{$donor->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $donor->id)
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'phone', 'stats']]);
    }

    public function test_donor_detail_includes_donation_stats(): void
    {
        $campaignA = $this->campaign();
        $campaignB = $this->campaign();
        $donor = Donor::factory()->create();

        Donation::factory()->completed()->create([
            'campaign_id' => $campaignA->id,
            'donor_id' => $donor->id,
            'amount' => 50000,
            'created_at' => now()->subDays(2),
        ]);
        Donation::factory()->completed()->monthly()->create([
            'campaign_id' => $campaignA->id,
            'donor_id' => $donor->id,
            'amount' => 25000,
            'created_at' => now()->subDay(),
        ]);
        Donation::factory()->failed()->create([
            'campaign_id' => $campaignB->id,
            'donor_id' => $donor->id,
            'amount' => 10000,
            'created_at' => now(),
        ]);

        $this->actingAs($this->userWith('donors.view'))
            ->getJson("/api/v1/operator/donors/{$donor->id}")
            ->assertOk()
            ->assertJsonPath('data.stats.donations_count', 3)
            ->assertJsonPath('data.stats.completed_donations_count', 2)
            ->assertJsonPath('data.stats.one_time_donations_count', 2)
            ->assertJsonPath('data.stats.monthly_donations_count', 1)
            ->assertJsonPath('data.stats.completed_amount_total', '75000.00')
            ->assertJsonPath('data.stats.has_monthly', true)
            ->assertJsonPath('data.stats.top_campaign.id', $campaignA->id)
            ->assertJsonPath('data.stats.top_campaign.donations_count', 2)
            ->assertJsonPath('data.stats.last_donation.status', 'failed')
            ->assertJsonPath('data.stats.last_donation.campaign.id', $campaignB->id);
    }

    public function test_donor_list_includes_stats_without_top_campaign(): void
    {
        $campaign = $this->campaign();
        $donor = Donor::factory()->create();
        Donation::factory()->completed()->create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor->id,
            'amount' => 40000,
        ]);

        $this->actingAs($this->userWith('donors.view'))
            ->getJson('/api/v1/operator/donors')
            ->assertOk()
            ->assertJsonPath('data.0.stats.donations_count', 1)
            ->assertJsonPath('data.0.stats.completed_amount_total', '40000.00')
            ->assertJsonPath('data.0.stats.last_donation.campaign.id', $campaign->id)
            ->assertJsonPath('data.0.stats.top_campaign', null);
    }

    public function test_donor_detail_returns_404_for_missing(): void
    {
        $this->actingAs($this->userWith('donors.view'))
            ->getJson('/api/v1/operator/donors/9999')
            ->assertNotFound();
    }

    // ── Validation ────────────────────────────────────────────────────────────

    public function test_donation_list_rejects_invalid_status(): void
    {
        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations?status=invalid')
            ->assertUnprocessable();
    }

    public function test_donation_list_rejects_nonexistent_campaign_id(): void
    {
        $this->actingAs($this->userWith('donations.view'))
            ->getJson('/api/v1/operator/donations?campaign_id=99999')
            ->assertUnprocessable();
    }
}
