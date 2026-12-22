<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_page_with_persisted_blocks(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $initialBlocks = [[
            'id' => 'hero-1',
            'type' => 'hero',
            'enabled' => true,
            'data' => ['title' => 'عنوان اولیه', 'body' => 'متن اولیه'],
        ]];

        $created = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/pages', [
            'slug' => 'about-us',
            'site' => 'main',
            'title' => 'درباره رادمان',
            'status' => 'draft',
            'blocks' => $initialBlocks,
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.slug', 'about-us')
            ->assertJsonPath('data.blocks.0.data.title', 'عنوان اولیه');

        $page = Page::query()->where('slug', 'about-us')->firstOrFail();
        $this->assertDatabaseHas('pages', [
            'id' => $page->id,
            'title' => 'درباره رادمان',
            'status' => 'draft',
        ]);

        $updatedBlocks = [[
            'id' => 'hero-1',
            'type' => 'hero',
            'enabled' => true,
            'data' => ['title' => 'عنوان ذخیره‌شده', 'body' => 'متن ویرایش‌شده'],
        ]];

        $updated = $this->actingAs($admin, 'sanctum')->putJson('/api/v1/admin/pages/about-us', [
            'slug' => 'about-us',
            'site' => 'main',
            'title' => 'عنوان صفحه ویرایش‌شده',
            'status' => 'draft',
            'blocks' => $updatedBlocks,
            'seo_title' => 'SEO title',
        ]);

        $updated->assertOk()
            ->assertJsonPath('data.title', 'عنوان صفحه ویرایش‌شده')
            ->assertJsonPath('data.blocks.0.data.title', 'عنوان ذخیره‌شده');

        $this->assertDatabaseHas('pages', [
            'id' => $page->id,
            'title' => 'عنوان صفحه ویرایش‌شده',
            'seo_title' => 'SEO title',
        ]);
        $this->assertSame('عنوان ذخیره‌شده', $page->fresh()->blocks[0]['data']['title']);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/admin/pages/about-us')
            ->assertOk();

        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
    }
}
