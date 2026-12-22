<?php

namespace Database\\Seeders;

use App\\Models\\AcademyCategory;
use App\\Models\\AcademyCourse;
use App\\Models\\AcademyInstructor;
use Illuminate\\Database\\Seeder;

class AcademyDemoSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [];
        foreach ([
            ['name'=>'برنامه‌نویسی و توسعه وب','slug'=>'web-development','icon'=>'</>','description'=>'توسعه نرم‌افزار، برنامه‌نویسی و ساخت محصولات دیجیتال.','sort_order'=>10],
            ['name'=>'شبکه و زیرساخت','slug'=>'network-infrastructure','icon'=>'⌘','description'=>'شبکه‌های سازمانی، زیرساخت، سرور و امنیت شبکه.','sort_order'=>20],
            ['name'=>'هوش مصنوعی و داده','slug'=>'ai-and-data','icon'=>'✳','description'=>'هوش مصنوعی، تحلیل داده و تصمیم‌سازی هوشمند.','sort_order'=>30],
            ['name'=>'مدیریت و کسب‌وکار','slug'=>'management-business','icon'=>'◈','description'=>'مدیریت پروژه، عملیات و تحول دیجیتال سازمانی.','sort_order'=>40],
        ] as $item) {
            $categories[$item['slug']] = AcademyCategory::updateOrCreate(
                ['slug'=>$item['slug']],
                [...$item, 'is_active'=>true],
            );
        }

        $instructors = [];
        foreach ([
            ['name'=>'آرمان رضایی','slug'=>'arman-rezaei','title'=>'مدرس ارشد توسعه نرم‌افزار','bio'=>'متخصص توسعه سامانه‌های تحت وب و معماری نرم‌افزار با تمرکز بر Laravel و طراحی API.','expertise'=>['Laravel','PHP','REST API','Software Architecture'],'sort_order'=>10],
            ['name'=>'نگار احمدی','slug'=>'negar-ahmadi','title'=>'مدرس شبکه و زیرساخت سازمانی','bio'=>'فعال در طراحی، پیاده‌سازی و عیب‌یابی زیرساخت شبکه‌های سازمانی و مراکز داده.','expertise'=>['Cisco','Routing & Switching','Network Security','Datacenter'],'sort_order'=>20],
            ['name'=>'سامان کریمی','slug'=>'saman-karimi','title'=>'مدرس هوش مصنوعی و تحلیل داده','bio'=>'تمرکز بر یادگیری ماشین، تحلیل داده و کاربردهای هوش مصنوعی در کسب‌وکار.','expertise'=>['Python','Machine Learning','Data Science','AI'],'sort_order'=>30],
        ] as $item) {
            $instructors[$item['slug']] = AcademyInstructor::updateOrCreate(
                ['slug'=>$item['slug']],
                [...$item, 'is_active'=>true, 'approval_status'=>'approved'],
            );
        }

        $courses = [
            ['slug'=>'laravel-from-zero-to-product','title'=>'لاراول از مبانی تا ساخت محصول واقعی','category'=>'web-development','instructor'=>'arman-rezaei','type'=>'video','production_status'=>'completed','access_type'=>'purchase','price'=>1890000,'old_price'=>2490000,'level'=>'متوسط','duration_minutes'=>1080,'lesson_count'=>36,'sort_order'=>10,'excerpt'=>'از مفاهیم پایه تا طراحی و پیاده‌سازی یک محصول واقعی با Laravel.'],
            ['slug'=>'modern-php-and-api-design','title'=>'PHP مدرن و طراحی API حرفه‌ای','category'=>'web-development','instructor'=>'arman-rezaei','type'=>'video','production_status'=>'recording','access_type'=>'free','price'=>0,'old_price'=>0,'level'=>'مقدماتی تا متوسط','duration_minutes'=>420,'lesson_count'=>18,'sort_order'=>20,'excerpt'=>'آشنایی عملی با PHP مدرن، اصول طراحی API و استانداردهای توسعه.'],
            ['slug'=>'enterprise-network-engineering','title'=>'مهندسی شبکه‌های سازمانی و پیاده‌سازی زیرساخت','category'=>'network-infrastructure','instructor'=>'negar-ahmadi','type'=>'online','production_status'=>'preregistration','access_type'=>'premium_or_purchase','price'=>3200000,'old_price'=>3900000,'level'=>'پیشرفته','duration_minutes'=>720,'lesson_count'=>24,'sort_order'=>30,'excerpt'=>'طراحی و پیاده‌سازی شبکه سازمانی با رویکرد پروژه‌محور و سناریوهای واقعی.'],
            ['slug'=>'network-security-foundations','title'=>'مبانی امنیت شبکه و حفاظت اطلاعات','category'=>'network-infrastructure','instructor'=>'negar-ahmadi','type'=>'video','production_status'=>'completed','access_type'=>'premium','price'=>0,'old_price'=>0,'level'=>'متوسط','duration_minutes'=>540,'lesson_count'=>22,'sort_order'=>40,'excerpt'=>'اصول امنیت شبکه، کنترل دسترسی و کاهش ریسک در زیرساخت سازمانی.'],
            ['slug'=>'ai-data-for-managers','title'=>'هوش مصنوعی و تحلیل داده برای مدیران','category'=>'ai-and-data','instructor'=>'saman-karimi','type'=>'video','production_status'=>'recording','access_type'=>'free','price'=>0,'old_price'=>0,'level'=>'مقدماتی','duration_minutes'=>360,'lesson_count'=>16,'sort_order'=>50,'excerpt'=>'درک کاربردهای هوش مصنوعی و تحلیل داده برای تصمیم‌گیری مدیریتی.'],
            ['slug'=>'machine-learning-practical','title'=>'یادگیری ماشین؛ از داده تا مدل کاربردی','category'=>'ai-and-data','instructor'=>'saman-karimi','type'=>'online','production_status'=>'preregistration','access_type'=>'purchase','price'=>2750000,'old_price'=>3300000,'level'=>'متوسط','duration_minutes'=>900,'lesson_count'=>30,'sort_order'=>60,'excerpt'=>'ساخت مدل‌های یادگیری ماشین با تمرین و پروژه‌های کاربردی.'],
            ['slug'=>'project-management-for-it','title'=>'مدیریت پروژه‌های فناوری اطلاعات','category'=>'management-business','instructor'=>'arman-rezaei','type'=>'video','production_status'=>'completed','access_type'=>'premium_or_purchase','price'=>1450000,'old_price'=>1750000,'level'=>'مقدماتی تا متوسط','duration_minutes'=>600,'lesson_count'=>20,'sort_order'=>70,'excerpt'=>'برنامه‌ریزی، کنترل و تحویل اثربخش پروژه‌های فناوری اطلاعات.'],
        ];

        foreach ($courses as $item) {
            $category = $categories[$item['category']];
            $instructor = $instructors[$item['instructor']];
            unset($item['category'], $item['instructor']);
            AcademyCourse::updateOrCreate(
                ['slug'=>$item['slug']],
                [
                    ...$item,
                    'category_id'=>$category->id,
                    'instructor_id'=>$instructor->id,
                    'subtitle'=>'آموزش تخصصی و پروژه‌محور آکادمی رادمان',
                    'description'=>$item['excerpt'],
                    'currency'=>'IRT',
                    'course_status'=>'published',
                    'is_active'=>true,
                    'is_featured'=>in_array($item['slug'], ['laravel-from-zero-to-product','enterprise-network-engineering'], true),
                    'show_on_academy_home'=>true,
                    'show_in_blog'=>false,
                    'published_at'=>now()->subDays(max(1, (int) ($item['sort_order'] / 10))),
                ],
            );
        }
    }
}
