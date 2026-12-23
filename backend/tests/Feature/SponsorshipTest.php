<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Sponsorship;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SponsorshipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::SUPER_ADMIN->value]);

        return $user;
    }

    private function adminWithPermission(string $permission): User
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::ADMIN->value]);
        $user->givePermissionTo($permission);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'title' => 'Sample Sponsorship Program',
            'phone' => '+62 800-0000-0000',
            'is_active' => true,
        ];
    }

    public function test_list_requires_authentication_and_dedicated_permission(): void
    {
        $this->getJson('/api/v1/operator/sponsorships')->assertUnauthorized();

        Sanctum::actingAs($this->adminWithPermission('galleries.view'));
        $this->getJson('/api/v1/operator/sponsorships')->assertForbidden();

        Sanctum::actingAs($this->adminWithPermission('sponsorships.view'));
        $this->getJson('/api/v1/operator/sponsorships')->assertOk();
    }

    public function test_sponsorship_permissions_are_available_for_direct_user_assignment(): void
    {
        $operator = $this->adminWithPermission('sponsorships.view');
        Sanctum::actingAs($this->superAdmin());

        $this->getJson('/api/v1/users/'.$operator->id.'/permissions')
            ->assertOk()
            ->assertJsonFragment(['sponsorships.view'])
            ->assertJsonFragment(['sponsorships.create'])
            ->assertJsonFragment(['sponsorships.update'])
            ->assertJsonFragment(['sponsorships.update_status'])
            ->assertJsonMissing(['sponsorships.delete'])
            ->assertJsonMissing(['sponsorships.restore']);
    }

    public function test_operator_can_create_update_and_toggle_sponsorship_status_with_image(): void
    {
        config(['media.disk' => 'public']);
        Storage::fake('public');
        Sanctum::actingAs($this->superAdmin());

        $createResponse = $this->post('/api/v1/operator/sponsorships', [
            ...$this->payload(),
            'image' => UploadedFile::fake()->image('sponsorship-awal.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Sample Sponsorship Program')
            ->assertJsonPath('data.status', 'active');
        $sponsorship = Sponsorship::query()->findOrFail($createResponse->json('data.id'));
        $oldImagePath = $sponsorship->image_path;

        $this->assertNotNull($oldImagePath);
        Storage::disk('public')->assertExists($oldImagePath);

        $this->post('/api/v1/operator/sponsorships/'.$sponsorship->id, [
            '_method' => 'PUT',
            ...$this->payload(),
            'title' => 'Sample Sponsorship Updated',
            'image' => UploadedFile::fake()->image('sponsorship-baru.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Sample Sponsorship Updated')
            ->assertJsonPath('data.status', 'active');

        $newImagePath = $sponsorship->fresh()->image_path;
        $this->assertNotSame($oldImagePath, $newImagePath);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($newImagePath);

        $this->patchJson('/api/v1/operator/sponsorships/'.$sponsorship->id.'/status', [
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.is_active', true);
    }

    public function test_sponsorship_list_filters_by_status_and_search(): void
    {
        $active = Sponsorship::factory()->create([
            'title' => 'Sample Active Sponsor',
            'phone' => '+62 800-0000-0001',
        ]);
        Sponsorship::factory()->create([
            'title' => 'Sample Inactive Sponsor',
            'is_active' => false,
        ]);
        Sanctum::actingAs($this->superAdmin());

        $this->getJson('/api/v1/operator/sponsorships?status=active&search=800-0000-0001')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
        $this->getJson('/api/v1/operator/sponsorships?status=inactive')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'inactive');
        $this->getJson('/api/v1/operator/sponsorships?status=all')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_view_permission_does_not_grant_mutations_and_invalid_input_is_rejected(): void
    {
        $sponsorship = Sponsorship::factory()->create();
        Sanctum::actingAs($this->adminWithPermission('sponsorships.view'));

        $this->postJson('/api/v1/operator/sponsorships', $this->payload())->assertForbidden();
        $this->putJson('/api/v1/operator/sponsorships/'.$sponsorship->id, $this->payload())->assertForbidden();
        $this->patchJson('/api/v1/operator/sponsorships/'.$sponsorship->id.'/status', [
            'is_active' => false,
        ])->assertForbidden();

        Sanctum::actingAs($this->superAdmin());
        $this->postJson('/api/v1/operator/sponsorships', [
            'title' => '',
            'phone' => '',
            'is_active' => 'unknown',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'phone', 'is_active']);
        $this->patchJson('/api/v1/operator/sponsorships/'.$sponsorship->id.'/status', [
            'is_active' => 'unknown',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active']);
        $this->deleteJson('/api/v1/operator/sponsorships/'.$sponsorship->id)
            ->assertMethodNotAllowed();
    }

    public function test_status_permission_is_required_for_toggle_but_not_for_full_update(): void
    {
        $sponsorship = Sponsorship::factory()->create();

        Sanctum::actingAs($this->adminWithPermission('sponsorships.update'));
        $this->putJson('/api/v1/operator/sponsorships/'.$sponsorship->id, [
            'title' => 'Sample Sponsorship Updated',
            'phone' => '+62 800-0000-0099',
        ])->assertOk();
        $this->patchJson('/api/v1/operator/sponsorships/'.$sponsorship->id.'/status', [
            'is_active' => false,
        ])->assertForbidden();

        Sanctum::actingAs($this->adminWithPermission('sponsorships.update_status'));
        $this->patchJson('/api/v1/operator/sponsorships/'.$sponsorship->id.'/status', [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('data.is_active', false);
        $this->putJson('/api/v1/operator/sponsorships/'.$sponsorship->id, [
            'title' => 'Sample Sponsorship Forbidden Update',
            'phone' => '+62 800-0000-0088',
        ])->assertForbidden();
    }
}
