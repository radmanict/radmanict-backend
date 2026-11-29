<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use App\Jobs\ReindexSiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
                ['type' => 'link', 'label' => 'راهکارهای سازمانی', 'href' => '/solutions'],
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
            $legacyCategory = in_array($href, ['/services', '/academy'], true);
            $type = $item['type'] ?? ($legacyCategory || ! empty($item['children']) ? 'category' : 'link');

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
}
