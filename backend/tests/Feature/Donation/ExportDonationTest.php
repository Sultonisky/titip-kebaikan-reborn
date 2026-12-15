<?php

declare(strict_types=1);

namespace Tests\Feature\Donation;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ExportDonationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Permission::create(['name' => 'donations.view']);
        Permission::create(['name' => 'donations.export']);
        $this->user->givePermissionTo(['donations.view', 'donations.export']);
    }

    public function test_export_all_donations_requires_authentication(): void
    {
        $response = $this->getJson(route('api.v1.operator.donations.export'));

        $response->assertUnauthorized();
    }

    public function test_export_all_donations_requires_permission(): void
    {
        $userWithoutPermission = User::factory()->create();

        $response = $this->actingAs($userWithoutPermission, 'sanctum')
            ->getJson(route('api.v1.operator.donations.export'));

        $response->assertForbidden();
    }

    public function test_export_all_donations_downloads_excel_file(): void
    {
        $campaign = Campaign::factory()->create();
        Donation::factory()->count(5)->create(['campaign_id' => $campaign->id]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->get(route('api.v1.operator.donations.export'));

        $response->assertOk();
        $response->assertDownload();
        $this->assertStringContainsString('donasi_', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_export_all_donations_respects_filters(): void
    {
        $campaign = Campaign::factory()->create();
        Donation::factory()->count(3)->create([
            'campaign_id' => $campaign->id,
            'status' => 'completed',
        ]);
        Donation::factory()->count(2)->create([
            'campaign_id' => $campaign->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->get(route('api.v1.operator.donations.export', ['status' => 'completed']));

        $response->assertOk();
        $response->assertDownload();
    }

    public function test_export_single_donation_requires_authentication(): void
    {
        $campaign = Campaign::factory()->create();
        $donation = Donation::factory()->create(['campaign_id' => $campaign->id]);

        $response = $this->getJson(route('api.v1.operator.donations.export.single', $donation));

        $response->assertUnauthorized();
    }

    public function test_export_single_donation_requires_permission(): void
    {
        $userWithoutPermission = User::factory()->create();
        $campaign = Campaign::factory()->create();
        $donation = Donation::factory()->create(['campaign_id' => $campaign->id]);

        $response = $this->actingAs($userWithoutPermission, 'sanctum')
            ->getJson(route('api.v1.operator.donations.export.single', $donation));

        $response->assertForbidden();
    }

    public function test_export_single_donation_downloads_excel_file(): void
    {
        $campaign = Campaign::factory()->create();
        $donation = Donation::factory()->create(['campaign_id' => $campaign->id]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->get(route('api.v1.operator.donations.export.single', $donation));

        $response->assertOk();
        $response->assertDownload();
        $this->assertStringContainsString('donasi_'.$donation->order_id, $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_export_single_donation_returns_not_found_for_invalid_donation(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donations.export.single', ['donation' => 99999]));

        $response->assertNotFound();
    }
}
