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
            'file' => ['required', 'file'],
        ]);

        $kind = $validated['kind'];
        $mimes = [
            'image' => 'mimes:jpg,jpeg,png,webp,gif,avif,svg',
            'video' => 'mimes:mp4,webm,mov,m4v',
            'audio' => 'mimes:mp3,wav,ogg,m4a,aac',
        ];
        $maxKb = ['image' => 10240, 'video' => 204800, 'audio' => 51200][$kind];\n        validator($request->all(), ['file' => [$mimes[$kind], 'max:' . $maxKb]])->validate();

        $file = $request->file('file');
        $path = Storage::disk('public')->putFile('pages/' . $kind, $file);
        if (!$path) {
            return response()->json(['message' => 'ذخیره فایل انجام نشد.'], 500);
        }

        return response()->json([
            'message' => 'فایل با موفقیت بارگذاری شد.',
            'data' => [
                'url' => Storage::disk('public')->url($path),
                'path' => $path,
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'name' => $file->getClientOriginalName(),
            ],
        ], 201);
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
