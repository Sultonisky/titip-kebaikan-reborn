<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_crud_uploads_media_and_supports_active_status(): void
    {
        Storage::fake('public');
        config(['media.disk' => 'public']);

        $user = $this->userWithPermissions(
            'galleries.view',
            'galleries.create',
            'galleries.update',
            'galleries.update_status',
        );
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/operator/galleries', [
            'title' => 'Kegiatan Bakti Sosial',
            'category_id' => $category->id,
            'date' => '2026-12-22',
            'type' => 'photo',
            'description' => 'Dokumentasi kegiatan.',
            'image' => UploadedFile::fake()->image('cover.jpg'),
            'items' => [
                UploadedFile::fake()->image('activity-one.jpg'),
                UploadedFile::fake()->image('activity-two.jpg'),
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.title', 'Kegiatan Bakti Sosial')
            ->assertJsonPath('data.items_count', 2);

        $gallery = Gallery::query()->firstOrFail();
        $this->assertDatabaseHas('galleries', [
            'id' => $gallery->id,
            'category_id' => $category->id,
            'type' => 'photo',
        ]);
        Storage::disk('public')->assertExists($gallery->cover_path);
        $this->assertCount(2, $gallery->items);

        $galleryActivity = Activity::query()
            ->where('subject_type', Gallery::class)
            ->where('subject_id', $gallery->id)
            ->firstOrFail();
        $this->assertStringNotContainsString($gallery->cover_path, $galleryActivity->properties->toJson());
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'galleries',
            'subject_type' => GalleryItem::class,
            'event' => 'created',
        ]);

        $updateResponse = $this->postJson("/api/v1/operator/galleries/{$gallery->id}", [
            '_method' => 'PUT',
            'title' => 'Bakti Sosial Reborn',
            'category_id' => $category->id,
            'date' => '2026-12-23',
            'type' => 'video',
            'video_url' => 'https://example.com/video',
            'description' => 'Dokumentasi terbaru.',
            'image' => UploadedFile::fake()->image('new-cover.jpg'),
            'items' => [UploadedFile::fake()->image('activity-three.jpg')],
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.title', 'Bakti Sosial Reborn')
            ->assertJsonPath('data.type', 'video')
            ->assertJsonPath('data.items_count', 3);

        $gallery->refresh();
        $this->assertSame('bakti-sosial-reborn-'.substr($gallery->slug, -6), $gallery->slug);
        $this->assertCount(3, $gallery->items);

        $this->actingAs($user)
            ->deleteJson("/api/v1/operator/galleries/{$gallery->id}")
            ->assertStatus(405);

        $this->patchJson("/api/v1/operator/galleries/{$gallery->id}/status", [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('data.is_active', false);

        $this->getJson('/api/v1/operator/galleries?status=inactive')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->patchJson("/api/v1/operator/galleries/{$gallery->id}/status", [
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Bakti Sosial Reborn')
            ->assertJsonPath('data.status', 'active');
    }

    public function test_gallery_api_requires_authentication_and_specific_permissions(): void
    {
        $this->getJson('/api/v1/operator/galleries')->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/operator/galleries')
            ->assertForbidden();
    }

    public function test_gallery_update_permission_is_separate_from_status_permission(): void
    {
        $gallery = Gallery::factory()->create(['is_active' => true]);

        $updateUser = $this->userWithPermissions('galleries.update');
        $this->actingAs($updateUser)
            ->patchJson("/api/v1/operator/galleries/{$gallery->id}/status", [
                'is_active' => false,
            ])
            ->assertForbidden();

        $statusUser = $this->userWithPermissions('galleries.update_status');
        $this->actingAs($statusUser)
            ->patchJson("/api/v1/operator/galleries/{$gallery->id}/status", [
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_gallery_rejects_non_image_cover_uploads(): void
    {
        $user = $this->userWithPermissions('galleries.create');
        $category = Category::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/v1/operator/galleries', [
                'title' => 'Invalid upload',
                'category_id' => $category->id,
                'type' => 'photo',
                'image' => UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertDatabaseCount('galleries', 0);
    }

    public function test_gallery_item_delete_removes_file_and_cannot_delete_item_from_another_gallery(): void
    {
        Storage::fake('public');
        config(['media.disk' => 'public']);

        $user = $this->userWithPermissions('galleries.update');
        $category = Category::factory()->create();
        $gallery = Gallery::factory()->for($category)->create();
        $otherGallery = Gallery::factory()->for($category)->create();
        $itemPath = 'galleries/sample-photo.jpg';
        $otherItemPath = 'galleries/other-sample-photo.jpg';
        $item = GalleryItem::factory()->for($gallery)->create(['file_path' => $itemPath]);
        $otherItem = GalleryItem::factory()->for($otherGallery)->create(['file_path' => $otherItemPath]);
        Storage::disk('public')->put($itemPath, 'sample image');
        Storage::disk('public')->put($otherItemPath, 'another sample image');

        $this->actingAs(User::factory()->create())
            ->deleteJson("/api/v1/operator/galleries/{$gallery->id}/items/{$item->id}")
            ->assertForbidden();

        $this->assertModelExists($item);
        Storage::disk('public')->assertExists($itemPath);

        $this->actingAs($user)
            ->deleteJson("/api/v1/operator/galleries/{$gallery->id}/items/{$item->id}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseMissing('gallery_items', ['id' => $item->id]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'galleries',
            'subject_type' => GalleryItem::class,
            'subject_id' => $item->id,
            'event' => 'deleted',
        ]);
        Storage::disk('public')->assertMissing($itemPath);

        $this->deleteJson("/api/v1/operator/galleries/{$gallery->id}/items/{$otherItem->id}")
            ->assertNotFound();

        $this->assertModelExists($otherItem);
        Storage::disk('public')->assertExists($otherItemPath);
    }

    public function test_public_gallery_endpoints_expose_only_active_public_categories(): void
    {
        Storage::fake('public');
        config(['media.disk' => 'public']);

        $publicCategory = Category::factory()->create([
            'slug' => 'sample-public-category',
            'name' => 'Kategori Sample',
        ]);
        $excludedCategory = Category::factory()->create(['slug' => 'kotak_amal']);
        $inactiveCategory = Category::factory()->create(['is_active' => false]);
        $publicGallery = Gallery::factory()->for($publicCategory)->create([
            'slug' => 'sample-public-gallery',
            'title' => 'Dokumentasi Sample',
        ]);
        $itemPath = 'galleries/sample-public-item.jpg';
        GalleryItem::factory()->for($publicGallery)->create(['file_path' => $itemPath]);
        $hiddenGallery = Gallery::factory()->for($excludedCategory)->create([
            'slug' => 'sample-hidden-gallery',
        ]);
        Gallery::factory()->for($inactiveCategory)->create([
            'slug' => 'sample-inactive-category-gallery',
        ]);
        $inactiveGallery = Gallery::factory()->for($publicCategory)->create([
            'slug' => 'sample-inactive-gallery',
            'is_active' => false,
        ]);

        $categoriesResponse = $this->getJson('/api/v1/galleries/categories');
        $categoriesResponse
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'sample-public-category');

        $listResponse = $this->getJson('/api/v1/galleries?category=sample-public-category&search=Dokumentasi');
        $listResponse
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'sample-public-gallery');
        $this->assertArrayNotHasKey('items', $listResponse->json('data.0'));

        $this->getJson('/api/v1/galleries/sample-public-gallery')
            ->assertOk()
            ->assertJsonPath('data.title', 'Dokumentasi Sample')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.image_url', Storage::disk('public')->url($itemPath));

        $this->getJson('/api/v1/galleries?per_page=49')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');

        $this->getJson("/api/v1/galleries/{$hiddenGallery->slug}")->assertNotFound();
        $this->getJson('/api/v1/galleries/sample-inactive-category-gallery')->assertNotFound();
        $this->getJson('/api/v1/galleries/sample-inactive-gallery')->assertNotFound();
    }

    private function userWithPermissions(string ...$permissions): User
    {
        $user = User::factory()->create();

        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }
}
