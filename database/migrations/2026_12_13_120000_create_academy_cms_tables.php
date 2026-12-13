<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('academy_categories', function (Blueprint $table) {
            $table->id(); $table->string('name',120); $table->string('slug',140)->unique();
            $table->string('icon',80)->nullable(); $table->string('description',500)->nullable();
            $table->boolean('is_active')->default(true); $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('academy_instructors', function (Blueprint $table) {
            $table->id(); $table->string('name',160); $table->string('slug',180)->unique();
            $table->string('title',180)->nullable(); $table->string('avatar',1000)->nullable();
            $table->text('bio')->nullable(); $table->jsonb('expertise')->nullable();
            $table->string('website',500)->nullable(); $table->string('linkedin',500)->nullable();
            $table->boolean('is_active')->default(true); $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('academy_courses', function (Blueprint $table) {
            $table->id(); $table->foreignId('category_id')->nullable()->constrained('academy_categories')->nullOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('academy_instructors')->nullOnDelete();
            $table->string('type',20)->default('video'); // online | video
            $table->string('title',220); $table->string('slug',240)->unique();
            $table->string('subtitle',300)->nullable(); $table->text('excerpt')->nullable(); $table->longText('description')->nullable();
            $table->string('cover_image',1000)->nullable(); $table->string('cover_alt',220)->nullable();
            $table->string('level',40)->nullable(); $table->unsignedInteger('duration_minutes')->default(0);
            $table->unsignedInteger('lesson_count')->default(0); $table->string('production_status',30)->default('recording');
            $table->string('access_type',20)->default('premium'); $table->decimal('price',14,2)->default(0);
            $table->decimal('old_price',14,2)->nullable(); $table->string('currency',8)->default('IRT');
            $table->string('course_status',20)->default('draft'); $table->boolean('is_featured')->default(false);
            $table->boolean('show_on_academy_home')->default(true); $table->boolean('show_in_blog')->default(false);
            $table->boolean('is_active')->default(false); $table->unsignedInteger('sort_order')->default(0);
            $table->jsonb('learning_outcomes')->nullable(); $table->jsonb('requirements')->nullable();
            $table->jsonb('seo')->nullable(); $table->timestamp('published_at')->nullable();
            $table->timestamps(); $table->softDeletes();
            $table->index(['type','course_status','is_active']);
            $table->index(['show_in_blog','is_active']);
        });
        Schema::create('academy_course_chapters', function (Blueprint $table) {
            $table->id(); $table->foreignId('course_id')->constrained('academy_courses')->cascadeOnDelete();
            $table->string('title',220); $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0); $table->boolean('is_preview')->default(false);
            $table->timestamps();
        });
        Schema::create('academy_course_lessons', function (Blueprint $table) {
            $table->id(); $table->foreignId('chapter_id')->constrained('academy_course_chapters')->cascadeOnDelete();
            $table->string('title',220); $table->text('description')->nullable();
            $table->string('video_url',1500)->nullable(); $table->unsignedInteger('duration_seconds')->default(0);
            $table->boolean('is_preview')->default(false); $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('academy_page_settings', function (Blueprint $table) {
            $table->id(); $table->jsonb('content'); $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('academy_page_settings'); Schema::dropIfExists('academy_course_lessons');
        Schema::dropIfExists('academy_course_chapters'); Schema::dropIfExists('academy_courses');
        Schema::dropIfExists('academy_instructors'); Schema::dropIfExists('academy_categories');
    }
};