<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_instructor_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 180)->index();
            $table->string('phone', 30);
            $table->string('city', 100)->nullable();
            $table->string('linkedin', 500)->nullable();
            $table->string('expertise', 120);
            $table->string('teaching_experience', 40)->nullable();
            $table->string('website', 500)->nullable();
            $table->string('course_title', 220)->nullable();
            $table->text('bio');
            $table->text('additional_notes')->nullable();
            $table->string('resume_path', 500);
            $table->string('resume_original_name', 255);
            $table->string('teaching_sample_path', 500)->nullable();
            $table->string('teaching_sample_original_name', 255)->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_instructor_applications');
    }
};
