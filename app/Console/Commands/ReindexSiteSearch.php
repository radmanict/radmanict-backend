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
        ];

        // Index only public routes that currently exist in the Next.js application.
        // Keep searchable content aligned with the actual page copy to avoid dead-end results.
        $documents = array_merge($documents, [
            ['title' => 'زیرساخت و شبکه', 'excerpt' => 'طراحی و اجرای شبکه‌های LAN/WAN، ساختار کابل‌کشی، تجهیزات اکتیو و پسیو، سرورها و ذخیره‌سازی سازمانی.', 'body' => 'زیرساخت ارتباطی و شبکه سازمانی؛ طراحی، پیاده‌سازی و پشتیبانی شبکه‌های LAN و WAN، کابل‌کشی، تجهیزات شبکه، سرورها و ذخیره‌سازی.', 'category' => 'خدمات', 'type' => 'service', 'url' => '/services'],
            ['title' => 'امنیت اطلاعات', 'excerpt' => 'ارزیابی ریسک، سخت‌سازی زیرساخت، کنترل دسترسی، پشتیبان‌گیری و حفاظت از داده.', 'body' => 'امنیت اطلاعات، ارزیابی ریسک، سخت‌سازی زیرساخت، کنترل دسترسی و حفاظت از داده‌های سازمانی.', 'category' => 'خدمات', 'type' => 'service', 'url' => '/services'],
            ['title' => 'دوربین مداربسته و نظارت تصویری', 'excerpt' => 'طراحی، نصب و پشتیبانی سامانه‌های نظارت تصویری، ضبط تصاویر و کنترل تردد.', 'body' => 'CCTV، دوربین مداربسته، نظارت تصویری، ضبط و نگهداری تصاویر و کنترل تردد سازمانی.', 'category' => 'خدمات', 'type' => 'service', 'url' => '/services'],
            ['title' => 'طراحی وب و توسعه نرم‌افزار', 'excerpt' => 'طراحی وب‌سایت‌های اختصاصی، پرتال‌های سازمانی و سامانه‌های تحت وب.', 'body' => 'توسعه وب، طراحی وب‌سایت، نرم‌افزار اختصاصی، پرتال سازمانی و سامانه‌های تحت وب متناسب با فرایندهای کسب‌وکار.', 'category' => 'خدمات', 'type' => 'service', 'url' => '/services'],
            ['title' => 'پشتیبانی و مدیریت خدمات IT', 'excerpt' => 'پایش، نگهداری، عیب‌یابی و بهینه‌سازی تجهیزات و سرویس‌های فناوری اطلاعات.', 'body' => 'پشتیبانی فناوری اطلاعات، مدیریت خدمات IT، نگهداری پیشگیرانه، عیب‌یابی و بهینه‌سازی زیرساخت.', 'category' => 'خدمات', 'type' => 'service', 'url' => '/services'],
            ['title' => 'مشاوره و راهکارهای سازمانی', 'excerpt' => 'شناخت نیاز، تدوین نقشه راه فناوری، مستندسازی و انتخاب راهکار متناسب با اهداف سازمان.', 'body' => 'مشاوره فناوری اطلاعات، راهکار سازمانی، نقشه راه فناوری، تحلیل نیازها، طراحی معماری و پشتیبانی پروژه.', 'category' => 'خدمات', 'type' => 'service', 'url' => '/services'],
            ['title' => 'شهرداری‌ها و سازمان‌های عمومی', 'excerpt' => 'زیرساخت ارتباطی، شبکه امن، نظارت تصویری و سامانه‌های متناسب با فرایندهای سازمانی.', 'body' => 'راهکارهای فناوری اطلاعات برای شهرداری‌ها و سازمان‌های عمومی؛ شبکه، امنیت، نظارت تصویری و پشتیبانی.', 'category' => 'راهکارهای سازمانی', 'type' => 'solution', 'url' => '/solutions'],
            ['title' => 'شرکت‌ها و کسب‌وکارها', 'excerpt' => 'طراحی و نگهداری شبکه، امنیت اطلاعات، وب‌سایت و نرم‌افزارهای اختصاصی.', 'body' => 'راهکارهای فناوری برای شرکت‌ها و کسب‌وکارها، بهبود عملیات و توسعه سامانه‌های اختصاصی.', 'category' => 'راهکارهای سازمانی', 'type' => 'solution', 'url' => '/solutions'],
            ['title' => 'مراکز آموزشی و درمانی', 'excerpt' => 'شبکه پایدار، کنترل دسترسی، نظارت تصویری و خدمات فناوری متناسب با محیط.', 'body' => 'راهکار شبکه، کنترل دسترسی، دوربین مداربسته و پشتیبانی فناوری برای مراکز آموزشی و درمانی.', 'category' => 'راهکارهای سازمانی', 'type' => 'solution', 'url' => '/solutions'],
            ['title' => 'پروژه‌های زیرساختی', 'excerpt' => 'مشاوره، طراحی معماری، تأمین و اجرا، مستندسازی و برنامه پشتیبانی.', 'body' => 'پروژه زیرساخت فناوری اطلاعات، طراحی معماری، اجرا، مستندسازی و پشتیبانی در چرخه عمر پروژه.', 'category' => 'راهکارهای سازمانی', 'type' => 'solution', 'url' => '/solutions'],
            ['title' => 'درباره رادمان', 'excerpt' => 'شرکت توسعه فناوری رادمان ایرانیان؛ فناوری اطلاعات، شبکه، امنیت، نظارت تصویری و توسعه نرم‌افزار.', 'body' => 'فناوری باید در خدمت عملکرد بهتر سازمان باشد. رویکرد رادمان بر مسئله‌محوری، کیفیت مهندسی، امنیت، پایداری، مستندسازی و همراهی بلندمدت استوار است.', 'category' => 'صفحات سایت', 'type' => 'page', 'url' => '/about'],
        ]);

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

        $publicRoutes = ['/', '/services', '/solutions', '/about', '/#contact', '#contact'];
        foreach (($header['menu'] ?? []) as $item) {
            $itemHref = $item['href'] ?? '/';
            if (!in_array($itemHref, $publicRoutes, true)) {
                continue;
            }
            $documents[] = [
                'title' => $item['label'] ?? 'منو',
                'excerpt' => 'دسترسی به بخش '.($item['label'] ?? 'سایت'),
                'body' => $item['label'] ?? '',
                'category' => 'منوی سایت',
                'type' => 'menu',
                'url' => $item['href'] ?? '/',
            ];
            foreach (($item['children'] ?? []) as $child) {
                $childHref = $child['href'] ?? '/';
                if (!in_array($childHref, $publicRoutes, true)) {
                    continue;
                }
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


        $serviceContent = SiteContent::query()->where('key', 'services')->first()?->content;
        $serviceItems = is_array($serviceContent) && isset($serviceContent['items']) && is_array($serviceContent['items'])
            ? $serviceContent['items']
            : [];
        foreach ($serviceItems as $service) {
            if (!($service['enabled'] ?? true)) continue;
            $documents[] = [
                'title' => $service['title'] ?? 'خدمت رادمان',
                'excerpt' => $service['description'] ?? '',
                'body' => trim(($service['title'] ?? '').' '.($service['english_title'] ?? '').' '.($service['description'] ?? '')),
                'category' => 'خدمات',
                'type' => 'service',
                'url' => '/services',
            ];
        }

        $count = $search->replaceDocuments($documents);
        $this->info("Indexed {$count} searchable documents in Elasticsearch.");

        return self::SUCCESS;
    }
}
