<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academy_categories', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('academy_categories')->nullOnDelete();
        });

        Schema::table('academy_instructor_applications', function (Blueprint $table): void {
            $table->text('admin_notes')->nullable();
        });

        Schema::create('academy_learning_paths', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->string('subtitle', 240)->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image', 1000)->nullable();
            $table->string('icon', 80)->nullable();
            $table->json('course_ids')->nullable();
            $table->json('outcomes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title', 220)->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_learning_paths');
        Schema::table('academy_instructor_applications', function (Blueprint $table): void {
            $table->dropColumn('admin_notes');
        });
        Schema::table('academy_categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
