<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class KotakAmalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CategorySeeder::class]);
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
            'name' => 'Sample Mitra Kotak Amal',
            'address' => 'Alamat Sample Mitra',
            'description' => 'Deskripsi Sample Mitra Kotak Amal.',
            'is_active' => true,
        ];
    }

    public function test_route_requires_authentication_and_dedicated_view_permission(): void
    {
        $this->getJson('/api/v1/operator/kotak-amal')->assertUnauthorized();

        Sanctum::actingAs($this->adminWithPermission('campaigns.view'));
        $this->getJson('/api/v1/operator/kotak-amal')->assertForbidden();

        Sanctum::actingAs($this->adminWithPermission('kotak_amal.view'));
        $this->getJson('/api/v1/operator/kotak-amal')->assertOk();
    }

    public function test_operator_can_create_update_and_toggle_kotak_amal_status_with_image(): void
    {
        config(['media.disk' => 'public']);
        Storage::fake('public');
        Sanctum::actingAs($this->superAdmin());

        $createResponse = $this->post('/api/v1/operator/kotak-amal', [
            ...$this->payload(),
            'category_id' => Category::query()->where('slug', 'santunan')->value('id'),
            'image' => UploadedFile::fake()->image('mitra-awal.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.category.slug', 'kotak_amal')
            ->assertJsonPath('data.financials.target_amount', '0.00')
            ->assertJsonPath('data.is_active', true);
        $campaign = Campaign::query()->findOrFail($createResponse->json('data.id'));
        $oldImagePath = $campaign->image_path;

        $this->assertNotNull($oldImagePath);
        Storage::disk('public')->assertExists($oldImagePath);
        $this->assertDatabaseHas('campaigns', [
            'id' => $campaign->id,
            'category_id' => Category::query()->where('slug', 'kotak_amal')->value('id'),
        ]);

        $this->post('/api/v1/operator/kotak-amal/'.$campaign->id, [
            '_method' => 'PUT',
            ...$this->payload(),
            'name' => 'Sample Mitra Kotak Amal Diperbarui',
            'is_active' => false,
            'image' => UploadedFile::fake()->image('mitra-baru.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Sample Mitra Kotak Amal Diperbarui')
            ->assertJsonPath('data.is_active', false);

        $newImagePath = $campaign->fresh()->image_path;
        $this->assertNotSame($oldImagePath, $newImagePath);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($newImagePath);

        $this->patchJson('/api/v1/operator/kotak-amal/'.$campaign->id.'/status', [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_kotak_amal_routes_hide_campaigns_of_other_categories(): void
    {
        $categoryId = Category::query()->where('slug', 'santunan')->value('id');
        $campaign = Campaign::factory()->create(['category_id' => $categoryId]);
        $kotakAmal = Campaign::factory()->create([
            'category_id' => Category::query()->where('slug', 'kotak_amal')->value('id'),
            'name' => 'Sample Kotak Amal Search Target',
            'address' => 'TEST-LOKASI-KOTAK',
        ]);

        Sanctum::actingAs($this->superAdmin());

        $this->getJson('/api/v1/operator/kotak-amal')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $kotakAmal->id);
        $this->getJson('/api/v1/operator/kotak-amal?search=TEST-LOKASI-KOTAK')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $kotakAmal->id);
        $this->getJson('/api/v1/operator/kotak-amal/'.$campaign->id)->assertNotFound();
        $this->putJson('/api/v1/operator/kotak-amal/'.$campaign->id, $this->payload())->assertNotFound();
        $this->deleteJson('/api/v1/operator/kotak-amal/'.$campaign->id)->assertStatus(405);
    }

    public function test_kotak_amal_permissions_do_not_grant_general_campaign_access(): void
    {
        Sanctum::actingAs($this->adminWithPermission('kotak_amal.view'));

        $this->getJson('/api/v1/operator/campaigns')->assertForbidden();
        $this->getJson('/api/v1/operator/kotak-amal')->assertOk();
    }

    public function test_update_status_permission_is_separate_from_update_permission(): void
    {
        $campaign = Campaign::factory()->create([
            'category_id' => Category::query()->where('slug', 'kotak_amal')->value('id'),
            'is_active' => true,
        ]);

        Sanctum::actingAs($this->adminWithPermission('kotak_amal.update'));
        $this->patchJson('/api/v1/operator/kotak-amal/'.$campaign->id.'/status', [
            'is_active' => false,
        ])
            ->assertForbidden();

        Sanctum::actingAs($this->adminWithPermission('kotak_amal.update_status'));
        $this->patchJson('/api/v1/operator/kotak-amal/'.$campaign->id.'/status', [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_public_kotak_amal_only_returns_active_mitra(): void
    {
        $categoryId = Category::query()->where('slug', 'kotak_amal')->value('id');
        Campaign::factory()->create([
            'category_id' => $categoryId,
            'name' => 'Sample Mitra Aktif',
            'is_active' => true,
        ]);
        Campaign::factory()->create([
            'category_id' => $categoryId,
            'name' => 'Sample Mitra Nonaktif',
            'is_active' => false,
        ]);

        $this->getJson('/api/v1/kotak-amal')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Sample Mitra Aktif');
    }

    public function test_view_permission_does_not_grant_kotak_amal_mutations(): void
    {
        $campaign = Campaign::factory()->create([
            'category_id' => Category::query()->where('slug', 'kotak_amal')->value('id'),
        ]);
        Sanctum::actingAs($this->adminWithPermission('kotak_amal.view'));

        $this->postJson('/api/v1/operator/kotak-amal', $this->payload())->assertForbidden();
        $this->putJson('/api/v1/operator/kotak-amal/'.$campaign->id, $this->payload())->assertForbidden();
        $this->patchJson('/api/v1/operator/kotak-amal/'.$campaign->id.'/status', ['is_active' => false])->assertForbidden();
    }
}
