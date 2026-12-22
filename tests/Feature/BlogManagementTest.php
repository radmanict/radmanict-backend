<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_blog_image_and_receive_backend_relative_storage_url(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/blog-upload', [
            'image' => UploadedFile::fake()->image('cover.jpg', 1200, 675),
        ]);

        $response->assertOk()->assertJsonStructure(['data' => ['url', 'path']]);
        $this->assertStringStartsWith('/storage/blog/', $response->json('data.url'));

        $path = $response->json('data.path');
        $this->assertIsString($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_admin_can_create_persian_article_with_excerpt_categories_tags_and_inline_html(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $category = BlogCategory::create(['name' => 'برنامه‌نویسی', 'slug' => 'programming', 'is_active' => true]);
        $tag = BlogTag::create(['name' => 'لاراول', 'slug' => 'laravel']);
        $content = '<p>' . implode(' ', array_fill(0, 201, 'متن')) . '</p><figure><img src="https://cdn.example.test/article.png" alt="تصویر" /></figure>';

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/blog', [
            'title' => 'آزمون مقاله فارسی',
            'slug' => 'persian-article-test',
            'excerpt' => 'این متن شاخص مقاله است.',
            'content' => $content,
            'status' => 'draft',
            'category_ids' => [$category->id],
            'tag_ids' => [$tag->id],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.excerpt', 'این متن شاخص مقاله است.')
            ->assertJsonPath('data.category_ids.0', $category->id)
            ->assertJsonPath('data.tag_ids.0', $tag->id)
            ->assertJsonPath('data.reading_minutes', 2);

        $this->assertDatabaseHas('blog_posts', [
            'slug' => 'persian-article-test',
            'excerpt' => 'این متن شاخص مقاله است.',
            'content' => $content,
        ]);
        $post = BlogPost::where('slug', 'persian-article-test')->firstOrFail();
        $this->assertTrue($post->tags()->whereKey($tag->id)->exists());
        $this->assertTrue($post->categories()->whereKey($category->id)->exists());
    }

    public function test_admin_can_update_excerpt_and_replace_selected_tags(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $firstTag = BlogTag::create(['name' => 'لاراول', 'slug' => 'laravel']);
        $secondTag = BlogTag::create(['name' => 'پی‌اچ‌پی', 'slug' => 'php']);
        $post = BlogPost::create([
            'author_id' => $admin->id,
            'title' => 'مقاله قابل ویرایش',
            'slug' => 'editable-article',
            'excerpt' => 'خلاصه قدیمی',
            'content' => '<p>متن اولیه</p>',
            'status' => 'draft',
        ]);
        $post->tags()->sync([$firstTag->id]);

        $response = $this->actingAs($admin, 'sanctum')->putJson('/api/v1/admin/blog/' . $post->id, [
            'title' => 'مقاله قابل ویرایش',
            'slug' => 'editable-article',
            'excerpt' => 'متن شاخص جدید',
            'content' => '<p>متن ویرایش‌شده</p>',
            'status' => 'draft',
            'category_ids' => [],
            'tag_ids' => [$secondTag->id],
        ]);

        $response->assertOk()->assertJsonPath('data.excerpt', 'متن شاخص جدید');
        $this->assertDatabaseHas('blog_posts', ['id' => $post->id, 'excerpt' => 'متن شاخص جدید']);
        $this->assertFalse($post->fresh()->tags()->whereKey($firstTag->id)->exists());
        $this->assertTrue($post->fresh()->tags()->whereKey($secondTag->id)->exists());
    }

    public function test_public_blog_only_returns_published_articles_and_keeps_excerpt_and_tags(): void
    {
        $tag = BlogTag::create(['name' => 'امنیت', 'slug' => 'security']);
        $category = BlogCategory::create(['name' => 'امنیت شبکه', 'slug' => 'network-security', 'is_active' => true]);
        $published = BlogPost::create([
            'title' => 'مقاله منتشرشده',
            'slug' => 'published-article',
            'excerpt' => 'خلاصه قابل نمایش',
            'content' => '<p>متن مقاله</p>',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $published->tags()->sync([$tag->id]);
        $published->categories()->sync([$category->id]);
        BlogPost::create([
            'title' => 'پیش‌نویس خصوصی',
            'slug' => 'private-draft',
            'excerpt' => 'نباید عمومی شود',
            'status' => 'draft',
        ]);

        $response = $this->getJson('/api/v1/blog');

        $response->assertOk()
            ->assertJsonPath('data.0.slug', 'published-article')
            ->assertJsonPath('data.0.excerpt', 'خلاصه قابل نمایش')
            ->assertJsonPath('data.0.tags.0.slug', 'security')
            ->assertJsonMissing(['slug' => 'private-draft']);

        $this->getJson('/api/v1/blog/published-article')
            ->assertOk()
            ->assertJsonPath('data.content', '<p>متن مقاله</p>');

        $this->getJson('/api/v1/blog/private-draft')->assertNotFound();

        $this->getJson('/api/v1/blog-categories')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'network-security')
            ->assertJsonPath('data.0.posts_count', 1);
    }
}
