<?php

declare(strict_types=1);

namespace Tests\Feature\Donation;

use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ExportDonorTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Permission::create(['name' => 'donors.view']);
        Permission::create(['name' => 'donors.export']);
        $this->user->givePermissionTo(['donors.view', 'donors.export']);
    }

    public function test_export_all_donors_requires_authentication(): void
    {
        $response = $this->getJson(route('api.v1.operator.donors.export'));

        $response->assertUnauthorized();
    }

    public function test_export_all_donors_requires_permission(): void
    {
        $userWithoutPermission = User::factory()->create();

        $response = $this->actingAs($userWithoutPermission, 'sanctum')
            ->getJson(route('api.v1.operator.donors.export'));

        $response->assertForbidden();
    }

    public function test_export_all_donors_downloads_excel_file(): void
    {
        Donor::factory()->count(5)->create();

        $response = $this->actingAs($this->user, 'sanctum')
            ->get(route('api.v1.operator.donors.export'));

        $response->assertOk();
        $response->assertDownload();
        $this->assertStringContainsString('donatur_', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_export_all_donors_respects_search_filter(): void
    {
        Donor::factory()->create(['name' => 'Sample Donor One']);
        Donor::factory()->create(['name' => 'Sample Donor Two']);
        Donor::factory()->create(['name' => 'Test Donor Three']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->get(route('api.v1.operator.donors.export', ['search' => 'Sample']));

        $response->assertOk();
        $response->assertDownload();
    }

    public function test_export_single_donor_requires_authentication(): void
    {
        $donor = Donor::factory()->create();

        $response = $this->getJson(route('api.v1.operator.donors.export.single', $donor));

        $response->assertUnauthorized();
    }

    public function test_export_single_donor_requires_permission(): void
    {
        $userWithoutPermission = User::factory()->create();
        $donor = Donor::factory()->create();

        $response = $this->actingAs($userWithoutPermission, 'sanctum')
            ->getJson(route('api.v1.operator.donors.export.single', $donor));

        $response->assertForbidden();
    }

    public function test_export_single_donor_downloads_excel_file(): void
    {
        $donor = Donor::factory()->create();

        $response = $this->actingAs($this->user, 'sanctum')
            ->get(route('api.v1.operator.donors.export.single', $donor));

        $response->assertOk();
        $response->assertDownload();
        $this->assertStringContainsString('donatur_'.$donor->id, $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_export_single_donor_returns_not_found_for_invalid_donor(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson(route('api.v1.operator.donors.export.single', ['donor' => 99999]));

        $response->assertNotFound();
    }
}
