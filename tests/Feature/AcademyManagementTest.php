<?php

namespace Tests\Feature;

use App\Models\AcademyCategory;
use App\Models\AcademyCourse;
use App\Models\AcademyInstructor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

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

        $response->assertCreated()->assertJsonStructure(['data' => ['url', 'path']]);
        $this->assertStringStartsWith('/api/v1/academy-media/academy/', $response->json('data.url'));
        Storage::disk('public')->assertExists($response->json('data.path'));
    }

    public function test_uploaded_academy_image_is_delivered_through_public_api_without_storage_symlink(): void
    {
        Storage::fake('public');
        $upload = $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/academy-upload', [
            'image' => UploadedFile::fake()->image('course-cover.webp', 900, 600),
        ]);
        $upload->assertCreated();
        $url = $upload->json('data.url');
        $this->assertStringStartsWith('/api/v1/academy-media/academy/', $url);
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_admin_created_category_is_immediately_available_to_public_academy(): void
    {
        $response = $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/academy/categories', [
            'name'=>'هوش مصنوعی و داده',
            'slug'=>'admin-created-ai-data',
            'icon'=>'✳',
            'description'=>'آموزش هوش مصنوعی و تحلیل داده.',
            'is_active'=>true,
            'sort_order'=>5,
        ]);

        $response->assertOk()->assertJsonPath('data.slug', 'admin-created-ai-data');
        $this->getJson('/api/v1/academy/categories')
            ->assertOk()
            ->assertJsonFragment(['slug'=>'admin-created-ai-data','name'=>'هوش مصنوعی و داده']);
    }

    public function test_public_categories_include_only_active_categories_and_count_visible_courses(): void
    {
        $active = AcademyCategory::create(['name'=>'برنامه‌نویسی','slug'=>'visible-programming','is_active'=>true]);
        $inactive = AcademyCategory::create(['name'=>'دسته غیرفعال','slug'=>'inactive-category','is_active'=>false]);
        AcademyCourse::create([
            'category_id'=>$active->id,'type'=>'video','title'=>'دوره فعال','slug'=>'visible-course',
            'production_status'=>'completed','access_type'=>'free','course_status'=>'published','is_active'=>true,
        ]);
        AcademyCourse::create([
            'category_id'=>$active->id,'type'=>'video','title'=>'پیش‌نویس','slug'=>'hidden-course',
            'production_status'=>'recording','access_type'=>'premium','course_status'=>'draft','is_active'=>true,
        ]);
        $response=$this->getJson('/api/v1/academy/categories');
        $response->assertOk()
            ->assertJsonPath('data.0.slug','visible-programming')
            ->assertJsonPath('data.0.courses_count',1)
            ->assertJsonMissing(['slug'=>$inactive->slug]);
    }

    public function test_academy_demo_seeder_creates_manageable_varied_content_idempotently(): void
    {
        $this->seed(\Database\Seeders\AcademyDemoSeeder::class);
        $this->assertDatabaseCount('academy_categories', 4);
        $this->assertDatabaseCount('academy_instructors', 3);
        $this->assertDatabaseCount('academy_courses', 7);

        $this->seed(\Database\Seeders\AcademyDemoSeeder::class);
        $this->assertDatabaseCount('academy_categories', 4);
        $this->assertDatabaseCount('academy_instructors', 3);
        $this->assertDatabaseCount('academy_courses', 7);

        $this->assertDatabaseHas('academy_courses', ['slug'=>'laravel-from-zero-to-product','access_type'=>'purchase','production_status'=>'completed','is_active'=>true]);
        $this->assertDatabaseHas('academy_courses', ['slug'=>'modern-php-and-api-design','access_type'=>'free','production_status'=>'recording','is_active'=>true]);
        $this->assertDatabaseHas('academy_courses', ['slug'=>'enterprise-network-engineering','access_type'=>'premium_or_purchase','production_status'=>'preregistration','is_active'=>true]);
        $this->assertDatabaseHas('academy_courses', ['slug'=>'network-security-foundations','access_type'=>'premium','course_status'=>'published','is_active'=>true]);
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

        AcademyInstructor::create([
            'name'=>'مدرس در انتظار تأیید',
            'slug'=>'pending-test-instructor',
            'is_active'=>true,
            'approval_status'=>'pending',
        ]);
        AcademyInstructor::create([
            'name'=>'مدرس غیرفعال',
            'slug'=>'inactive-test-instructor',
            'is_active'=>false,
            'approval_status'=>'approved',
        ]);

        $this->getJson('/api/v1/academy/instructors')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'academy-test-instructor')
            ->assertJsonPath('data.0.avatar', $avatar)
            ->assertJsonMissing(['slug'=>'pending-test-instructor'])
            ->assertJsonMissing(['slug'=>'inactive-test-instructor']);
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
