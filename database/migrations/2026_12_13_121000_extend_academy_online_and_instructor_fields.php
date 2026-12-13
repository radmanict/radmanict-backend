<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('academy_courses', function (Blueprint $table) {
            $table->text('schedule_details')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('meeting_url',1500)->nullable();
        });
        Schema::table('academy_instructors', function (Blueprint $table) {
            $table->string('approval_status',20)->default('approved');
            $table->text('application_notes')->nullable();
        });
    }
    public function down(): void {
        Schema::table('academy_instructors', function (Blueprint $table) {
            $table->dropColumn(['approval_status','application_notes']);
        });
        Schema::table('academy_courses', function (Blueprint $table) {
            $table->dropColumn(['schedule_details','starts_at','ends_at','capacity','meeting_url']);
        });
    }
};