<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteContentController extends Controller
{
    private const DEFAULTS = [
        'header' => [
            'brand_name' => 'RADMAN',
            'brand_subtitle' => 'ICT SOLUTIONS',
            'logo' => '/brand/radman-mark.svg',
            'menu' => [
                ['label' => 'صفحه اصلی', 'href' => '/'],
                ['label' => 'خدمات', 'href' => '/services'],
                ['label' => 'راهکارهای سازمانی', 'href' => '/solutions'],
                ['label' => 'درباره رادمان', 'href' => '/about'],
                ['label' => 'آموزش و آکادمی', 'href' => '/academy'],
                ['label' => 'وبلاگ', 'href' => '/blog'],
                ['label' => 'ارتباط با ما', 'href' => '/#contact'],
            ],
        ],
        'hero' => [
            'eyebrow' => 'راهکارهای دیجیتال برای فردا',
            'title_line1' => 'فناوری را',
            'title_highlight' => 'متفاوت تجربه کنید.',
            'description' => 'از ایده تا اجرا؛ تجربه‌های دیجیتال می‌سازیم، داده‌ها را به بینش تبدیل می‌کنیم و مسیر یادگیری را هموار می‌کنیم.',
            'primary_label' => 'شروع همکاری',
            'primary_href' => '/services',
            'secondary_label' => 'درباره رادمان',
            'secondary_href' => '#about',
        ],
    ];

    public function show(): JsonResponse
    {
        $stored = SiteContent::query()->whereIn('key', array_keys(self::DEFAULTS))->get()->mapWithKeys(
            fn (SiteContent $item): array => [$item->key => $item->content],
        )->all();
        $content = [];

        foreach (self::DEFAULTS as $key => $defaults) {
            $content[$key] = array_replace_recursive($defaults, $stored[$key] ?? []);
        }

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
            'header.menu.*.label' => ['required', 'string', 'max:60'],
            'header.menu.*.href' => ['required', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:)/'],
            'hero' => ['sometimes', 'array'],
            'hero.eyebrow' => ['sometimes', 'string', 'max:120'],
            'hero.title_line1' => ['sometimes', 'string', 'max:120'],
            'hero.title_highlight' => ['sometimes', 'string', 'max:120'],
            'hero.description' => ['sometimes', 'string', 'max:1000'],
            'hero.primary_label' => ['sometimes', 'string', 'max:60'],
            'hero.primary_href' => ['sometimes', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:|#)/'],
            'hero.secondary_label' => ['sometimes', 'string', 'max:60'],
            'hero.secondary_href' => ['sometimes', 'string', 'max:500', 'regex:/^(\\/(?!\\/)|https:\\/\\/|mailto:|tel:|#)/'],
        ]);

        foreach (['header', 'hero'] as $key) {
            if (! array_key_exists($key, $validated)) {
                continue;
            }

            $current = SiteContent::query()->where('key', $key)->first()?->content ?? self::DEFAULTS[$key];
            $merged = array_replace_recursive(self::DEFAULTS[$key], $current, $validated[$key]);

            if ($key === 'header' && array_key_exists('menu', $validated[$key])) {
                $merged['menu'] = $validated[$key]['menu'];
            }

            SiteContent::query()->updateOrCreate(
                ['key' => $key],
                ['content' => $merged, 'updated_by' => $request->user()->id],
            );
        }

        return response()->json([
            'message' => 'محتوای وب‌سایت با موفقیت ذخیره شد.',
            'data' => $this->show()->getData(true)['data'],
        ]);
    }
}
