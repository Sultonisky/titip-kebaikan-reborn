<?php

declare(strict_types=1);

namespace Tests\Feature\Donation;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DateRangeFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Campaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Permission::create(['name' => 'donations.view']);
        Permission::create(['name' => 'donors.view']);
        $this->user->givePermissionTo(['donations.view', 'donors.view']);

        $this->campaign = Campaign::factory()->create();
    }

    public function test_donations_can_be_filtered_by_date_from(): void
    {
        // Create donations with different dates
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'created_at' => '2024-01-10 10:00:00',
        ]);
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'created_at' => '2024-01-15 10:00:00',
        ]);
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'created_at' => '2024-01-20 10:00:00',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donations.index', [
                'date_from' => '2024-01-15',
            ]));

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_donations_can_be_filtered_by_date_to(): void
    {
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'created_at' => '2024-01-10 10:00:00',
        ]);
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'created_at' => '2024-01-15 10:00:00',
        ]);
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'created_at' => '2024-01-20 10:00:00',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donations.index', [
                'date_to' => '2024-01-15',
            ]));

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_donations_can_be_filtered_by_date_range(): void
    {
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'created_at' => '2024-01-10 10:00:00',
        ]);
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'created_at' => '2024-01-15 10:00:00',
        ]);
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'created_at' => '2024-01-20 10:00:00',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donations.index', [
                'date_from' => '2024-01-12',
                'date_to' => '2024-01-18',
            ]));

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_donations_date_to_must_be_after_or_equal_date_from(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donations.index', [
                'date_from' => '2024-01-20',
                'date_to' => '2024-01-10',
            ]));

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('date_to');
    }

    public function test_donors_can_be_filtered_by_date_from(): void
    {
        Donor::factory()->create(['created_at' => '2024-01-10 10:00:00']);
        Donor::factory()->create(['created_at' => '2024-01-15 10:00:00']);
        Donor::factory()->create(['created_at' => '2024-01-20 10:00:00']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donors.index', [
                'date_from' => '2024-01-15',
            ]));

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_donors_can_be_filtered_by_date_to(): void
    {
        Donor::factory()->create(['created_at' => '2024-01-10 10:00:00']);
        Donor::factory()->create(['created_at' => '2024-01-15 10:00:00']);
        Donor::factory()->create(['created_at' => '2024-01-20 10:00:00']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donors.index', [
                'date_to' => '2024-01-15',
            ]));

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_donors_can_be_filtered_by_date_range(): void
    {
        Donor::factory()->create(['created_at' => '2024-01-10 10:00:00']);
        Donor::factory()->create(['created_at' => '2024-01-15 10:00:00']);
        Donor::factory()->create(['created_at' => '2024-01-20 10:00:00']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donors.index', [
                'date_from' => '2024-01-12',
                'date_to' => '2024-01-18',
            ]));

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_donors_date_to_must_be_after_or_equal_date_from(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donors.index', [
                'date_from' => '2024-01-20',
                'date_to' => '2024-01-10',
            ]));

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('date_to');
    }

    public function test_donations_date_range_works_with_other_filters(): void
    {
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'status' => 'pending',
            'created_at' => '2024-01-10 10:00:00',
        ]);
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'status' => 'completed',
            'created_at' => '2024-01-15 10:00:00',
        ]);
        Donation::factory()->create([
            'campaign_id' => $this->campaign->id,
            'status' => 'completed',
            'created_at' => '2024-01-20 10:00:00',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donations.index', [
                'status' => 'completed',
                'date_from' => '2024-01-12',
                'date_to' => '2024-01-18',
            ]));

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }
}
