<?php

namespace App\\Http\\Controllers\\Api\\V1;

use App\\Http\\Controllers\\Controller;
use App\\Services\\ElasticsearchSearch;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, ElasticsearchSearch $search): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $query = trim(preg_replace('/\\s+/u', ' ', $validated['q']));
        $query = strtr($query, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک']);

        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        try {
            return response()->json(['data' => $search->search($query, 8)]);
        } catch (\\Throwable $exception) {
            report($exception);
            return response()->json([
                'message' => 'سرویس جستجو موقتاً در دسترس نیست.',
                'data' => [],
            ], 503);
        }
    }
}
