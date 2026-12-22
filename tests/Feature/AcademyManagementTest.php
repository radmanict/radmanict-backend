<?php

namespace Tests\\Feature;

use App\\Models\\AcademyCategory;
use App\\Models\\AcademyCourse;
use App\\Models\\AcademyInstructor;
use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Http\\UploadedFile;
use Illuminate\\Support\\Facades\\Storage;
use Tests\\TestCase;

class AcademyManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_admin_can_upload_academy_image_and_receive_public_storage_path(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/academy-upload', [
            'image' => UploadedFile::fake()->image('instructor.webp', 600, 600),
        ]);

        $response->assertOk()->assertJsonStructure(['data' => ['url', 'path']]);
        $this->assertStringStartsWith('/storage/academy/', $response->json('data.url'));
        Storage::disk('public')->assertExists($response->json('data.path'));
    }

    public function test_admin_can_save_instructor_avatar_and_public_directory_returns_it(): void
    {
        $avatar = '/storage/academy/instructor-avatar.webp';

        $response = $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/academy/instructors', [
            'name' => 'مدرس آزمون',
            'slug' => 'academy-test-instructor',
            'title' => 'مدرس توسعه نرم‌افزار',
            'avatar' => $avatar,
            'expertise' => ['Laravel', 'PHP'],
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $response->assertOk()->assertJsonPath('data.avatar', $avatar);

        $this->getJson('/api/v1/academy/instructors')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'academy-test-instructor')
            ->assertJsonPath('data.0.avatar', $avatar);
    }

    public function test_only_active_published_courses_are_returned_in_public_academy_catalog(): void
    {
        $admin = $this->admin();
        $category = AcademyCategory::create([
            'name' => 'برنامه‌نویسی',
            'slug' => 'academy-test-programming',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $published = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/academy/courses', [
            'category_id' => $category->id,
            'type' => 'video',
            'title' => 'دوره منتشرشده آزمون',
            'slug' => 'academy-test-published-course',
            'production_status' => 'completed',
            'access_type' => 'free',
            'course_status' => 'published',
            'is_active' => true,
            'show_on_academy_home' => true,
        ]);
        $published->assertCreated()->assertJsonPath('data.course_status', 'published');

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/academy/courses', [
            'category_id' => $category->id,
            'type' => 'video',
            'title' => 'پیش‌نویس آزمون',
            'slug' => 'academy-test-draft-course',
            'production_status' => 'recording',
            'access_type' => 'free',
            'course_status' => 'draft',
            'is_active' => true,
        ])->assertCreated();

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/academy/courses', [
            'category_id' => $category->id,
            'type' => 'video',
            'title' => 'دوره غیرفعال آزمون',
            'slug' => 'academy-test-inactive-course',
            'production_status' => 'recording',
            'access_type' => 'free',
            'course_status' => 'published',
            'is_active' => false,
        ])->assertCreated();

        $public = $this->getJson('/api/v1/academy');

        $public->assertOk()
            ->assertJsonFragment(['slug' => 'academy-test-published-course'])
            ->assertJsonMissing(['slug' => 'academy-test-draft-course'])
            ->assertJsonMissing(['slug' => 'academy-test-inactive-course']);
    }
}
