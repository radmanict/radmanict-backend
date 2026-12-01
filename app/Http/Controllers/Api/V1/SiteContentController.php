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
        'header' => [
            'brand_name' => 'RADMAN',
            'brand_subtitle' => 'ICT SOLUTIONS',
            'logo' => '/brand/radman-mark.svg',
            'menu' => [
                ['type' => 'link', 'label' => 'صفحه اصلی', 'href' => '/'],
                ['type' => 'category', 'label' => 'خدمات', 'href' => '/services', 'children' => []],
                ['type' => 'category', 'label' => 'راهکارهای سازمانی', 'href' => '/solutions', 'children' => [\n                    ['type' => 'link', 'label' => 'شهرداری‌ها و سازمان‌های عمومی', 'href' => '/solutions/public-sector'],\n                    ['type' => 'link', 'label' => 'شرکت‌ها و کسب‌وکارها', 'href' => '/solutions/enterprise'],\n                    ['type' => 'link', 'label' => 'مراکز آموزشی و درمانی', 'href' => '/solutions/education-health'],\n                    ['type' => 'link', 'label' => 'پروژه‌های زیرساختی', 'href' => '/solutions/infrastructure-projects'],\n                ]],
                ['type' => 'link', 'label' => 'درباره رادمان', 'href' => '/about'],
                ['type' => 'category', 'label' => 'آموزش و آکادمی', 'href' => '/academy', 'children' => []],
                ['type' => 'link', 'label' => 'وبلاگ', 'href' => '/blog'],
                ['type' => 'link', 'label' => 'ارتباط با ما', 'href' => '/#contact'],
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
            $content[$key] = array_replace_recursive($defaults, $stored[$key] ?? []);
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

        foreach (['header', 'hero', 'menu_trash'] as $key) {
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

            if ($key === 'hero') {
                foreach (['feature_cards', 'callout_cards'] as $cardsKey) {
                    if (array_key_exists($cardsKey, $validated[$key])) {
                        $merged[$cardsKey] = $validated[$key][$cardsKey];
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
        ['id' => 'network-infrastructure', 'slug' => 'network-infrastructure', 'title' => 'زیرساخت و شبکه', 'english_title' => 'NETWORK & INFRASTRUCTURE', 'description' => 'طراحی و اجرای شبکه‌های LAN/WAN، ساختار کابل‌کشی، تجهیزات اکتیو و پسیو، سرورها و ذخیره‌سازی سازمانی.', 'icon' => '⌘', 'enabled' => true, 'sort_order' => 1],
        ['id' => 'information-security', 'slug' => 'information-security', 'title' => 'امنیت اطلاعات', 'english_title' => 'INFORMATION SECURITY', 'description' => 'ارزیابی ریسک، سخت‌سازی زیرساخت، کنترل دسترسی، پشتیبان‌گیری و حفاظت از داده.', 'icon' => '◉', 'enabled' => true, 'sort_order' => 2],
        ['id' => 'cctv-surveillance', 'slug' => 'cctv-surveillance', 'title' => 'دوربین مداربسته و نظارت تصویری', 'english_title' => 'CCTV & SURVEILLANCE', 'description' => 'طراحی، نصب و پشتیبانی سامانه‌های نظارت تصویری، ضبط تصاویر و کنترل تردد.', 'icon' => '◉', 'enabled' => true, 'sort_order' => 3],
        ['id' => 'web-software', 'slug' => 'web-software', 'title' => 'طراحی وب و توسعه نرم‌افزار', 'english_title' => 'WEB & SOFTWARE', 'description' => 'طراحی وب‌سایت‌های اختصاصی، پرتال‌های سازمانی و سامانه‌های تحت وب.', 'icon' => '⌘', 'enabled' => true, 'sort_order' => 4],
        ['id' => 'it-support', 'slug' => 'it-support', 'title' => 'پشتیبانی و مدیریت خدمات IT', 'english_title' => 'IT SUPPORT', 'description' => 'پایش، نگهداری، عیب‌یابی و بهینه‌سازی تجهیزات و سرویس‌های فناوری اطلاعات.', 'icon' => '↗', 'enabled' => true, 'sort_order' => 5],
        ['id' => 'organizational-solutions', 'slug' => 'organizational-solutions', 'title' => 'مشاوره و راهکارهای سازمانی', 'english_title' => 'ORGANIZATIONAL SOLUTIONS', 'description' => 'شناخت نیاز، تدوین نقشه راه فناوری، مستندسازی و انتخاب راهکار متناسب با اهداف سازمان.', 'icon' => '✧', 'enabled' => true, 'sort_order' => 6],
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

    public function publicServices(): JsonResponse
    {
        $items = array_values(array_filter($this->serviceItems(), fn (array $item): bool => (bool) ($item['enabled'] ?? true)));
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
            'description' => ['required', 'string', 'max:1000'],
            'lead' => ['nullable', 'string', 'max:300'], 'content' => ['nullable', 'string', 'max:3000'],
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
            'description' => ['sometimes', 'string', 'max:1000'],
            'lead' => ['sometimes', 'nullable', 'string', 'max:300'], 'content' => ['sometimes', 'nullable', 'string', 'max:3000'],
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

    public function publicSolutions(): JsonResponse
    {
        $items = array_values(array_filter($this->solutionItems(), fn(array $item): bool => (bool)($item['enabled'] ?? true)));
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
            'english_title'=>['nullable','string','max:120'],'lead'=>['required','string','max:300'],
            'description'=>['required','string','max:1500'],'services'=>['required','array','max:20'],
            'services.*'=>['required','string','max:180'],'outcomes'=>['required','array','max:12'],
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
            'english_title'=>['sometimes','nullable','string','max:120'],'lead'=>['sometimes','string','max:300'],
            'description'=>['sometimes','string','max:1500'],'services'=>['sometimes','array','max:20'],
            'services.*'=>['required','string','max:180'],'outcomes'=>['sometimes','array','max:12'],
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
