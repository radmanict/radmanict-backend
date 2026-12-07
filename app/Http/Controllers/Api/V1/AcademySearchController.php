<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ElasticsearchSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademySearchController extends Controller
{
    public function __invoke(Request $request, ElasticsearchSearch $search): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $query = strtr($validated['q'], [
            'ي' => 'ی', 'ى' => 'ی', 'ئ' => 'ی', 'ك' => 'ک',
            'ۀ' => 'ه', 'ة' => 'ه', 'ؤ' => 'و', 'أ' => 'ا', 'إ' => 'ا',
            "\u{200c}" => ' ', "\u{0640}" => '',
        ]);
        $query = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $query) ?? $query;
        $query = mb_strtolower($query, 'UTF-8');
        $query = trim(preg_replace('/\s+/u', ' ', $query));

        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        try {
            $index = config('search.elasticsearch.academy_index');
            $search->ensureIndex($index);
            return response()->json(['data' => $search->search($query, 8, $index)]);
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json([
                'message' => 'سرویس جستجوی آکادمی موقتاً در دسترس نیست.',
                'data' => [],
            ], 503);
        }
    }
}
