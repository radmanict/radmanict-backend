<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class PageManagementController extends Controller
{
    private const BLOCK_TYPES = 'hero,rich_text,text_image,image,gallery,slider,feature_grid,stats,testimonials,faq,quote,cta,video,spacer,logo_cloud,process,team,pricing,comparison,downloads,contact,audio';


    public function uploadMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kind' => ['required', Rule::in(['image', 'video', 'audio'])],
        ]);

        $kind = $validated['kind'];
        $file = $request->file('file');

        if (!$file) {
            $postMax = trim((string) ini_get('post_max_size'));
            $postMaxBytes = 0;
            if (preg_match('/^([0-9.]+)\\s*([KMG])?$/i', $postMax, $matches)) {
                $postMaxBytes = (int) ((float) $matches[1] * match (strtoupper($matches[2] ?? '')) {
                    'G' => 1024 ** 3,
                    'M' => 1024 ** 2,
                    'K' => 1024,
                    default => 1,
                });
            }
            $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
            if ($postMaxBytes > 0 && $contentLength > $postMaxBytes) {
                return response()->json([
                    'message' => 'حجم درخواست از محدودیت post_max_size در PHP بیشتر است. مقدار post_max_size را افزایش دهید.',
                ], 413);
            }

            return response()->json([
                'message' => 'فایلی به سرور نرسیده است. تنظیمات upload_max_filesize و post_max_size در PHP و انتخاب فایل را بررسی کنید.',
            ], 422);
        }

        if (!$file->isValid()) {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE => 'حجم فایل از upload_max_filesize در PHP بیشتر است.',
                UPLOAD_ERR_FORM_SIZE => 'حجم فایل از محدودیت فرم بیشتر است.',
                UPLOAD_ERR_PARTIAL => 'بارگذاری فایل ناقص انجام شده است؛ دوباره تلاش کنید.',
                UPLOAD_ERR_NO_FILE => 'هیچ فایلی انتخاب نشده است.',
                UPLOAD_ERR_NO_TMP_DIR => 'پوشه موقت بارگذاری در PHP تنظیم نشده است.',
                UPLOAD_ERR_CANT_WRITE => 'ذخیره فایل موقت روی دیسک انجام نشد.',
                UPLOAD_ERR_EXTENSION => 'یک افزونه PHP مانع بارگذاری فایل شده است.',
            ];

            return response()->json([
                'message' => $uploadErrors[$file->getError()] ?? 'فایل به‌درستی دریافت نشد.',
            ], 422);
        }

        $mimes = [
            'image' => 'mimes:jpg,jpeg,png,webp,gif,avif',
            'video' => 'mimes:mp4,webm,mov,m4v',
            'audio' => 'mimes:mp3,wav,ogg,m4a,aac',
        ];
        $maxKb = ['image' => 10240, 'video' => 204800, 'audio' => 51200][$kind];

        $request->validate([
            'file' => ['required', 'file', $mimes[$kind], 'max:' . $maxKb],
        ], [
            'file.required' => 'فایلی برای بارگذاری انتخاب نشده است.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.mimes' => 'فرمت فایل انتخاب‌شده پشتیبانی نمی‌شود.',
            'file.max' => 'حجم فایل از محدودیت مجاز بیشتر است.',
        ]);

        try {
            $path = Storage::disk('public')->putFile('pages/' . $kind, $file);
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json([
                'message' => 'ذخیره فایل روی سرور انجام نشد. مجوز نوشتن پوشه storage را بررسی کنید.',
            ], 500);
        }

        if (!$path) {
            return response()->json(['message' => 'ذخیره فایل انجام نشد. مجوز نوشتن پوشه storage را بررسی کنید.'], 500);
        }

        return response()->json([
            'message' => 'فایل با موفقیت بارگذاری شد.',
            'data' => [
                'url' => '/api/v1/media/pages/' . $kind . '/' . rawurlencode(basename($path)),
                'path' => $path,
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'name' => $file->getClientOriginalName(),
            ],
        ], 201);
    }

    public function publicMedia(string $kind, string $filename)
    {
        abort_unless(in_array($kind, ['image', 'video', 'audio'], true), 404);
        abort_if($filename === '' || basename($filename) !== $filename || !preg_match('/\\A[a-zA-Z0-9._-]+\\z/', $filename), 404);

        $path = 'pages/' . $kind . '/' . $filename;
        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404, 'رسانه موردنظر پیدا نشد.');

        $mime = $disk->mimeType($path) ?: 'application/octet-stream';
        return $disk->response($path, $filename, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function index(): JsonResponse
    {
        $pages = Page::query()->orderByDesc('updated_at')->get();
        return response()->json(['data' => $pages]);
    }

    public function adminShow(string $slug): JsonResponse
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();
        return response()->json(['data' => $page]);
    }

    public function publicShow(Request $request, string $slug): JsonResponse
    {
        $query = Page::query()->where('slug', $slug)->where('status', 'published');
        if ($request->filled('site')) {
            $query->where('site', $request->query('site'));
        }
        $page = $query->firstOrFail();
        $page->blocks = array_values(array_filter($page->blocks ?? [], static fn (array $block): bool => (bool) ($block['enabled'] ?? true)));
        return response()->json(['data' => $page]);
    }

    private function rules(bool $creating, ?int $ignoreId = null): array
    {
        return [
            'slug' => [$creating ? 'required' : 'sometimes', 'alpha_dash', 'max:120', 'not_in:new', Rule::unique('pages', 'slug')->ignore($ignoreId)],
            'site' => [$creating ? 'required' : 'sometimes', Rule::in(['main', 'blog', 'academy'])],
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:180'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:180'],
            'excerpt' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'excerpt_en' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'blocks' => ['sometimes', 'array', 'max:60'],
            'blocks.*.id' => ['required', 'string', 'max:80'],
            'blocks.*.type' => ['required', Rule::in(explode(',', self::BLOCK_TYPES))],
            'blocks.*.enabled' => ['sometimes', 'boolean'],
            'blocks.*.data' => ['sometimes', 'array'],
            'seo_title' => ['sometimes', 'nullable', 'string', 'max:180'],
            'seo_description' => ['sometimes', 'nullable', 'string', 'max:320'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules(true));
        $validated['status'] = $validated['status'] ?? 'draft';
        $validated['blocks'] = array_values($validated['blocks'] ?? []);
        $validated['published_at'] = $validated['status'] === 'published' ? now() : null;
        $validated['updated_by'] = $request->user()->id;
        $page = Page::query()->create($validated);
        return response()->json(['message' => 'صفحه جدید ایجاد شد.', 'data' => $page], 201);
    }

    public function update(Request $request, string $slug): JsonResponse
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();
        $validated = $request->validate($this->rules(false, $page->id));
        if (array_key_exists('blocks', $validated)) $validated['blocks'] = array_values($validated['blocks']);
        if (($validated['status'] ?? $page->status) === 'published' && $page->status !== 'published') {
            $validated['published_at'] = now();
        }
        if (($validated['status'] ?? $page->status) === 'draft') {
            $validated['published_at'] = null;
        }
        $validated['updated_by'] = $request->user()->id;
        $page->update($validated);
        return response()->json(['message' => 'صفحه ذخیره شد.', 'data' => $page->fresh()]);
    }

    public function destroy(string $slug): JsonResponse
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();
        $page->delete();
        return response()->json(['message' => 'صفحه حذف شد.']);
    }
}
