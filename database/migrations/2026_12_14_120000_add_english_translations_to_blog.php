<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table): void {
            $table->string('title_en', 220)->nullable();
            $table->string('slug_en', 240)->nullable()->unique();
            $table->string('excerpt_en', 600)->nullable();
            $table->longText('content_en')->nullable();
            $table->string('cover_alt_en', 220)->nullable();
            $table->string('seo_title_en', 220)->nullable();
            $table->string('seo_description_en', 320)->nullable();
        });
        Schema::table('blog_categories', function (Blueprint $table): void {
            $table->string('name_en', 120)->nullable();
            $table->string('slug_en', 140)->nullable()->unique();
            $table->text('description_en')->nullable();
        });
        Schema::table('blog_tags', function (Blueprint $table): void {
            $table->string('name_en', 80)->nullable();
            $table->string('slug_en', 100)->nullable()->unique();
        });
    }
    public function down(): void
    {
        Schema::table('blog_tags', function (Blueprint $table): void { $table->dropUnique(['slug_en']); $table->dropColumn(['name_en','slug_en']); });
        Schema::table('blog_categories', function (Blueprint $table): void { $table->dropUnique(['slug_en']); $table->dropColumn(['name_en','slug_en','description_en']); });
        Schema::table('blog_posts', function (Blueprint $table): void { $table->dropUnique(['slug_en']); $table->dropColumn(['title_en','slug_en','excerpt_en','content_en','cover_alt_en','seo_title_en','seo_description_en']); });
    }
};