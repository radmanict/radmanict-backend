<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\SiteContentController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\AcademySearchController;
use App\Http\Controllers\Api\V1\BlogSearchController;
use App\Http\Controllers\Api\V1\BlogManagementController;
use App\Http\Controllers\Api\V1\AcademyManagementController;
use App\Http\Controllers\Api\V1\AcademyMembershipController;
use App\Http\Controllers\Api\V1\PageManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'application' => 'Radman ICT API',
            'version' => '1.0.0',
        ]);
    });

    Route::get('/services', [SiteContentController::class, 'publicServices']);
    Route::get('/solutions', [SiteContentController::class, 'publicSolutions']);
    /* Route::get('/services-legacy', function () {
        return response()->json([
            'data' => [
                ['slug' => 'network-infrastructure', 'title' => 'زیرساخت و شبکه', 'description' => 'طراحی، پیاده‌سازی و پشتیبانی شبکه‌های سازمانی و سرورها.'],
                ['slug' => 'security-surveillance', 'title' => 'امنیت و نظارت تصویری', 'description' => 'راهکارهای دوربین مداربسته، کنترل تردد و حفاظت هوشمند.'],
                ['slug' => 'web-software', 'title' => 'طراحی وب و نرم‌افزار', 'description' => 'طراحی وب‌سایت و توسعه سامانه‌های اختصاصی تحت وب.'],
                ['slug' => 'it-consulting-support', 'title' => 'مشاوره و پشتیبانی فناوری اطلاعات', 'description' => 'ارزیابی، نگهداری و بهینه‌سازی زیرساخت فناوری اطلاعات.'],
            ],
        ]);
    }); */

    Route::get('/site-content', [SiteContentController::class, 'show']);
    Route::get('/pages/{slug}', [PageManagementController::class, 'publicShow']);
    Route::get('/media/pages/{kind}/{filename}', [PageManagementController::class, 'publicMedia'])->where(['kind' => 'image|video|audio', 'filename' => '[A-Za-z0-9._-]+']);
    Route::get('/blog', [BlogManagementController::class, 'publicIndex']);
    Route::get('/blog-categories', [BlogManagementController::class, 'publicCategories']);
    Route::get('/blog/{slug}', [BlogManagementController::class, 'publicShow']);
    Route::get('/academy/membership-plans', [AcademyMembershipController::class, 'plans']);
    Route::post('/academy/register', [AcademyMembershipController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/academy/login', [AcademyMembershipController::class, 'login'])->middleware('throttle:8,1');
    Route::get('/payments/zarinpal/callback', [AcademyMembershipController::class, 'callback'])->name('academy.zarinpal.callback');
    Route::get('/academy/page', [AcademyManagementController::class, 'publicPage']);
    Route::get('/academy/categories', [AcademyManagementController::class, 'publicCategories']);
    Route::get('/academy/learning-paths', [AcademyManagementController::class, 'publicLearningPaths']);
    Route::get('/academy/instructors', [AcademyManagementController::class, 'publicInstructors']);
    Route::post('/academy/instructor-applications', [AcademyManagementController::class, 'submitInstructorApplication'])->middleware('throttle:3,1');
    Route::get('/academy-media/{path}', [AcademyManagementController::class, 'publicMedia'])->where('path', '.*');
    Route::get('/academy/blog-courses', [AcademyManagementController::class, 'blogCourses']);
    Route::get('/academy', [AcademyManagementController::class, 'publicIndex']);
    Route::get('/academy/{slug}/content', [AcademyMembershipController::class, 'content'])->middleware('auth:sanctum');
    Route::get('/academy/{slug}', [AcademyManagementController::class, 'publicShow']);
    Route::get('/search', SearchController::class)->middleware('throttle:90,1');
    Route::get('/academy-search', AcademySearchController::class)->middleware('throttle:90,1');
    Route::get('/blog-search', BlogSearchController::class)->middleware('throttle:90,1');

    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/user', [AuthController::class, 'user']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/academy/me', [AcademyMembershipController::class, 'me']);
        Route::post('/academy/logout', [AcademyMembershipController::class, 'logout']);
        Route::post('/academy/membership/checkout', [AcademyMembershipController::class, 'startMembership'])->middleware('throttle:10,1');
        Route::post('/academy/{slug}/purchase', [AcademyMembershipController::class, 'startCoursePurchase'])->middleware('throttle:10,1');
    });

    Route::middleware(['auth:sanctum', 'role:admin,editor'])->group(function (): void {
        Route::get('/admin/academy/membership-plans', [AcademyMembershipController::class, 'adminPlans']);
        Route::post('/admin/academy/membership-plans', [AcademyMembershipController::class, 'savePlan']);
        Route::put('/admin/academy/membership-plans/{plan}', [AcademyMembershipController::class, 'savePlan']);
        Route::delete('/admin/academy/membership-plans/{plan}', [AcademyMembershipController::class, 'deletePlan']);
        Route::get('/admin/academy/page', [AcademyManagementController::class, 'page']);
        Route::get('/admin/academy/learning-paths', [AcademyManagementController::class, 'learningPaths']);
        Route::post('/admin/academy/learning-paths', [AcademyManagementController::class, 'saveLearningPath']);
        Route::put('/admin/academy/learning-paths/{path}', [AcademyManagementController::class, 'saveLearningPath']);
        Route::delete('/admin/academy/learning-paths/{path}', [AcademyManagementController::class, 'deleteLearningPath']);
        Route::put('/admin/academy/page', [AcademyManagementController::class, 'savePage']);
        Route::get('/admin/academy/courses', [AcademyManagementController::class, 'courses']);
        Route::post('/admin/academy/courses', [AcademyManagementController::class, 'storeCourse']);
        Route::get('/admin/academy/courses/{course}', [AcademyManagementController::class, 'showCourse']);
        Route::put('/admin/academy/courses/{course}', [AcademyManagementController::class, 'updateCourse']);
        Route::delete('/admin/academy/courses/{course}', [AcademyManagementController::class, 'deleteCourse']);
        Route::get('/admin/academy/categories', [AcademyManagementController::class, 'categories']);
        Route::post('/admin/academy/categories', [AcademyManagementController::class, 'saveCategory']);
        Route::put('/admin/academy/categories/{category}', [AcademyManagementController::class, 'saveCategory']);
        Route::delete('/admin/academy/categories/{category}', [AcademyManagementController::class, 'deleteCategory']);
        Route::get('/admin/academy/instructor-applications', [AcademyManagementController::class, 'instructorApplications']);
        Route::get('/admin/academy/instructor-applications/{application}/resume', [AcademyManagementController::class, 'downloadInstructorResume']);
        Route::get('/admin/academy/instructor-applications/{application}/sample', [AcademyManagementController::class, 'downloadInstructorSample']);
        Route::put('/admin/academy/instructor-applications/{application}', [AcademyManagementController::class, 'updateInstructorApplication']);
        Route::get('/admin/academy/instructors', [AcademyManagementController::class, 'instructors']);
        Route::post('/admin/academy/instructors', [AcademyManagementController::class, 'saveInstructor']);
        Route::put('/admin/academy/instructors/{instructor}', [AcademyManagementController::class, 'saveInstructor']);
        Route::delete('/admin/academy/instructors/{instructor}', [AcademyManagementController::class, 'deleteInstructor']);
        Route::post('/admin/academy-upload', [AcademyManagementController::class, 'upload']);

        Route::get('/admin/blog', [BlogManagementController::class, 'index']);
        Route::post('/admin/blog', [BlogManagementController::class, 'store']);
        Route::get('/admin/blog/trash', [BlogManagementController::class, 'trash']);
        Route::post('/admin/blog/{post}/restore', [BlogManagementController::class, 'restore']);
        Route::get('/admin/blog/{post}', [BlogManagementController::class, 'show']);
        Route::put('/admin/blog/{post}', [BlogManagementController::class, 'update']);
        Route::delete('/admin/blog/{post}', [BlogManagementController::class, 'destroy']);
        Route::get('/admin/blog-categories', [BlogManagementController::class, 'categories']);
        Route::post('/admin/blog-categories', [BlogManagementController::class, 'saveCategory']);
        Route::put('/admin/blog-categories/{category}', [BlogManagementController::class, 'saveCategory']);
        Route::delete('/admin/blog-categories/{category}', [BlogManagementController::class, 'deleteCategory']);
        Route::get('/admin/blog-tags', [BlogManagementController::class, 'tags']);
        Route::post('/admin/blog-tags', [BlogManagementController::class, 'saveTag']);
        Route::put('/admin/blog-tags/{tag}', [BlogManagementController::class, 'saveTag']);
        Route::delete('/admin/blog-tags/{tag}', [BlogManagementController::class, 'deleteTag']);
        Route::post('/admin/blog-upload', [BlogManagementController::class, 'upload']);

        Route::put('/admin/site-content', [SiteContentController::class, 'update']);
        Route::post('/admin/pages/upload-media', [PageManagementController::class, 'uploadMedia' ]);
        Route::get('/admin/pages', [PageManagementController::class, 'index']);
        Route::post('/admin/pages', [PageManagementController::class, 'store']);
        Route::get('/admin/pages/{slug}', [PageManagementController::class, 'adminShow']);
        Route::put('/admin/pages/{slug}', [PageManagementController::class, 'update']);
        Route::delete('/admin/pages/{slug}', [PageManagementController::class, 'destroy']);
        Route::get('/admin/services', [SiteContentController::class, 'adminServices']);
        Route::get('/admin/solutions', [SiteContentController::class, 'adminSolutions']);
        Route::post('/admin/solutions', [SiteContentController::class, 'storeSolution']);
        Route::put('/admin/solutions/{solution}', [SiteContentController::class, 'updateSolution']);
        Route::delete('/admin/solutions/{solution}', [SiteContentController::class, 'destroySolution']);
        Route::post('/admin/services', [SiteContentController::class, 'storeService']);
        Route::put('/admin/services/{service}', [SiteContentController::class, 'updateService']);
        Route::delete('/admin/services/{service}', [SiteContentController::class, 'destroyService']);
        Route::post('/admin/brand-logo', [SiteContentController::class, 'uploadLogo']);
    });
});
