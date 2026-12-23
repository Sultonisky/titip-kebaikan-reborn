<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\CampaignLedgerEntry;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CampaignTest extends TestCase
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
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function campaignPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sample Campaign',
            'category_id' => Category::query()->where('slug', 'santunan')->value('id'),
            'description' => 'Keterangan kampanye contoh untuk pengujian.',
            'goal' => 'Mendukung kebutuhan pendidikan.',
            'requirements' => ['Buku', '', 'Seragam'],
            'target_amount' => '15000000.00',
        ], $overrides);
    }

    public function test_campaign_routes_require_authentication_and_view_permission(): void
    {
        $this->getJson('/api/v1/operator/campaigns')->assertUnauthorized();

        Sanctum::actingAs($this->adminWithPermission('campaigns.create'));

        $this->getJson('/api/v1/operator/campaigns')->assertForbidden();
        $this->getJson('/api/v1/operator/campaign-categories')->assertForbidden();
    }

    public function test_campaign_categories_are_returned_for_authorized_operator(): void
    {
        Sanctum::actingAs($this->adminWithPermission('campaigns.view'));

        $this->getJson('/api/v1/operator/campaign-categories')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'santunan', 'name' => 'Santunan'])
            ->assertJsonMissing(['slug' => 'lpya']);
    }

    public function test_campaign_dashboard_and_endpoints_exclude_kotak_amal_subtype(): void
    {
        $regularCategory = Category::query()->where('slug', 'santunan')->firstOrFail();
        $kotakAmalCategory = Category::query()->where('slug', 'kotak_amal')->firstOrFail();
        $regularCampaign = Campaign::factory()->create(['category_id' => $regularCategory->id]);
        $kotakAmalCampaign = Campaign::factory()->create(['category_id' => $kotakAmalCategory->id]);

        Sanctum::actingAs($this->superAdmin());

        $this->getJson('/api/v1/operator/campaign-categories')
            ->assertOk()
            ->assertJsonMissing(['slug' => 'kotak_amal']);

        $this->getJson('/api/v1/operator/campaigns?status=all')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $regularCampaign->id);

        $this->getJson('/api/v1/operator/campaigns/'.$kotakAmalCampaign->id)->assertNotFound();
        $this->deleteJson('/api/v1/operator/campaigns/'.$kotakAmalCampaign->id)->assertStatus(405);
        $this->postJson('/api/v1/operator/campaigns', $this->campaignPayload([
            'category_id' => $kotakAmalCategory->id,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_super_admin_bypasses_campaign_permissions_even_when_the_catalog_is_missing_them(): void
    {
        Permission::query()->where('name', 'like', 'campaigns.%')->delete();
        Sanctum::actingAs($this->superAdmin());

        $this->getJson('/api/v1/operator/campaign-categories')->assertOk();
        $this->getJson('/api/v1/operator/campaigns')->assertOk();
        $this->postJson('/api/v1/operator/campaigns', $this->campaignPayload())->assertCreated();
    }

    public function test_operator_can_create_campaign_with_generated_stable_slug_and_target_only(): void
    {
        Sanctum::actingAs($this->superAdmin());

        $response = $this->postJson('/api/v1/operator/campaigns', $this->campaignPayload());

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sample Campaign')
            ->assertJsonPath('data.category.slug', 'santunan')
            ->assertJsonPath('data.financials.target_amount', '15000000.00')
            ->assertJsonPath('data.financials.collected_amount', null)
            ->assertJsonPath('data.requirements', ['Buku', 'Seragam']);

        $campaign = Campaign::query()->firstOrFail();
        $slug = $campaign->slug;
        $this->assertStringStartsWith('sample-campaign-', $slug);
        $this->assertDatabaseHas('campaign_financials', [
            'campaign_id' => $campaign->id,
            'target_amount' => '15000000.00',
        ]);

        $this->putJson('/api/v1/operator/campaigns/'.$campaign->id, $this->campaignPayload([
            'name' => 'Nama Kampanye Diperbarui',
            'target_amount' => '20000000.00',
        ]))
            ->assertOk()
            ->assertJsonPath('data.slug', $slug)
            ->assertJsonPath('data.financials.target_amount', '20000000.00');
    }

    public function test_campaign_input_rejects_manual_financial_totals(): void
    {
        Sanctum::actingAs($this->superAdmin());

        $this->postJson('/api/v1/operator/campaigns', $this->campaignPayload([
            'collected_amount' => '1000000.00',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('collected_amount');

        $this->postJson('/api/v1/operator/campaigns', $this->campaignPayload([
            'financials' => ['collected_amount' => '1000000.00'],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('financials');

        $this->assertDatabaseCount('campaigns', 0);
    }

    public function test_campaign_list_filters_search_category_and_status_server_side(): void
    {
        $category = Category::query()->where('slug', 'santunan')->firstOrFail();
        $matching = Campaign::factory()->create([
            'category_id' => $category->id,
            'name' => 'Sample Search Target',
        ]);
        Campaign::factory()->create(['name' => 'Sample Other Campaign']);

        Sanctum::actingAs($this->superAdmin());

        $this->getJson('/api/v1/operator/campaigns?status=all&search=Search%20Target&category_id='.$category->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_campaigns_can_be_sorted_by_name(): void
    {
        Campaign::factory()->create(['name' => 'Sample Zulu Campaign Sort']);
        Campaign::factory()->create(['name' => 'Sample Alpha Campaign Sort']);

        Sanctum::actingAs($this->superAdmin());

        $this->getJson('/api/v1/operator/campaigns?status=all&search=Campaign%20Sort&sort_by=name&sort_direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Sample Alpha Campaign Sort');
    }

    public function test_financial_ledger_totals_are_derived_without_allowing_collected_edits(): void
    {
        $actor = $this->superAdmin();
        $campaign = Campaign::factory()->create();
        CampaignLedgerEntry::factory()->create([
            'campaign_id' => $campaign->id,
            'created_by' => $actor->id,
            'entry_type' => 'operational',
            'amount' => '1250.00',
        ]);

        Sanctum::actingAs($actor);

        $this->getJson('/api/v1/operator/campaigns/'.$campaign->id)
            ->assertOk()
            ->assertJsonPath('data.financials.operational_amount', '1250.00')
            ->assertJsonPath('data.financials.collected_amount', null);
    }

    public function test_campaign_ledger_requires_its_specific_permissions(): void
    {
        $campaign = Campaign::factory()->create();
        $this->getJson('/api/v1/operator/campaigns/'.$campaign->id.'/ledger')->assertUnauthorized();

        Sanctum::actingAs($this->adminWithPermission('campaigns.view'));

        $this->getJson('/api/v1/operator/campaigns/'.$campaign->id.'/ledger')->assertForbidden();
        $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/ledger', [
            'entry_type' => 'operational',
            'amount' => '100.00',
            'description' => 'Sample biaya operasional',
        ])->assertForbidden();

        Sanctum::actingAs($this->adminWithPermission('campaigns.ledger.create'));

        $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/ledger', [
            'entry_type' => 'operational',
            'amount' => '100.00',
            'description' => 'Sample biaya operasional',
        ])->assertCreated();
        $this->getJson('/api/v1/operator/campaigns/'.$campaign->id.'/ledger')->assertForbidden();
    }

    public function test_authorized_operator_can_create_and_list_campaign_ledger_entries(): void
    {
        $actor = $this->superAdmin();
        $campaign = Campaign::factory()->create();
        Sanctum::actingAs($actor);

        $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/ledger', [
            'entry_type' => 'operational',
            'amount' => '1250.00',
            'description' => 'Sample biaya operasional',
        ])
            ->assertCreated()
            ->assertJsonPath('data.campaign_id', $campaign->id)
            ->assertJsonPath('data.entry_type', 'operational')
            ->assertJsonPath('data.amount', '1250.00')
            ->assertJsonPath('data.created_by', $actor->id)
            ->assertJsonPath('data.creator.name', $actor->name)
            ->assertJsonPath('data.reversal_of_id', null);

        $this->getJson('/api/v1/operator/campaigns/'.$campaign->id.'/ledger')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.description', 'Sample biaya operasional');

        $this->getJson('/api/v1/operator/campaigns/'.$campaign->id)
            ->assertOk()
            ->assertJsonPath('data.financials.operational_amount', '1250.00');
    }

    public function test_campaign_ledger_rejects_invalid_entries(): void
    {
        $campaign = Campaign::factory()->create();
        Sanctum::actingAs($this->superAdmin());

        $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/ledger', [
            'entry_type' => 'unknown',
            'amount' => '0.00',
            'description' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['entry_type', 'amount', 'description']);
        $this->assertDatabaseCount('campaign_ledger_entries', 0);
    }

    public function test_campaign_ledger_reversal_is_linked_immutable_and_only_allowed_once(): void
    {
        $actor = $this->superAdmin();
        $campaign = Campaign::factory()->create();
        Sanctum::actingAs($actor);

        $created = $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/ledger', [
            'entry_type' => 'disbursed',
            'amount' => '2500.00',
            'description' => 'Sample penyaluran dana',
        ])->assertCreated();
        $entryId = $created->json('data.id');

        $reversed = $this->postJson(
            '/api/v1/operator/campaigns/'.$campaign->id.'/ledger/'.$entryId.'/reverse',
            ['description' => 'Koreksi Sample penyaluran ganda'],
        )
            ->assertCreated()
            ->assertJsonPath('data.amount', '-2500.00')
            ->assertJsonPath('data.reversal_of_id', $entryId)
            ->assertJsonPath('data.description', 'Koreksi Sample penyaluran ganda');
        $reversalId = $reversed->json('data.id');

        $this->assertDatabaseHas('campaign_ledger_entries', [
            'id' => $entryId,
            'amount' => '2500.00',
            'reversal_of_id' => null,
        ]);
        $this->getJson('/api/v1/operator/campaigns/'.$campaign->id)
            ->assertOk()
            ->assertJsonPath('data.financials.disbursed_amount', '0.00');

        $this->postJson(
            '/api/v1/operator/campaigns/'.$campaign->id.'/ledger/'.$entryId.'/reverse',
            ['description' => 'Sample pembalikan kedua'],
        )->assertUnprocessable();
        $this->postJson(
            '/api/v1/operator/campaigns/'.$campaign->id.'/ledger/'.$reversalId.'/reverse',
            ['description' => 'Sample pembalikan reversal'],
        )->assertUnprocessable();
    }

    public function test_campaign_ledger_cannot_reverse_an_entry_from_another_campaign(): void
    {
        $actor = $this->superAdmin();
        $campaign = Campaign::factory()->create();
        $otherCampaign = Campaign::factory()->create();
        $entry = CampaignLedgerEntry::factory()->create([
            'campaign_id' => $otherCampaign->id,
            'created_by' => $actor->id,
            'entry_type' => 'operational',
            'amount' => '500.00',
        ]);
        Sanctum::actingAs($actor);

        $this->postJson(
            '/api/v1/operator/campaigns/'.$campaign->id.'/ledger/'.$entry->id.'/reverse',
            ['description' => 'Sample koreksi lintas kampanye'],
        )->assertNotFound();
    }

    public function test_campaign_status_featured_rules(): void
    {
        $actor = $this->superAdmin();
        $first = Campaign::factory()->create();
        $second = Campaign::factory()->create();
        Sanctum::actingAs($actor);

        $this->patchJson('/api/v1/operator/campaigns/'.$first->id.'/featured', ['is_featured' => true])
            ->assertOk()
            ->assertJsonPath('data.is_featured', true);

        $this->patchJson('/api/v1/operator/campaigns/'.$second->id.'/featured', ['is_featured' => true])
            ->assertOk()
            ->assertJsonPath('data.is_featured', true);

        $this->assertFalse($first->fresh()->is_featured);
        $this->assertSame(1, Campaign::query()->where('is_featured', true)->count());

        $this->patchJson('/api/v1/operator/campaigns/'.$second->id.'/status', ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('data.is_featured', false);

        $this->deleteJson('/api/v1/operator/campaigns/'.$second->id)
            ->assertStatus(405);
        $this->postJson('/api/v1/operator/campaigns/'.$second->id.'/restore')
            ->assertNotFound();
    }

    public function test_campaign_update_permission_is_separate_from_status_permission(): void
    {
        $campaign = Campaign::factory()->create(['is_active' => true]);

        Sanctum::actingAs($this->adminWithPermission('campaigns.update'));
        $this->patchJson('/api/v1/operator/campaigns/'.$campaign->id.'/status', [
            'is_active' => false,
        ])->assertForbidden();

        Sanctum::actingAs($this->adminWithPermission('campaigns.update_status'));
        $this->patchJson('/api/v1/operator/campaigns/'.$campaign->id.'/status', [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_update_status_permission_does_not_grant_reactivation(): void
    {
        $campaign = Campaign::factory()->completed()->create([
            'completion_reason' => 'target_reached',
            'is_active' => false,
            'expires_at' => now()->addMonth(),
        ]);

        Sanctum::actingAs($this->adminWithPermission('campaigns.update_status'));

        $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/reactivate')
            ->assertForbidden();
    }

    public function test_reactivate_permission_does_not_grant_active_status_toggle(): void
    {
        $campaign = Campaign::factory()->create(['is_active' => true]);

        Sanctum::actingAs($this->adminWithPermission('campaigns.reactivate'));

        $this->patchJson('/api/v1/operator/campaigns/'.$campaign->id.'/status', [
            'is_active' => false,
        ])->assertForbidden();
    }

    public function test_reactivate_permission_can_reactivate_target_reached_campaign(): void
    {
        $campaign = Campaign::factory()->completed()->create([
            'completion_reason' => 'target_reached',
            'is_active' => false,
            'expires_at' => now()->addMonth(),
        ]);

        Sanctum::actingAs($this->adminWithPermission('campaigns.reactivate'));

        $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/reactivate')
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.completion_reason', null);
    }

    public function test_reactivate_permission_can_reactivate_expired_campaign(): void
    {
        $campaign = Campaign::factory()->completed()->create([
            'completion_reason' => 'expired',
            'is_active' => false,
            'expires_at' => now()->addMonth(),
        ]);

        Sanctum::actingAs($this->adminWithPermission('campaigns.reactivate'));

        $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/reactivate')
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.completion_reason', null);
    }

    public function test_expired_campaigns_are_completed_and_only_valid_campaigns_can_be_reactivated(): void
    {
        $campaign = Campaign::factory()->create([
            'expires_at' => now()->subDay(),
            'is_featured' => true,
        ]);
        Sanctum::actingAs($this->superAdmin());

        $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/reactivate')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('campaign');

        $this->artisan('campaigns:complete-expired')->assertSuccessful();
        $campaign->refresh();
        $this->assertFalse($campaign->is_active);
        $this->assertFalse($campaign->is_featured);
        $this->assertSame('expired', $campaign->completion_reason->value);

        $this->putJson('/api/v1/operator/campaigns/'.$campaign->id, $this->campaignPayload([
            'name' => $campaign->name,
            'category_id' => $campaign->category_id,
            'expires_at' => $campaign->expires_at->toDateString(),
        ]))->assertOk();

        $this->putJson('/api/v1/operator/campaigns/'.$campaign->id, $this->campaignPayload([
            'name' => $campaign->name,
            'category_id' => $campaign->category_id,
            'expires_at' => now()->addMonth()->toDateString(),
        ]))->assertOk();

        $this->postJson('/api/v1/operator/campaigns/'.$campaign->id.'/reactivate')
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.completion_reason', null);
    }

    public function test_campaign_mutations_require_their_specific_permissions(): void
    {
        $campaign = Campaign::factory()->create();
        $completed = Campaign::factory()->completed()->create();

        Sanctum::actingAs($this->adminWithPermission('campaigns.view'));

        $this->postJson('/api/v1/operator/campaigns', $this->campaignPayload())->assertForbidden();
        $this->putJson('/api/v1/operator/campaigns/'.$campaign->id, $this->campaignPayload())->assertForbidden();
        $this->deleteJson('/api/v1/operator/campaigns/'.$campaign->id)->assertStatus(405);
        $this->patchJson('/api/v1/operator/campaigns/'.$campaign->id.'/status', ['is_active' => false])->assertForbidden();
        $this->patchJson('/api/v1/operator/campaigns/'.$campaign->id.'/featured', ['is_featured' => true])->assertForbidden();
        $this->postJson('/api/v1/operator/campaigns/'.$completed->id.'/reactivate')->assertForbidden();
    }

    public function test_campaign_detail_route_returns_not_found_for_missing_campaigns(): void
    {
        Sanctum::actingAs($this->superAdmin());
        $this->getJson('/api/v1/operator/campaigns/999999')->assertNotFound();
    }

    public function test_expired_campaign_is_completed_without_restoring_trash(): void
    {
        $campaign = Campaign::factory()->create([
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);
        Sanctum::actingAs($this->superAdmin());

        $this->artisan('campaigns:complete-expired')->assertSuccessful();
        $campaign->refresh();

        $this->getJson('/api/v1/operator/campaigns/'.$campaign->id)
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.completion_reason', 'expired');
    }

    public function test_campaign_expiry_date_remains_active_through_that_jakarta_calendar_day(): void
    {
        $campaign = Campaign::factory()->create([
            'expires_at' => today(),
            'is_active' => true,
        ]);
        Sanctum::actingAs($this->superAdmin());

        $this->artisan('campaigns:complete-expired')->assertSuccessful();

        $this->assertTrue($campaign->fresh()->is_active);
        $this->assertSame('active', $campaign->fresh()->status());
    }
}
