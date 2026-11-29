<?php

namespace App\Console\Commands;

use App\Models\SiteContent;
use App\Services\ElasticsearchSearch;
use Illuminate\Console\Command;

class ReindexSiteSearch extends Command
{
    protected $signature = 'search:reindex';
    protected $description = 'Rebuild the Radman public-site Elasticsearch index';

    public function handle(ElasticsearchSearch $search): int
    {
        $documents = [
            ['title' => 'صفحه اصلی رادمان', 'excerpt' => 'راهکارهای هوشمند فناوری اطلاعات، شبکه، امنیت، نرم‌افزار و آموزش', 'body' => 'توسعه فناوری رادمان ایرانیان خدمات فناوری اطلاعات سازمانی ارائه می‌کند.', 'category' => 'صفحات سایت', 'type' => 'page', 'url' => '/'],
            ['title' => 'خدمات رادمان', 'excerpt' => 'خدمات شبکه، زیرساخت، دوربین مداربسته، امنیت و طراحی وب', 'body' => 'طراحی و پیاده‌سازی شبکه سازمانی، سرور، امنیت، نظارت تصویری، توسعه نرم‌افزار و پشتیبانی IT.', 'category' => 'خدمات', 'type' => 'service', 'url' => '/services'],
            ['title' => 'راهکارهای سازمانی', 'excerpt' => 'راهکارهای فناوری اطلاعات برای سازمان‌ها و کسب‌وکارها', 'body' => 'مشاوره، طراحی و اجرای راهکارهای دیجیتال و زیرساخت سازمانی.', 'category' => 'راهکارها', 'type' => 'page', 'url' => '/solutions'],
            ['title' => 'درباره رادمان', 'excerpt' => 'معرفی شرکت توسعه فناوری رادمان ایرانیان', 'body' => 'معرفی تیم، تخصص‌ها و رویکرد رادمان در فناوری اطلاعات.', 'category' => 'صفحات سایت', 'type' => 'page', 'url' => '/about'],
            ['title' => 'آموزش و آکادمی رادمان', 'excerpt' => 'آموزش برنامه‌نویسی، توسعه وب و مهارت‌های فناوری', 'body' => 'دوره‌ها و آموزش‌های کاربردی در مسیر یادگیری فناوری.', 'category' => 'آموزش', 'type' => 'page', 'url' => '/academy'],
            ['title' => 'وبلاگ رادمان', 'excerpt' => 'مقالات و مطالب تخصصی فناوری اطلاعات', 'body' => 'مقالات شبکه، امنیت، نرم‌افزار، علم داده و آموزش.', 'category' => 'وبلاگ', 'type' => 'page', 'url' => '/blog'],
        ];

        $content = SiteContent::query()->whereIn('key', ['header', 'hero'])->get()->keyBy('key');
        $header = $content->get('header')?->content ?? [];
        $hero = $content->get('hero')?->content ?? [];

        if (!empty($hero)) {
            $heroText = implode(' ', array_filter([
                $hero['eyebrow'] ?? '',
                $hero['title_line1'] ?? '',
                $hero['title_highlight'] ?? '',
                $hero['description'] ?? '',
            ]));
            $documents[] = [
                'title' => trim(($hero['title_line1'] ?? '').' '.($hero['title_highlight'] ?? 'صفحه اصلی')),
                'excerpt' => $hero['description'] ?? 'معرفی خدمات و راهکارهای رادمان',
                'body' => $heroText,
                'category' => 'صفحه اصلی',
                'type' => 'page',
                'url' => '/',
            ];
        }

        foreach (($header['menu'] ?? []) as $item) {
            $documents[] = [
                'title' => $item['label'] ?? 'منو',
                'excerpt' => 'دسترسی به بخش '.($item['label'] ?? 'سایت'),
                'body' => $item['label'] ?? '',
                'category' => 'منوی سایت',
                'type' => 'menu',
                'url' => $item['href'] ?? '/',
            ];
            foreach (($item['children'] ?? []) as $child) {
                $documents[] = [
                    'title' => $child['label'] ?? 'زیرمنو',
                    'excerpt' => 'زیرمجموعه '.($item['label'] ?? ''),
                    'body' => $child['label'] ?? '',
                    'category' => $item['label'] ?? 'منو',
                    'type' => 'menu',
                    'url' => $child['href'] ?? '/',
                ];
            }
        }

        foreach (['feature_cards', 'callout_cards'] as $group) {
            foreach (($hero[$group] ?? []) as $card) {
                if (!($card['enabled'] ?? true)) continue;
                $documents[] = [
                    'title' => $card['title'] ?? 'بخش رادمان',
                    'excerpt' => $card['description'] ?? '',
                    'body' => ($card['title'] ?? '').' '.($card['description'] ?? ''),
                    'category' => 'بخش‌های صفحه اصلی',
                    'type' => 'page',
                    'url' => $card['href'] ?? '/',
                ];
            }
        }

        $count = $search->replaceDocuments($documents);
        $this->info("Indexed {$count} searchable documents in Elasticsearch.");

        return self::SUCCESS;
    }
}
