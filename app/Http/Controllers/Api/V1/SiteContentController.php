<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use App\Jobs\ReindexSiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class SiteContentController extends Controller
{
    private const DEFAULTS = [
        'footer' => [
            'main' => [
                'enabled' => true,
                'brand_title' => 'توسعه فناوری رادمان ایرانیان',
                'description' => 'راهکارهای هوشمند فناوری اطلاعات، زیرساخت و توسعه دیجیتال برای سازمان‌ها و کسب‌وکارها.',
                'columns' => [
                    ['title' => 'دسترسی سریع', 'links' => [
                        ['label' => 'صفحه اصلی', 'href' => '/'],
                        ['label' => 'خدمات', 'href' => '/services'],
                        ['label' => 'راهکارهای سازمانی', 'href' => '/solutions'],
                        ['label' => 'درباره ما', 'href' => '/about'],
                    ]],
                    ['title' => 'بخش‌های رادمان', 'links' => [
                        ['label' => 'آکادمی', 'href' => '/academy'],
                        ['label' => 'وبلاگ', 'href' => '/blog'],
                        ['label' => 'ارتباط با ما', 'href' => '/#contact'],
                    ]],
                ],
                'contact' => ['email' => 'info@radmanict.ir', 'phone' => '', 'address' => ''],
                'socials' => [['label' => 'Instagram', 'href' => 'https://instagram.com/radmanict.ir', 'icon' => 'instagram']],
                'legal_links' => [],
                'copyright' => '© تمامی حقوق این وب‌سایت متعلق به شرکت توسعه فناوری رادمان ایرانیان است.',
            ],
            'blog' => [
                'enabled' => true,
                'brand_title' => 'مجله رادمان',
                'description' => 'ایده‌ها، تجربه‌ها و تازه‌ترین مطالب دنیای فناوری و برنامه‌نویسی.',
                'columns' => [
                    ['title' => 'مطالب مجله', 'links' => [
                        ['label' => 'آخرین مقاله‌ها', 'href' => '/blog'],
                        ['label' => 'دسته‌بندی‌ها', 'href' => '/blog/categories'],
                        ['label' => 'نویسندگان', 'href' => '/blog/authors'],
                    ]],
                    ['title' => 'دسترسی سریع', 'links' => [
                        ['label' => 'صفحه اصلی رادمان', 'href' => '/'],
                        ['label' => 'آکادمی رادمان', 'href' => '/academy'],
                        ['label' => 'ارتباط با ما', 'href' => '/#contact'],
                    ]],
                ],
                'contact' => ['email' => 'info@radmanict.ir', 'phone' => '', 'address' => ''],
                'socials' => [['label' => 'Instagram', 'href' => 'https://instagram.com/radmanict.ir', 'icon' => 'instagram']],
                'legal_links' => [],
                'copyright' => '© تمامی حقوق مطالب و محتوای مجله رادمان محفوظ است.',
            ],
            'academy' => [
                'enabled' => true,
                'brand_title' => 'آکادمی رادمان',
                'description' => 'یادگیری مهارت‌های کاربردی، آموزش پروژه‌محور و همراهی در مسیر رشد حرفه‌ای.',
                'columns' => [
                    ['title' => 'آموزش', 'links' => [
                        ['label' => 'همه دوره‌ها', 'href' => '/academy'],
                        ['label' => 'دسته‌بندی دوره‌ها', 'href' => '/academy/categories'],
                        ['label' => 'اساتید', 'href' => '/academy/instructors'],
                    ]],
                    ['title' => 'دسترسی سریع', 'links' => [
                        ['label' => 'وبلاگ رادمان', 'href' => '/blog'],
                        ['label' => 'وب‌سایت اصلی', 'href' => '/'],
                        ['label' => 'ارتباط با ما', 'href' => '/#contact'],
                    ]],
                ],
                'contact' => ['email' => 'info@radmanict.ir', 'phone' => '', 'address' => ''],
                'socials' => [['label' => 'Instagram', 'href' => 'https://instagram.com/radmanict.ir', 'icon' => 'instagram']],
                'legal_links' => [],
                'copyright' => '© تمامی حقوق آکادمی رادمان محفوظ است.',
            ],
        ],
        'header' => [
            'brand_name' => 'RADMAN',
            'brand_subtitle' => 'ICT SOLUTIONS',
            'logo' => '/brand/radman-mark.svg',
            'menu' => [
                ['type' => 'link', 'label' => 'صفحه اصلی', 'href' => '/'],
                ['type' => 'category', 'label' => 'خدمات', 'href' => '/services', 'children' => [
                    ['type' => 'link', 'label' => 'شبکه و زیرساخت', 'href' => '/services/network-infrastructure'],
                    ['type' => 'link', 'label' => 'امنیت و نظارت هوشمند', 'href' => '/services/security-surveillance'],
                    ['type' => 'link', 'label' => 'توسعه نرم‌افزار و وب', 'href' => '/services/software-web-development'],
                    ['type' => 'link', 'label' => 'هوش مصنوعی و داده', 'href' => '/services/artificial-intelligence-data'],
                    ['type' => 'link', 'label' => 'سرور و دیتاسنتر', 'href' => '/services/servers-datacenter'],
                    ['type' => 'link', 'label' => 'مشاوره و راهکار سازمانی', 'href' => '/services/enterprise-it-consulting'],
                    ['type' => 'link', 'label' => 'پشتیبانی و نگهداری فناوری اطلاعات', 'href' => '/services/it-support-maintenance'],
                ]],
                ['type' => 'category', 'label' => 'راهکارهای سازمانی', 'href' => '/solutions', 'children' => [
                    ['type' => 'link', 'label' => 'شهرداری‌ها و سازمان‌های عمومی', 'href' => '/solutions/public-sector'],
                    ['type' => 'link', 'label' => 'شرکت‌ها و کسب‌وکارها', 'href' => '/solutions/enterprise'],
                    ['type' => 'link', 'label' => 'مراکز آموزشی و درمانی', 'href' => '/solutions/education-health'],
                    ['type' => 'link', 'label' => 'پروژه‌های زیرساختی', 'href' => '/solutions/infrastructure-projects'],
                ]],
                ['type' => 'link', 'label' => 'درباره رادمان', 'href' => '/about'],
                ['type' => 'category', 'label' => 'آموزش و آکادمی', 'href' => '/academy', 'children' => []],
                ['type' => 'link', 'label' => 'وبلاگ', 'href' => '/blog'],
                ['type' => 'link', 'label' => 'ارتباط با ما', 'href' => '/#contact'],
            ],
        ],
        'homepage_sections' => [
            'about' => [
                'title_fa' => 'فناوری با هدف،', 'highlight_fa' => 'اثری ماندگار.',
                'description_fa' => 'شرکت توسعه فناوری رادمان ایرانیان، نگاه راهبردی را با مهندسی دقیق و اجرای مسئولانه پیوند می‌دهد. ما به سازمان‌ها کمک می‌کنیم نیازهای پیچیده فناوری را به توانمندی‌های دیجیتال قابل اتکا تبدیل کنند؛ از زیرساخت و شبکه‌های امن تا سامانه‌های هوشمند و نرم‌افزارهای اختصاصی.',
                'title_en' => 'Technology with', 'highlight_en' => 'purpose. Impact that lasts.',
                'description_en' => 'Radman Iranian Technology Development brings strategy, engineering and execution together. We help organizations turn complex technology needs into dependable digital capabilities — from infrastructure and secure networks to intelligent systems and custom software.',
                'items' => [
                [
                    'id' => 'understand', 'icon' => '⌕',
                    'title_fa' => 'شناخت دقیق', 'description_fa' => 'با اهداف، محدودیت‌ها و واقعیت‌های عملیاتی سازمان آغاز می‌کنیم.', 'title_en' => 'Understand', 'description_en' => 'We begin with your goals, constraints and real operating context.',
                    'enabled' => true, 'sort_order' => 1,
                ],
                [
                    'id' => 'architect', 'icon' => '⌘',
                    'title_fa' => 'طراحی هوشمندانه', 'description_fa' => 'راهکاری امن و توسعه‌پذیر متناسب با مسئله طراحی می‌کنیم.', 'title_en' => 'Architect', 'description_en' => 'We shape a secure, scalable solution around the actual problem.',
                    'enabled' => true, 'sort_order' => 2,
                ],
                [
                    'id' => 'deliver', 'icon' => '↗',
                    'title_fa' => 'اجرای مهندسی', 'description_fa' => 'طرح را به نتیجه‌ای مستند، پایدار و قابل اتکا تبدیل می‌کنیم.', 'title_en' => 'Deliver', 'description_en' => 'We turn the design into a documented, dependable outcome.',
                    'enabled' => true, 'sort_order' => 3,
                ],
                [
                    'id' => 'evolve', 'icon' => '∞',
                    'title_fa' => 'همراهی مستمر', 'description_fa' => 'هم‌زمان با رشد نیازها و تغییر فناوری، کنار شما می‌مانیم.', 'title_en' => 'Evolve', 'description_en' => 'We stay alongside you as needs grow and technology changes.',
                    'enabled' => true, 'sort_order' => 4,
                ]
                ],
            ],
            'process' => [
                'title_fa' => 'از ایده تا نتیجه؛', 'highlight_fa' => 'با مسیری روشن و مهندسی‌شده.',
                'description_fa' => 'فرآیندی مشارکتی که نیازهای پیچیده را به پیشرفتی قابل اتکا و قابل سنجش تبدیل می‌کند؛ با شفافیت در تمام مراحل.',
                'title_en' => 'A clear path.', 'highlight_en' => 'A meaningful outcome.',
                'description_en' => 'A collaborative process that turns complex needs into reliable, measurable progress — with clarity at every step.',
                'items' => [
                [
                    'id' => 'discover', 'icon' => '⌕',
                    'tag_fa' => 'شناخت', 'tag_en' => 'DISCOVERY',
                    'title_fa' => 'شناخت و تحلیل', 'description_fa' => 'شنیدن، بررسی و تعریف دقیق مسئله پیش از انتخاب مسیر و راهکار.', 'title_en' => 'Discover', 'description_en' => 'Listen, investigate and define the real challenge before choosing a direction.',
                    'enabled' => true, 'sort_order' => 1,
                ],
                [
                    'id' => 'design', 'icon' => '⌘',
                    'tag_fa' => 'راهبرد', 'tag_en' => 'STRATEGY',
                    'title_fa' => 'طراحی راهکار', 'description_fa' => 'معماری راهکاری متناسب با اهداف، شرایط و نیازهای آینده سازمان.', 'title_en' => 'Design', 'description_en' => 'Shape the right architecture around your goals, context and future needs.',
                    'enabled' => true, 'sort_order' => 2,
                ],
                [
                    'id' => 'deliver', 'icon' => '↗',
                    'tag_fa' => 'اجرا', 'tag_en' => 'EXECUTION',
                    'title_fa' => 'اجرا و استقرار', 'description_fa' => 'پیاده‌سازی، یکپارچه‌سازی و تحویل با انضباط مهندسی و مستندات روشن.', 'title_en' => 'Deliver', 'description_en' => 'Build, integrate and deploy with engineering discipline and clear documentation.',
                    'enabled' => true, 'sort_order' => 3,
                ],
                [
                    'id' => 'evolve', 'icon' => '∞',
                    'tag_fa' => 'تداوم', 'tag_en' => 'CONTINUITY',
                    'title_fa' => 'پشتیبانی و توسعه', 'description_fa' => 'ارزیابی، پشتیبانی و بهبود مستمر هم‌زمان با رشد سازمان شما.', 'title_en' => 'Evolve', 'description_en' => 'Measure, support and continuously improve as your organization moves forward.',
                    'enabled' => true, 'sort_order' => 4,
                ]
                ],
            ],
            'contact' => [
                'title_fa' => 'برای ساختن گام بعدی', 'highlight_fa' => 'آماده‌اید؟',
                'description_fa' => 'از هدف‌ها و چالش‌های سازمانتان برای ما بگویید؛ با هم مسیری روشن و عملی برای تبدیل نیازهای امروز به توانمندی‌های فردا طراحی می‌کنیم.',
                'title_en' => 'Ready to turn your next', 'highlight_en' => 'big idea into real impact?',
                'description_en' => 'Tell us what you are aiming to achieve. We will help you find a clear, practical path from today\'s challenge to tomorrow\'s capability.',
                'button_fa' => 'ارتباط با رادمان', 'button_en' => 'Start a conversation', 'email' => 'info@radmanict.ir',
            ],
        ],
        'menu_trash' => [],
        'hero' => [
            'eyebrow' => 'راهکارهای دیجیتال برای فردا',
            'title_line1' => 'فناوری را',
            'title_highlight' => 'متفاوت تجربه کنید.',
            'description' => 'از ایده تا اجرا؛ تجربه‌های دیجیتال می‌سازیم، داده‌ها را به بینش تبدیل می‌کنیم و مسیر یادگیری را هموار می‌کنیم.',
            'primary_label' => 'شروع همکاری',
            'primary_href' => '/services',
            'secondary_label' => 'درباره رادمان',
            'secondary_href' => '#about',
            'feature_cards' => [
                ['icon' => '⌘', 'title' => 'طراحی وب', 'description' => 'تجربه دیجیتال', 'href' => '/services', 'enabled' => true, 'font_family' => 'IRANSans'],
                ['icon' => '◉', 'title' => 'علم داده', 'description' => 'تحلیل هوشمند', 'href' => '/services', 'enabled' => true, 'font_family' => 'IRANSans'],
                ['icon' => '⌁', 'title' => 'آموزش', 'description' => 'یادگیری کاربردی', 'href' => '/services', 'enabled' => true, 'font_family' => 'IRANSans'],
                ['icon' => '↗', 'title' => 'زیرساخت IT', 'description' => 'شبکه و امنیت', 'href' => '/services', 'enabled' => true, 'font_family' => 'IRANSans'],
            ],
            'callout_cards' => [
                ['icon' => '⌘', 'title' => 'WEB & SOFTWARE', 'description' => 'طراحی وب و توسعه نرم‌افزار', 'href' => '/services', 'enabled' => true, 'font_family' => 'IRANSans'],
                ['icon' => '◈', 'title' => 'NETWORK & SECURITY', 'description' => 'شبکه، زیرساخت و امنیت', 'href' => '/services', 'enabled' => true, 'font_family' => 'IRANSans'],
                ['icon' => '⌁', 'title' => 'DATA SCIENCE', 'description' => 'علم داده و هوشمندسازی', 'href' => '/services', 'enabled' => true, 'font_family' => 'IRANSans'],
                ['icon' => '✧', 'title' => 'ACADEMY', 'description' => 'آموزش و توسعه مهارت', 'href' => '/services', 'enabled' => true, 'font_family' => 'IRANSans'],
            ],
        ],
    ];

    public function uploadLogo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ]);

        $path = $validated['logo']->storePublicly('brand', 'public');

        return response()->json([
            'message' => 'لوگو با موفقیت بارگذاری شد.',
            'data' => ['logo' => url(Storage::url($path))],
        ]);
    }

    public function show(): JsonResponse
    {
        $stored = SiteContent::query()->whereIn('key', array_keys(self::DEFAULTS))->get()->mapWithKeys(
            fn (SiteContent $item): array => [$item->key => $item->content],
        )->all();
        $content = [];

        foreach (self::DEFAULTS as $key => $defaults) {
            // Footer columns and links are ordered lists; replace them as a whole so removed items stay removed.
            $content[$key] = $key === 'footer'
                ? ($stored[$key] ?? $defaults)
                : array_replace_recursive($defaults, $stored[$key] ?? []);
        }

        // Upgrade legacy flat Services and Academy entries into expandable categories.
        $content['header']['menu'] = array_map(static function (array $item): array {
            $href = $item['href'] ?? '';
            $legacyCategory = in_array($href, ['/services', '/academy', '/solutions'], true);
            $type = $href === '/solutions' ? 'category' : ($item['type'] ?? ($legacyCategory || ! empty($item['children']) ? 'category' : 'link'));

            return [
                'type' => $type,
                'label' => $item['label'] ?? '',
                'href' => $href,
                'children' => $type === 'category' ? array_values($item['children'] ?? []) : [],
            ];
        }, $content['header']['menu'] ?? []);

        return response()->json(['data' => $content]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'footer' => ['sometimes', 'array'],
            'footer.*.enabled' => ['sometimes', 'boolean'],
            'footer.*.brand_title' => ['sometimes', 'string', 'max:120'],
            'footer.*.description' => ['sometimes', 'string', 'max:800'],
            'footer.*.columns' => ['sometimes', 'array', 'max:6'],
            'footer.*.columns.*.title' => ['required', 'string', 'max:100'],
            'footer.*.columns.*.links' => ['sometimes', 'array', 'max:16'],
            'footer.*.columns.*.links.*.label' => ['required', 'string', 'max:100'],
            'footer.*.columns.*.links.*.href' => ['required', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:|#)/'],
            'footer.*.contact' => ['sometimes', 'array'],
            'footer.*.contact.email' => ['nullable', 'email', 'max:190'],
            'footer.*.contact.phone' => ['nullable', 'string', 'max:40'],
            'footer.*.contact.address' => ['nullable', 'string', 'max:300'],
            'footer.*.socials' => ['sometimes', 'array', 'max:10'],
            'footer.*.socials.*.label' => ['required', 'string', 'max:60'],
            'footer.*.socials.*.href' => ['required', 'string', 'max:500', 'regex:/^(https:\\/\\/|mailto:|tel:)/'],
            'footer.*.socials.*.icon' => ['sometimes', 'nullable', 'string', 'in:instagram,telegram,whatsapp,linkedin,youtube,aparat,facebook,x,github,globe'],
            'footer.*.legal_links' => ['sometimes', 'array', 'max:8'],
            'footer.*.legal_links.*.label' => ['required', 'string', 'max:100'],
            'footer.*.legal_links.*.href' => ['required', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|#)/'],
            'footer.*.copyright' => ['sometimes', 'string', 'max:240'],
            'header' => ['sometimes', 'array'],
            'header.brand_name' => ['sometimes', 'string', 'max:40'],
            'header.brand_subtitle' => ['sometimes', 'string', 'max:60'],
            'header.logo' => ['sometimes', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/)/'],
            'header.menu' => ['sometimes', 'array', 'max:12'],
            'header.menu.*.type' => ['required', 'in:link,category'],
            'header.menu.*.label' => ['required', 'string', 'max:60'],
            'header.menu.*.href' => ['nullable', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:)/'],
            'header.menu.*.children' => ['sometimes', 'array', 'max:12'],
            'header.menu.*.children.*.type' => ['required', 'in:link'],
            'header.menu.*.children.*.label' => ['required', 'string', 'max:60'],
            'header.menu.*.children.*.href' => ['required', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:)/'],
            'menu_trash' => ['sometimes', 'array', 'max:100'],
            'menu_trash.*.id' => ['required', 'string', 'max:80'],
            'menu_trash.*.deleted_at' => ['required', 'string', 'max:40'],
            'menu_trash.*.parent_href' => ['nullable', 'string', 'max:500'],
            'menu_trash.*.type' => ['required', 'in:link,category'],
            'menu_trash.*.label' => ['required', 'string', 'max:60'],
            'menu_trash.*.href' => ['nullable', 'string', 'max:500'],
            'menu_trash.*.children' => ['sometimes', 'array', 'max:12'],
            'menu_trash.*.children.*.type' => ['required', 'in:link'],
            'menu_trash.*.children.*.label' => ['required', 'string', 'max:60'],
            'menu_trash.*.children.*.href' => ['required', 'string', 'max:500'],
            'homepage_sections' => ['sometimes', 'array'],
            'homepage_sections.about' => ['sometimes', 'array'],
            'homepage_sections.about.title_fa' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.about.highlight_fa' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.about.description_fa' => ['sometimes', 'string', 'max:2000'],
            'homepage_sections.about.title_en' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.about.highlight_en' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.about.description_en' => ['sometimes', 'string', 'max:2000'],
            'homepage_sections.process' => ['sometimes', 'array'],
            'homepage_sections.process.title_fa' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.process.highlight_fa' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.process.description_fa' => ['sometimes', 'string', 'max:2000'],
            'homepage_sections.process.title_en' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.process.highlight_en' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.process.description_en' => ['sometimes', 'string', 'max:2000'],
            'homepage_sections.about.items' => ['sometimes', 'array', 'max:12'],
            'homepage_sections.about.items.*.id' => ['required', 'string', 'max:80'],
            'homepage_sections.about.items.*.icon' => ['required', 'string', 'max:12'],
            'homepage_sections.about.items.*.title_fa' => ['required', 'string', 'max:160'],
            'homepage_sections.about.items.*.description_fa' => ['required', 'string', 'max:500'],
            'homepage_sections.about.items.*.title_en' => ['required', 'string', 'max:160'],
            'homepage_sections.about.items.*.description_en' => ['required', 'string', 'max:500'],
            'homepage_sections.about.items.*.enabled' => ['required', 'boolean'],
            'homepage_sections.about.items.*.sort_order' => ['required', 'integer', 'min:0'],
            'homepage_sections.process.items' => ['sometimes', 'array', 'max:12'],
            'homepage_sections.process.items.*.id' => ['required', 'string', 'max:80'],
            'homepage_sections.process.items.*.icon' => ['required', 'string', 'max:12'],
            'homepage_sections.process.items.*.tag_fa' => ['nullable', 'string', 'max:60'],
            'homepage_sections.process.items.*.tag_en' => ['nullable', 'string', 'max:60'],
            'homepage_sections.process.items.*.title_fa' => ['required', 'string', 'max:160'],
            'homepage_sections.process.items.*.description_fa' => ['required', 'string', 'max:500'],
            'homepage_sections.process.items.*.title_en' => ['required', 'string', 'max:160'],
            'homepage_sections.process.items.*.description_en' => ['required', 'string', 'max:500'],
            'homepage_sections.process.items.*.enabled' => ['required', 'boolean'],
            'homepage_sections.process.items.*.sort_order' => ['required', 'integer', 'min:0'],
            'homepage_sections.contact' => ['sometimes', 'array'],
            'homepage_sections.contact.title_fa' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.contact.highlight_fa' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.contact.description_fa' => ['sometimes', 'string', 'max:2000'],
            'homepage_sections.contact.title_en' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.contact.highlight_en' => ['sometimes', 'string', 'max:160'],
            'homepage_sections.contact.description_en' => ['sometimes', 'string', 'max:2000'],
            'homepage_sections.contact.button_fa' => ['sometimes', 'string', 'max:80'],
            'homepage_sections.contact.button_en' => ['sometimes', 'string', 'max:80'],
            'homepage_sections.contact.email' => ['sometimes', 'email', 'max:190'],
            'hero' => ['sometimes', 'array'],
            'hero.eyebrow' => ['sometimes', 'string', 'max:120'],
            'hero.title_line1' => ['sometimes', 'string', 'max:120'],
            'hero.title_highlight' => ['sometimes', 'string', 'max:120'],
            'hero.description' => ['sometimes', 'string', 'max:1000'],
            'hero.primary_label' => ['sometimes', 'string', 'max:60'],
            'hero.primary_href' => ['sometimes', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:|#)/'],
            'hero.secondary_label' => ['sometimes', 'string', 'max:60'],
            'hero.secondary_href' => ['sometimes', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:|#)/'],
            'hero.feature_cards' => ['sometimes', 'array', 'max:12'],
            'hero.feature_cards.*.icon' => ['required', 'string', 'max:12'],
            'hero.feature_cards.*.title' => ['required', 'string', 'max:80'],
            'hero.feature_cards.*.description' => ['required', 'string', 'max:120'],
            'hero.feature_cards.*.href' => ['required', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:|#)/'],
            'hero.feature_cards.*.enabled' => ['required', 'boolean'],
            'hero.feature_cards.*.font_family' => ['sometimes', 'string', 'in:IRANSans,IRANYekan,Tahoma,Arial'],
            'hero.callout_cards' => ['sometimes', 'array', 'max:12'],
            'hero.callout_cards.*.icon' => ['required', 'string', 'max:12'],
            'hero.callout_cards.*.title' => ['required', 'string', 'max:80'],
            'hero.callout_cards.*.description' => ['required', 'string', 'max:120'],
            'hero.callout_cards.*.href' => ['required', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:|#)/'],
            'hero.callout_cards.*.enabled' => ['required', 'boolean'],
            'hero.callout_cards.*.font_family' => ['sometimes', 'string', 'in:IRANSans,IRANYekan,Tahoma,Arial'],
        ]);

        foreach (['header', 'hero', 'menu_trash', 'homepage_sections', 'footer'] as $key) {
            if (! array_key_exists($key, $validated)) {
                continue;
            }

            $current = SiteContent::query()->where('key', $key)->first()?->content ?? self::DEFAULTS[$key];
            $merged = array_replace_recursive(self::DEFAULTS[$key], $current, $validated[$key]);

            if ($key === 'header' && array_key_exists('menu', $validated[$key])) {
                $merged['menu'] = $validated[$key]['menu'];
            }

            if ($key === 'menu_trash') {
                $merged = $validated[$key];
            }

            if ($key === 'footer') {
                $merged = array_replace_recursive(self::DEFAULTS['footer'], $validated[$key]);
                foreach (['main', 'blog', 'academy'] as $siteKey) {
                    if (isset($validated[$key][$siteKey]['columns'])) $merged[$siteKey]['columns'] = array_values($validated[$key][$siteKey]['columns']);
                    if (isset($validated[$key][$siteKey]['socials'])) $merged[$siteKey]['socials'] = array_values($validated[$key][$siteKey]['socials']);
                    if (isset($validated[$key][$siteKey]['legal_links'])) $merged[$siteKey]['legal_links'] = array_values($validated[$key][$siteKey]['legal_links']);
                    foreach (($validated[$key][$siteKey]['columns'] ?? []) as $columnIndex => $column) {
                        if (isset($column['links'])) $merged[$siteKey]['columns'][$columnIndex]['links'] = array_values($column['links']);
                    }
                }
            }

            if ($key === 'hero') {
                foreach (['feature_cards', 'callout_cards'] as $cardsKey) {
                    if (array_key_exists($cardsKey, $validated[$key])) {
                        $merged[$cardsKey] = $validated[$key][$cardsKey];
                    }
                }
            }

            if ($key === 'homepage_sections') {
                foreach (['about', 'process'] as $sectionKey) {
                    if (isset($validated[$key][$sectionKey]['items'])) {
                        $merged[$sectionKey]['items'] = array_values($validated[$key][$sectionKey]['items']);
                    }
                }
            }

            SiteContent::query()->updateOrCreate(
                ['key' => $key],
                ['content' => $merged, 'updated_by' => $request->user()->id],
            );
        }

        try {
            ReindexSiteSearch::dispatch()->afterCommit();
        } catch (\Throwable $exception) {
            Log::error('Search reindex could not be queued after site content update.', [
                'error' => $exception->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'محتوای وب‌سایت با موفقیت ذخیره شد.',
            'data' => $this->show()->getData(true)['data'],
        ]);
    }

    private const DEFAULT_SERVICES = [
        ['id'=>'network-infrastructure','slug'=>'network-infrastructure','title'=>'شبکه و زیرساخت','english_title'=>'NETWORK & INFRASTRUCTURE','description'=>'طراحی و پیاده‌سازی زیرساخت‌های ارتباطی پایدار، شبکه‌های سازمانی و معماری امن برای جریان بی‌وقفه اطلاعات.','lead'=>'زیرساخت ارتباطی پایدار، پایه عملکرد مطمئن هر سازمان است.','content'=>'طراحی، پیاده‌سازی، مستندسازی و پشتیبانی شبکه‌های LAN، WAN و Wi-Fi سازمانی، ساختار کابل‌کشی و تجهیزات اکتیو و پسیو.','features'=>['طراحی شبکه‌های LAN/WAN و Wi-Fi','کابل‌کشی ساخت‌یافته و رک','تجهیزات اکتیو و پسیو','مستندسازی و پایش شبکه'],'outcomes'=>['ارتباط پایدارتر','مدیریت ساده‌تر','آمادگی برای توسعه'],'seo_title'=>'خدمات شبکه و زیرساخت سازمانی | رادمان ICT','seo_description'=>'طراحی، اجرا و پشتیبانی شبکه‌های سازمانی توسط رادمان ICT.','icon'=>'⌘','enabled'=>true,'sort_order'=>1],
        ['id'=>'security-surveillance','slug'=>'security-surveillance','title'=>'امنیت و نظارت هوشمند','english_title'=>'SECURITY & SMART SURVEILLANCE','description'=>'راهکارهای یکپارچه حفاظت فیزیکی و دیجیتال؛ از دوربین‌های نظارتی تا کنترل دسترسی و پایش هوشمند.','lead'=>'امنیت مؤثر با دید یکپارچه و کنترل هوشمند آغاز می‌شود.','content'=>'طراحی و اجرای راهکارهای نظارت تصویری، کنترل تردد، حفاظت اطلاعات و پایش هوشمند متناسب با سطح ریسک سازمان.','features'=>['دوربین مداربسته و نظارت تصویری','کنترل تردد و دسترسی','ذخیره‌سازی و مدیریت تصاویر','امنیت اطلاعات و سخت‌سازی'],'outcomes'=>['افزایش آگاهی محیطی','کنترل بهتر دسترسی','کاهش ریسک‌های امنیتی'],'seo_title'=>'امنیت و نظارت هوشمند سازمانی | رادمان ICT','seo_description'=>'راهکارهای دوربین مداربسته، کنترل دسترسی و امنیت اطلاعات رادمان.','icon'=>'◉','enabled'=>true,'sort_order'=>2],
        ['id'=>'software-web-development','slug'=>'software-web-development','title'=>'توسعه نرم‌افزار و وب','english_title'=>'SOFTWARE & WEB DEVELOPMENT','description'=>'طراحی تجربه‌های دیجیتال و توسعه سامانه‌های اختصاصی متناسب با فرایندهای واقعی کسب‌وکار.','lead'=>'فرایندهای پیچیده را به تجربه‌های دیجیتال ساده و کارآمد تبدیل می‌کنیم.','content'=>'طراحی UI/UX، توسعه وب‌سایت‌های سازمانی، پرتال‌ها، سامانه‌های اختصاصی و API با معماری توسعه‌پذیر.','features'=>['طراحی UI/UX','وب‌سایت و پرتال سازمانی','توسعه سامانه‌های اختصاصی','طراحی API و یکپارچه‌سازی'],'outcomes'=>['فرایندهای دیجیتال سریع‌تر','تجربه کاربری بهتر','سامانه توسعه‌پذیر'],'seo_title'=>'طراحی وب و توسعه نرم‌افزار | رادمان ICT','seo_description'=>'طراحی وب‌سایت، پرتال و سامانه‌های اختصاصی سازمانی با رادمان.','icon'=>'⌘','enabled'=>true,'sort_order'=>3],
        ['id'=>'artificial-intelligence-data','slug'=>'artificial-intelligence-data','title'=>'هوش مصنوعی و داده','english_title'=>'ARTIFICIAL INTELLIGENCE & DATA','description'=>'تبدیل داده به بینش کاربردی با تحلیل هوشمند، اتوماسیون و راهکارهای داده‌محور.','lead'=>'داده‌های سازمان را به بینش و تصمیم‌های قابل اتکا تبدیل کنید.','content'=>'تحلیل داده، طراحی داشبوردهای مدیریتی، مدل‌سازی، پیش‌بینی و ارزیابی کاربردهای هوش مصنوعی و اتوماسیون.','features'=>['تحلیل داده و داشبورد مدیریتی','مدل‌سازی و پیش‌بینی','کاربردهای هوش مصنوعی','اتوماسیون فرایندها'],'outcomes'=>['تصمیم‌گیری آگاهانه‌تر','بینش عملیاتی','بهره‌وری بالاتر'],'seo_title'=>'هوش مصنوعی و تحلیل داده سازمانی | رادمان ICT','seo_description'=>'راهکارهای علم داده، هوش مصنوعی و اتوماسیون سازمانی رادمان.','icon'=>'▥','enabled'=>true,'sort_order'=>4],
        ['id'=>'servers-datacenter','slug'=>'servers-datacenter','title'=>'سرور و دیتاسنتر','english_title'=>'SERVERS & DATA CENTER','description'=>'استقرار، نگهداری و بهینه‌سازی سرویس‌های حیاتی، سرورها و بسترهای ذخیره‌سازی سازمانی.','lead'=>'سرویس‌های حیاتی سازمان باید همیشه آماده و در دسترس باشند.','content'=>'راه‌اندازی و پیکربندی سرورها، مجازی‌سازی، ذخیره‌سازی، پشتیبان‌گیری و طراحی بازیابی سرویس‌ها.','features'=>['راه‌اندازی سرور و سرویس‌های سازمانی','مجازی‌سازی','ذخیره‌سازی و پشتیبان‌گیری','پایش و بازیابی سرویس'],'outcomes'=>['کاهش توقف سرویس','افزایش تاب‌آوری','مدیریت بهتر منابع'],'seo_title'=>'خدمات سرور و دیتاسنتر | رادمان ICT','seo_description'=>'طراحی و نگهداری سرورها، دیتاسنتر و ذخیره‌سازی سازمانی.','icon'=>'▤','enabled'=>true,'sort_order'=>5],
        ['id'=>'enterprise-it-consulting','slug'=>'enterprise-it-consulting','title'=>'مشاوره و راهکار سازمانی','english_title'=>'ENTERPRISE IT CONSULTING','description'=>'همراهی در تصمیم‌های فناوری؛ از ارزیابی و نقشه راه تا انتخاب، استقرار و پشتیبانی راهکارها.','lead'=>'فناوری زمانی ارزشمند است که با هدف‌های سازمان هم‌راستا باشد.','content'=>'ارزیابی بلوغ فناوری، تدوین نقشه راه، معماری راهکار، مشاوره انتخاب تجهیزات و نظارت بر پروژه‌های فناوری.','features'=>['ارزیابی نیاز و بلوغ IT','تدوین نقشه راه فناوری','معماری و انتخاب راهکار','مدیریت و نظارت پروژه'],'outcomes'=>['سرمایه‌گذاری هدفمند','تصمیم‌های روشن‌تر','هم‌راستایی فناوری و کسب‌وکار'],'seo_title'=>'مشاوره فناوری اطلاعات سازمانی | رادمان ICT','seo_description'=>'مشاوره تخصصی، نقشه راه و مدیریت پروژه‌های فناوری اطلاعات.','icon'=>'✧','enabled'=>true,'sort_order'=>6],
        ['id'=>'it-support-maintenance','slug'=>'it-support-maintenance','title'=>'پشتیبانی و نگهداری فناوری اطلاعات','english_title'=>'MANAGED IT SUPPORT','description'=>'پشتیبانی تخصصی و مستمر برای حفظ پایداری تجهیزات و سرویس‌ها؛ از پاسخ‌گویی و عیب‌یابی تا نگهداری پیشگیرانه و پایش زیرساخت.','lead'=>'پایداری فناوری با پشتیبانی پیوسته و نگهداری پیشگیرانه حفظ می‌شود.','content'=>'پشتیبانی کاربران، رسیدگی به رخدادها، عیب‌یابی تجهیزات، پایش شبکه و سرورها و گزارش‌دهی دوره‌ای.','features'=>['پشتیبانی کاربران و Help Desk','عیب‌یابی و نگهداری پیشگیرانه','پایش شبکه و سرورها','مدیریت رخداد و گزارش‌دهی'],'outcomes'=>['کاهش زمان اختلال','پیشگیری از خرابی','تمرکز سازمان بر فعالیت اصلی'],'seo_title'=>'پشتیبانی و نگهداری IT سازمانی | رادمان ICT','seo_description'=>'خدمات پشتیبانی، نگهداری و پایش زیرساخت فناوری اطلاعات.','icon'=>'↗','enabled'=>true,'sort_order'=>7],
    ];

    private function serviceItems(): array
    {
        $stored = SiteContent::query()->where('key', 'services')->first()?->content;

        $items = is_array($stored) && isset($stored['items']) && is_array($stored['items']) ? array_values($stored['items']) : self::DEFAULT_SERVICES;
        return array_map(static fn (array $item): array => array_merge([
            'lead' => $item['description'] ?? '', 'content' => $item['description'] ?? '',
            'features' => [], 'outcomes' => [], 'seo_title' => $item['title'] ?? '',
            'seo_description' => $item['description'] ?? '',
        ], $item), $items);
    }

    private function saveServiceItems(array $items, Request $request): void
    {
        SiteContent::query()->updateOrCreate(
            ['key' => 'services'],
            ['content' => ['items' => array_values($items)], 'updated_by' => $request->user()->id],
        );

        ReindexSiteSearch::dispatch()->afterCommit();
    }

    public function publicServices(Request $request): JsonResponse
    {
        $english = $request->query('locale') === 'en';
        $items = array_values(array_filter($this->serviceItems(), fn (array $item): bool => (bool) ($item['enabled'] ?? true)));
        if ($english) {
            $items = array_map(static function (array $item): array {
                foreach (['title','description','lead','content','features','outcomes','page_sections'] as $field) {
                    $translated = $field . '_en';
                    if (isset($item[$translated]) && $item[$translated] !== '') $item[$field] = $item[$translated];
                }
                return $item;
            }, $items);
        }
        usort($items, fn (array $a, array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        return response()->json(['data' => $items]);
    }

    public function adminServices(): JsonResponse
    {
        $items = $this->serviceItems();
        usort($items, fn (array $a, array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        return response()->json(['data' => $items]);
    }

    public function storeService(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'alpha_dash', 'max:100'],
            'title' => ['required', 'string', 'max:120'],
            'english_title' => ['nullable', 'string', 'max:120'],
            'title_en' => ['nullable', 'string', 'max:120'], 'description_en' => ['nullable', 'string', 'max:1000'], 'lead_en' => ['nullable', 'string', 'max:300'], 'content_en' => ['nullable', 'string', 'max:3000'], 'features_en' => ['sometimes', 'array', 'max:20'], 'features_en.*' => ['string', 'max:180'], 'outcomes_en' => ['sometimes', 'array', 'max:12'], 'outcomes_en.*' => ['string', 'max:180'], 'page_sections_en' => ['sometimes', 'array', 'max:20'],
            'description' => ['required', 'string', 'max:1000'],
            'lead' => ['nullable', 'string', 'max:300'], 'content' => ['nullable', 'string', 'max:3000'],
            'page_sections' => ['sometimes', 'array', 'max:20'],
            'detail_content' => ['sometimes', 'array'],
            'page_sections.*.id' => ['required', 'string', 'max:80'],
            'page_sections.*.type' => ['required', 'in:text,list,stats,image,gallery,quote,cta'],
            'page_sections.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'page_sections.*.title' => ['required', 'string', 'max:180'],
            'page_sections.*.body' => ['nullable', 'string', 'max:5000'],
            'page_sections.*.items' => ['sometimes', 'array', 'max:30'],
            'page_sections.*.items.*' => ['required', 'string', 'max:300'],
            'page_sections.*.image' => ['nullable', 'string', 'max:1000'],
            'page_sections.*.value' => ['nullable', 'string', 'max:80'],
            'page_sections.*.label' => ['nullable', 'string', 'max:180'],
            'page_sections.*.button_label' => ['nullable', 'string', 'max:80'],
            'page_sections.*.button_href' => ['nullable', 'string', 'max:500'],
            'features' => ['sometimes', 'array', 'max:20'], 'features.*' => ['required', 'string', 'max:180'],
            'outcomes' => ['sometimes', 'array', 'max:12'], 'outcomes.*' => ['required', 'string', 'max:180'],
            'seo_title' => ['nullable', 'string', 'max:160'], 'seo_description' => ['nullable', 'string', 'max:320'],
            'icon' => ['nullable', 'string', 'max:12'],
            'enabled' => ['sometimes', 'boolean'],
        ]);

        $items = $this->serviceItems();
        if (collect($items)->contains(fn (array $item): bool => $item['slug'] === $validated['slug'])) {
            return response()->json(['message' => 'این شناسه قبلاً استفاده شده است.'], 422);
        }

        $validated['id'] = $validated['slug'];
        $validated['icon'] = $validated['icon'] ?? '✧';
        $validated['enabled'] = $validated['enabled'] ?? true;
        $validated['sort_order'] = count($items) + 1;
        $items[] = $validated;
        $this->saveServiceItems($items, $request);

        return response()->json(['message' => 'خدمت جدید ایجاد شد.', 'data' => $validated], 201);
    }

    public function updateService(Request $request, string $service): JsonResponse
    {
        $validated = $request->validate([
            'slug' => ['sometimes', 'alpha_dash', 'max:100'],
            'title' => ['sometimes', 'string', 'max:120'],
            'english_title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:120'], 'description_en' => ['sometimes', 'nullable', 'string', 'max:1000'], 'lead_en' => ['sometimes', 'nullable', 'string', 'max:300'], 'content_en' => ['sometimes', 'nullable', 'string', 'max:3000'], 'features_en' => ['sometimes', 'array', 'max:20'], 'features_en.*' => ['string', 'max:180'], 'outcomes_en' => ['sometimes', 'array', 'max:12'], 'outcomes_en.*' => ['string', 'max:180'], 'page_sections_en' => ['sometimes', 'array', 'max:20'],
            'description' => ['sometimes', 'string', 'max:1000'],
            'lead' => ['sometimes', 'nullable', 'string', 'max:300'], 'content' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'page_sections' => ['sometimes', 'array', 'max:20'],
            'detail_content' => ['sometimes', 'array'],
            'page_sections.*.id' => ['required', 'string', 'max:80'],
            'page_sections.*.type' => ['required', 'in:text,list,stats,image,gallery,quote,cta'],
            'page_sections.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'page_sections.*.title' => ['required', 'string', 'max:180'],
            'page_sections.*.body' => ['nullable', 'string', 'max:5000'],
            'page_sections.*.items' => ['sometimes', 'array', 'max:30'],
            'page_sections.*.items.*' => ['required', 'string', 'max:300'],
            'page_sections.*.image' => ['nullable', 'string', 'max:1000'],
            'page_sections.*.value' => ['nullable', 'string', 'max:80'],
            'page_sections.*.label' => ['nullable', 'string', 'max:180'],
            'page_sections.*.button_label' => ['nullable', 'string', 'max:80'],
            'page_sections.*.button_href' => ['nullable', 'string', 'max:500'],
            'features' => ['sometimes', 'array', 'max:20'], 'features.*' => ['required', 'string', 'max:180'],
            'outcomes' => ['sometimes', 'array', 'max:12'], 'outcomes.*' => ['required', 'string', 'max:180'],
            'seo_title' => ['sometimes', 'nullable', 'string', 'max:160'], 'seo_description' => ['sometimes', 'nullable', 'string', 'max:320'],
            'icon' => ['sometimes', 'string', 'max:12'],
            'enabled' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:999'],
        ]);

        $items = $this->serviceItems();
        $index = collect($items)->search(fn (array $item): bool => $item['id'] === $service || $item['slug'] === $service);
        if ($index === false) return response()->json(['message' => 'خدمت پیدا نشد.'], 404);

        $items[$index] = array_merge($items[$index], $validated);
        $items[$index]['id'] = $items[$index]['slug'];
        foreach ($items as $i => $item) {
            if ($i !== $index && $item['slug'] === $items[$index]['slug']) {
                return response()->json(['message' => 'این شناسه قبلاً استفاده شده است.'], 422);
            }
        }
        $this->saveServiceItems($items, $request);

        return response()->json(['message' => 'خدمت به‌روزرسانی شد.', 'data' => $items[$index]]);
    }

    public function destroyService(Request $request, string $service): JsonResponse
    {
        $items = $this->serviceItems();
        $filtered = array_values(array_filter($items, fn (array $item): bool => $item['id'] !== $service && $item['slug'] !== $service));
        if (count($filtered) === count($items)) return response()->json(['message' => 'خدمت پیدا نشد.'], 404);

        foreach ($filtered as $index => &$item) $item['sort_order'] = $index + 1;
        unset($item);
        $this->saveServiceItems($filtered, $request);

        return response()->json(['message' => 'خدمت حذف شد.']);
    }


    private const DEFAULT_SOLUTIONS = [
        ['id'=>'public-sector','slug'=>'public-sector','title'=>'شهرداری‌ها و سازمان‌های عمومی','english_title'=>'PUBLIC SECTOR','lead'=>'زیرساخت فناوری قابل اتکا برای خدمات عمومی هوشمند، امن و پیوسته.','description'=>'راهکارهای یکپارچه برای ارتباطات، نظارت تصویری، امنیت و سامانه‌های عملیاتی.','services'=>['شبکه سازمانی','نظارت تصویری','کنترل دسترسی','پشتیبانی فناوری'],'outcomes'=>['پایداری خدمات','مدیریت متمرکز','ارتقای امنیت'],'icon'=>'◈','enabled'=>true,'sort_order'=>1],
        ['id'=>'enterprise','slug'=>'enterprise','title'=>'شرکت‌ها و کسب‌وکارها','english_title'=>'BUSINESS & ENTERPRISE','lead'=>'فناوری هم‌راستا با اهداف تجاری و رشد پایدار کسب‌وکار.','description'=>'از زیرساخت امن تا نرم‌افزار اختصاصی برای بهره‌وری و چابکی عملیاتی.','services'=>['زیرساخت شبکه و سرور','امنیت اطلاعات','توسعه نرم‌افزار','تحلیل داده'],'outcomes'=>['افزایش بهره‌وری','یکپارچگی سامانه‌ها','کاهش ریسک'],'icon'=>'⌘','enabled'=>true,'sort_order'=>2],
        ['id'=>'education-health','slug'=>'education-health','title'=>'مراکز آموزشی و درمانی','english_title'=>'EDUCATION & HEALTH','lead'=>'محیطی پایدار و امن برای ارائه خدمات حساس و بدون وقفه.','description'=>'راهکارهای ارتباطی، نظارتی و پشتیبانی برای محیط‌های آموزشی و درمانی.','services'=>['شبکه پایدار','نظارت تصویری','کنترل دسترسی','پشتیبانی مستمر'],'outcomes'=>['تداوم خدمات','حفاظت از اطلاعات','پاسخ‌گویی سریع'],'icon'=>'＋','enabled'=>true,'sort_order'=>3],
        ['id'=>'infrastructure-projects','slug'=>'infrastructure-projects','title'=>'پروژه‌های زیرساختی','english_title'=>'INFRASTRUCTURE PROJECTS','lead'=>'از امکان‌سنجی و طراحی مهندسی تا اجرا، تحویل و نگهداری.','description'=>'همراهی فنی در چرخه کامل پروژه با مستندسازی و کنترل کیفیت.','services'=>['امکان‌سنجی','طراحی معماری','اجرا و یکپارچه‌سازی','مستندسازی و نگهداری'],'outcomes'=>['کاهش ریسک اجرا','شفافیت تحویل','توسعه‌پذیری'],'icon'=>'⌁','enabled'=>true,'sort_order'=>4],
    ];

    private function solutionItems(): array
    {
        $stored = SiteContent::query()->where('key', 'solutions')->first()?->content;
        return is_array($stored) && isset($stored['items']) && is_array($stored['items']) ? array_values($stored['items']) : self::DEFAULT_SOLUTIONS;
    }

    private function saveSolutionItems(array $items, Request $request): void
    {
        SiteContent::query()->updateOrCreate(['key'=>'solutions'], ['content'=>['items'=>array_values($items)], 'updated_by'=>$request->user()->id]);
        ReindexSiteSearch::dispatch()->afterCommit();
    }

    public function publicSolutions(Request $request): JsonResponse
    {
        $english = $request->query('locale') === 'en';
        $items = array_values(array_filter($this->solutionItems(), fn(array $item): bool => (bool)($item['enabled'] ?? true)));
        if ($english) {
            $items = array_map(static function (array $item): array {
                foreach (['title','lead','description','services','outcomes','page_sections'] as $field) {
                    $translated = $field . '_en';
                    if (isset($item[$translated]) && $item[$translated] !== '') $item[$field] = $item[$translated];
                }
                return $item;
            }, $items);
        }
        usort($items, fn(array $a,array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
        return response()->json(['data'=>$items]);
    }

    public function adminSolutions(): JsonResponse
    {
        $items=$this->solutionItems();
        usort($items, fn(array $a,array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
        return response()->json(['data'=>$items]);
    }

    public function storeSolution(Request $request): JsonResponse
    {
        $validated=$request->validate([
            'slug'=>['required','alpha_dash','max:100'],'title'=>['required','string','max:160'],
            'english_title'=>['nullable','string','max:120'],'title_en'=>['nullable','string','max:160'],'lead_en'=>['nullable','string','max:3000'],'description_en'=>['nullable','string','max:5000'],'services_en'=>['sometimes','array','max:20'],'services_en.*'=>['string','max:180'],'outcomes_en'=>['sometimes','array','max:12'],'outcomes_en.*'=>['string','max:180'],'page_sections_en'=>['sometimes','array','max:20'],'lead'=>['required','string','max:3000'],
            'description'=>['required','string','max:5000'],'seo_title'=>['nullable','string','max:160'],'seo_description'=>['nullable','string','max:320'],'services'=>['required','array','max:20'],
            'services.*'=>['required','string','max:180'],'outcomes'=>['required','array','max:12'],
            'page_sections' => ['sometimes', 'array', 'max:20'],
            'page_sections_en' => ['sometimes', 'array', 'max:20'],
            'page_sections_en.*.id' => ['required', 'string', 'max:80'],
            'page_sections_en.*.type' => ['required', 'in:text,list,features,process,faq,stats,image,gallery,quote,cta'],
            'page_sections_en.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'page_sections_en.*.title' => ['required', 'string', 'max:180'],
            'page_sections_en.*.body' => ['nullable', 'string', 'max:5000'],
            'page_sections_en.*.items' => ['sometimes', 'array', 'max:30'],
            'page_sections_en.*.items.*' => ['required', 'string', 'max:300'],
            'page_sections_en.*.image' => ['nullable', 'string', 'max:1000'],
            'page_sections_en.*.value' => ['nullable', 'string', 'max:80'],
            'page_sections_en.*.label' => ['nullable', 'string', 'max:180'],
            'page_sections_en.*.button_label' => ['nullable', 'string', 'max:80'],
            'page_sections_en.*.button_href' => ['nullable', 'string', 'max:500'],
            'page_sections_en.*.faq_items' => ['sometimes', 'array', 'max:30'],
            'page_sections_en.*.faq_items.*.question' => ['required', 'string', 'max:500'],
            'page_sections_en.*.faq_items.*.answer' => ['required', 'string', 'max:3000'],
            'detail_content' => ['sometimes', 'array'],
            'detail_content.fa' => ['sometimes', 'array'],
            'detail_content.en' => ['sometimes', 'array'],
            'detail_content.*.number' => ['sometimes', 'string', 'max:8'],
            'detail_content.*.code' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.title' => ['sometimes', 'string', 'max:180'],
            'detail_content.*.lead' => ['sometimes', 'string', 'max:3000'],
            'detail_content.*.intro' => ['sometimes', 'string', 'max:5000'],
            'detail_content.*.audience' => ['sometimes', 'string', 'max:1500'],
            'detail_content.*.challengeTitle' => ['sometimes', 'string', 'max:180'],
            'detail_content.*.challengeIntro' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.challenges' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.principles' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.architecture' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.capabilities' => ['sometimes', 'array', 'max:30'],
            'detail_content.*.scenarios' => ['sometimes', 'array', 'max:30'],
            'detail_content.*.process' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.measures' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.challenges.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.challenges.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.principles.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.principles.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.architecture.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.architecture.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.capabilities.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.capabilities.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.scenarios.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.scenarios.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.process.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.process.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.measures.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.measures.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.deliverables' => ['sometimes', 'array', 'max:40'],
            'detail_content.*.deliverables.*' => ['required', 'string', 'max:500'],
            'detail_content.*.faqs' => ['sometimes', 'array', 'max:30'],
            'detail_content.*.faqs.*.question' => ['required', 'string', 'max:500'],
            'detail_content.*.faqs.*.answer' => ['required', 'string', 'max:3000'],
            'detail_content.*.related' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.related.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.related.*.href' => ['required', 'string', 'max:500'],
            'detail_content.*.related.*.description' => ['nullable', 'string', 'max:500'],
            'detail_content.*.ctaTitle' => ['sometimes', 'string', 'max:500'],
            'detail_content.*.ctaBody' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.challengeEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.architectureEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.capabilitiesEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.scenariosEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.processEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.deliverablesEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.measuresEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.faqEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.architectureTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.capabilitiesTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.capabilitiesIntro' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.scenariosTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.processTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.deliverablesTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.measuresTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.measuresIntro' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.faqTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.faqIntro' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.relatedTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.relatedBody' => ['sometimes', 'string', 'max:1000'],
            'detail_content.*.ctaButtonLabel' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.footerNote' => ['sometimes', 'string', 'max:500'],
            'page_sections.*.id' => ['required', 'string', 'max:80'],
            'page_sections.*.type' => ['required', 'in:text,list,features,process,faq,stats,image,gallery,quote,cta'],
            'page_sections.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'page_sections.*.title' => ['required', 'string', 'max:180'],
            'page_sections.*.body' => ['nullable', 'string', 'max:5000'],
            'page_sections.*.items' => ['sometimes', 'array', 'max:30'],
            'page_sections.*.items.*' => ['required', 'string', 'max:300'],
            'page_sections.*.image' => ['nullable', 'string', 'max:1000'],
            'page_sections.*.value' => ['nullable', 'string', 'max:80'],
            'page_sections.*.label' => ['nullable', 'string', 'max:180'],
            'page_sections.*.button_label' => ['nullable', 'string', 'max:80'],
            'page_sections.*.button_href' => ['nullable', 'string', 'max:500'],
            'page_sections.*.faq_items' => ['sometimes', 'array', 'max:30'],
            'page_sections.*.faq_items.*.question' => ['required', 'string', 'max:500'],
            'page_sections.*.faq_items.*.answer' => ['required', 'string', 'max:3000'],
            'outcomes.*'=>['required','string','max:180'],'icon'=>['nullable','string','max:12'],'enabled'=>['sometimes','boolean']
        ]);
        $items=$this->solutionItems();
        if(collect($items)->contains(fn(array $item): bool => $item['slug']===$validated['slug'])) return response()->json(['message'=>'این شناسه قبلاً استفاده شده است.'],422);
        $validated['id']=$validated['slug']; $validated['icon']=$validated['icon'] ?? '◈';
        $validated['enabled']=$validated['enabled'] ?? true; $validated['sort_order']=count($items)+1;
        $items[]=$validated; $this->saveSolutionItems($items,$request);
        return response()->json(['message'=>'راهکار ایجاد شد.','data'=>$validated],201);
    }

    public function updateSolution(Request $request,string $solution): JsonResponse
    {
        $validated=$request->validate([
            'slug'=>['sometimes','alpha_dash','max:100'],'title'=>['sometimes','string','max:160'],
            'english_title'=>['sometimes','nullable','string','max:120'],'title_en'=>['sometimes','nullable','string','max:160'],'lead_en'=>['sometimes','nullable','string','max:300'],'description_en'=>['sometimes','nullable','string','max:1500'],'services_en'=>['sometimes','array','max:20'],'services_en.*'=>['string','max:180'],'outcomes_en'=>['sometimes','array','max:12'],'outcomes_en.*'=>['string','max:180'],'page_sections_en'=>['sometimes','array','max:20'],'lead'=>['sometimes','string','max:3000'],
            'description'=>['sometimes','string','max:5000'],'seo_title'=>['sometimes','nullable','string','max:160'],'seo_description'=>['sometimes','nullable','string','max:320'],'services'=>['sometimes','array','max:20'],
            'services.*'=>['required','string','max:180'],'outcomes'=>['sometimes','array','max:12'],
            'page_sections' => ['sometimes', 'array', 'max:20'],
            'page_sections_en' => ['sometimes', 'array', 'max:20'],
            'page_sections_en.*.id' => ['required', 'string', 'max:80'],
            'page_sections_en.*.type' => ['required', 'in:text,list,features,process,faq,stats,image,gallery,quote,cta'],
            'page_sections_en.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'page_sections_en.*.title' => ['required', 'string', 'max:180'],
            'page_sections_en.*.body' => ['nullable', 'string', 'max:5000'],
            'page_sections_en.*.items' => ['sometimes', 'array', 'max:30'],
            'page_sections_en.*.items.*' => ['required', 'string', 'max:300'],
            'page_sections_en.*.image' => ['nullable', 'string', 'max:1000'],
            'page_sections_en.*.value' => ['nullable', 'string', 'max:80'],
            'page_sections_en.*.label' => ['nullable', 'string', 'max:180'],
            'page_sections_en.*.button_label' => ['nullable', 'string', 'max:80'],
            'page_sections_en.*.button_href' => ['nullable', 'string', 'max:500'],
            'page_sections_en.*.faq_items' => ['sometimes', 'array', 'max:30'],
            'page_sections_en.*.faq_items.*.question' => ['required', 'string', 'max:500'],
            'page_sections_en.*.faq_items.*.answer' => ['required', 'string', 'max:3000'],
            'detail_content' => ['sometimes', 'array'],
            'detail_content.fa' => ['sometimes', 'array'],
            'detail_content.en' => ['sometimes', 'array'],
            'detail_content.*.number' => ['sometimes', 'string', 'max:8'],
            'detail_content.*.code' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.title' => ['sometimes', 'string', 'max:180'],
            'detail_content.*.lead' => ['sometimes', 'string', 'max:3000'],
            'detail_content.*.intro' => ['sometimes', 'string', 'max:5000'],
            'detail_content.*.audience' => ['sometimes', 'string', 'max:1500'],
            'detail_content.*.challengeTitle' => ['sometimes', 'string', 'max:180'],
            'detail_content.*.challengeIntro' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.challenges' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.principles' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.architecture' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.capabilities' => ['sometimes', 'array', 'max:30'],
            'detail_content.*.scenarios' => ['sometimes', 'array', 'max:30'],
            'detail_content.*.process' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.measures' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.challenges.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.challenges.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.principles.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.principles.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.architecture.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.architecture.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.capabilities.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.capabilities.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.scenarios.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.scenarios.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.process.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.process.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.measures.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.measures.*.body' => ['required', 'string', 'max:3000'],
            'detail_content.*.deliverables' => ['sometimes', 'array', 'max:40'],
            'detail_content.*.deliverables.*' => ['required', 'string', 'max:500'],
            'detail_content.*.faqs' => ['sometimes', 'array', 'max:30'],
            'detail_content.*.faqs.*.question' => ['required', 'string', 'max:500'],
            'detail_content.*.faqs.*.answer' => ['required', 'string', 'max:3000'],
            'detail_content.*.related' => ['sometimes', 'array', 'max:20'],
            'detail_content.*.related.*.title' => ['required', 'string', 'max:180'],
            'detail_content.*.related.*.href' => ['required', 'string', 'max:500'],
            'detail_content.*.related.*.description' => ['nullable', 'string', 'max:500'],
            'detail_content.*.ctaTitle' => ['sometimes', 'string', 'max:500'],
            'detail_content.*.ctaBody' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.challengeEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.architectureEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.capabilitiesEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.scenariosEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.processEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.deliverablesEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.measuresEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.faqEyebrow' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.architectureTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.capabilitiesTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.capabilitiesIntro' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.scenariosTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.processTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.deliverablesTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.measuresTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.measuresIntro' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.faqTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.faqIntro' => ['sometimes', 'string', 'max:2000'],
            'detail_content.*.relatedTitle' => ['sometimes', 'string', 'max:300'],
            'detail_content.*.relatedBody' => ['sometimes', 'string', 'max:1000'],
            'detail_content.*.ctaButtonLabel' => ['sometimes', 'string', 'max:120'],
            'detail_content.*.footerNote' => ['sometimes', 'string', 'max:500'],
            'page_sections.*.id' => ['required', 'string', 'max:80'],
            'page_sections.*.type' => ['required', 'in:text,list,features,process,faq,stats,image,gallery,quote,cta'],
            'page_sections.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'page_sections.*.title' => ['required', 'string', 'max:180'],
            'page_sections.*.body' => ['nullable', 'string', 'max:5000'],
            'page_sections.*.items' => ['sometimes', 'array', 'max:30'],
            'page_sections.*.items.*' => ['required', 'string', 'max:300'],
            'page_sections.*.image' => ['nullable', 'string', 'max:1000'],
            'page_sections.*.value' => ['nullable', 'string', 'max:80'],
            'page_sections.*.label' => ['nullable', 'string', 'max:180'],
            'page_sections.*.button_label' => ['nullable', 'string', 'max:80'],
            'page_sections.*.button_href' => ['nullable', 'string', 'max:500'],
            'page_sections.*.faq_items' => ['sometimes', 'array', 'max:30'],
            'page_sections.*.faq_items.*.question' => ['required', 'string', 'max:500'],
            'page_sections.*.faq_items.*.answer' => ['required', 'string', 'max:3000'],
            'outcomes.*'=>['required','string','max:180'],'icon'=>['sometimes','string','max:12'],
            'enabled'=>['sometimes','boolean'],'sort_order'=>['sometimes','integer','min:0','max:999']
        ]);
        $items=$this->solutionItems();
        $index=collect($items)->search(fn(array $item): bool => $item['id']===$solution || $item['slug']===$solution);
        if($index===false) return response()->json(['message'=>'راهکار پیدا نشد.'],404);
        $items[$index]=array_merge($items[$index],$validated);
        $items[$index]['id']=$items[$index]['slug'];
        foreach($items as $i=>$item) if($i!==$index && $item['slug']===$items[$index]['slug']) return response()->json(['message'=>'این شناسه قبلاً استفاده شده است.'],422);
        $this->saveSolutionItems($items,$request);
        return response()->json(['message'=>'راهکار به‌روزرسانی شد.','data'=>$items[$index]]);
    }

    public function destroySolution(Request $request,string $solution): JsonResponse
    {
        $items=$this->solutionItems();
        $filtered=array_values(array_filter($items,fn(array $item): bool => $item['id']!==$solution && $item['slug']!==$solution));
        if(count($filtered)===count($items)) return response()->json(['message'=>'راهکار پیدا نشد.'],404);
        foreach($filtered as $index=>&$item) $item['sort_order']=$index+1;
        unset($item); $this->saveSolutionItems($filtered,$request);
        return response()->json(['message'=>'راهکار حذف شد.']);
    }

}
