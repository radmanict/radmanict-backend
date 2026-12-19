<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('blog_categories', function (Blueprint $table): void {
            $table->id(); $table->string('name', 120); $table->string('slug', 140)->unique();
            $table->text('description')->nullable(); $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('blog_tags', function (Blueprint $table): void {
            $table->id(); $table->string('name', 80); $table->string('slug', 100)->unique(); $table->timestamps();
        });
        Schema::create('blog_posts', function (Blueprint $table): void {
            $table->id(); $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 220); $table->string('slug', 240)->unique();
            $table->string('excerpt', 600)->nullable(); $table->longText('content')->nullable();
            $table->string('cover_image', 1000)->nullable(); $table->string('cover_alt', 220)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index(); $table->boolean('show_on_home')->default(false)->index();
            $table->string('seo_title', 220)->nullable(); $table->string('seo_description', 320)->nullable();
            $table->string('canonical_url', 1000)->nullable(); $table->string('focus_keyword', 160)->nullable();
            $table->unsignedInteger('reading_minutes')->default(1); $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamp('published_at')->nullable()->index(); $table->softDeletes(); $table->timestamps();
        });
        Schema::create('blog_category_post', function (Blueprint $table): void {
            $table->foreignId('blog_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blog_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['blog_post_id', 'blog_category_id']);
        });
        Schema::create('blog_post_tag', function (Blueprint $table): void {
            $table->foreignId('blog_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blog_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['blog_post_id', 'blog_tag_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('blog_post_tag'); Schema::dropIfExists('blog_category_post');
        Schema::dropIfExists('blog_posts'); Schema::dropIfExists('blog_tags'); Schema::dropIfExists('blog_categories');
    }
};
