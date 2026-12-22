<?php

namespace App\Console\Commands;

use App\Services\ElasticsearchSearch;
use Illuminate\Console\Command;

class ReindexAcademySearch extends Command
{
    protected $signature = 'search:reindex-academy';
    protected $description = 'Rebuild the isolated Radman Academy Elasticsearch index';

    public function handle(ElasticsearchSearch $search): int
    {
        // Keep this catalog aligned with the public course catalog in the Academy frontend.
        $courses = [
            ['slug' => 'laravel-from-zero-to-product', 'title' => 'آموزش جامع Laravel؛ از پایه تا ساخت محصول واقعی', 'category' => 'برنامه‌نویسی وب', 'teacher' => 'تیم آموزشی رادمان', 'level' => 'متوسط', 'lessons' => '۴۸ جلسه', 'duration' => '۱۸ ساعت', 'excerpt' => 'آموزش Laravel از مبانی تا ساخت محصول واقعی، توسعه بک‌اند و پیاده‌سازی پروژه کاربردی.', 'body' => 'Laravel لاراول PHP برنامه‌نویسی وب بک‌اند توسعه نرم‌افزار ساخت محصول واقعی پروژه محور'],
            ['slug' => 'enterprise-network-engineering', 'title' => 'مهندسی شبکه و پیاده‌سازی زیرساخت سازمانی', 'category' => 'شبکه و زیرساخت', 'teacher' => 'دپارتمان شبکه رادمان', 'level' => 'پیشرفته', 'lessons' => '۳۲ جلسه', 'duration' => '۱۲ ساعت', 'excerpt' => 'طراحی شبکه سازمانی، تجهیزات اکتیو و پسیو، سرورها و پیاده‌سازی زیرساخت ارتباطی.', 'body' => 'شبکه کامپیوتری LAN WAN زیرساخت سازمانی سوئیچ روتر سرور کابل کشی امنیت شبکه'],
            ['slug' => 'ai-data-for-managers', 'title' => 'هوش مصنوعی و تحلیل داده برای مدیران', 'category' => 'هوش مصنوعی', 'teacher' => 'آکادمی رادمان', 'level' => 'مقدماتی', 'lessons' => '۲۴ جلسه', 'duration' => '۹ ساعت', 'excerpt' => 'آشنایی کاربردی مدیران با هوش مصنوعی، تحلیل داده و استفاده از داده در تصمیم‌گیری.', 'body' => 'هوش مصنوعی AI تحلیل داده یادگیری ماشین علم داده مدیریت تصمیم گیری داده محور'],
            ['slug' => 'cybersecurity-foundations', 'title' => 'مبانی امنیت سایبری و حفاظت از اطلاعات', 'category' => 'امنیت اطلاعات', 'teacher' => 'دپارتمان امنیت رادمان', 'level' => 'متوسط', 'lessons' => '۲۸ جلسه', 'duration' => '۱۱ ساعت', 'excerpt' => 'مبانی امنیت سایبری، حفاظت از اطلاعات، امنیت شبکه و کاهش ریسک تهدیدهای دیجیتال.', 'body' => 'امنیت سایبری امنیت اطلاعات cybersecurity حفاظت داده حریم اطلاعات تهدید امنیتی امنیت شبکه'],
        ];

        $documents = array_map(static function (array $course): array {
            return [
                'title' => $course['title'],
                'excerpt' => $course['excerpt'],
                'body' => implode(' ', [$course['body'], $course['category'], $course['teacher'], $course['level'], $course['lessons'], $course['duration']]),
                'category' => $course['category'],
                'type' => 'academy_course',
                'url' => '/academy/course/'.$course['slug'],
            ];
        }, $courses);

        $count = $search->replaceDocuments($documents, config('search.elasticsearch.academy_index'));
        $this->info("Indexed {$count} Academy courses in the isolated Elasticsearch index.");

        return self::SUCCESS;
    }
}
