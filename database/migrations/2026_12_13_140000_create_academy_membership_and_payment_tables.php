<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('academy_membership_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_months');
            $table->unsignedBigInteger('price')->default(0); // Toman
            $table->json('benefits')->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('academy_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('academy_membership_plans')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('academy_orders')->nullOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('status', 24)->default('active');
            $table->timestamps();
            $table->index(['user_id', 'status', 'ends_at']);
        });

        Schema::create('academy_orders', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('academy_courses')->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('academy_membership_plans')->nullOnDelete();
            $table->string('kind', 24); // membership | course
            $table->unsignedBigInteger('amount')->comment('Toman');
            $table->string('currency', 8)->default('IRT');
            $table->string('status', 24)->default('pending');
            $table->string('gateway', 32)->default('zarinpal');
            $table->string('authority', 64)->nullable()->unique();
            $table->string('gateway_ref_id', 80)->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        foreach ([['monthly','اشتراک ماهانه',1],['quarterly','اشتراک سه‌ماهه',3],['half-yearly','اشتراک شش‌ماهه',6],['yearly','اشتراک یک‌ساله',12]] as [$slug,$name,$months]) {
            \Illuminate\Support\Facades\DB::table('academy_membership_plans')->insert([
                'name'=>$name,'slug'=>$slug,'duration_months'=>$months,'price'=>0,'is_active'=>false,
                'is_featured'=>$months===3,'sort_order'=>$months,'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_orders');
        Schema::dropIfExists('academy_memberships');
        Schema::dropIfExists('academy_membership_plans');
    }
};
