<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ElasticsearchSearch
{
    private function client()
    {
        $url = rtrim((string) config('search.elasticsearch.url'), '/');
        $request = Http::acceptJson()->contentType('application/json')->timeout(3);

        $username = config('search.elasticsearch.username');
        $password = config('search.elasticsearch.password');
        if ($username) {
            $request = $request->withBasicAuth($username, (string) $password);
        }

        return [$request, $url];
    }

    public function available(): bool
    {
        try {
            [$request, $url] = $this->client();
            return $request->get($url)->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function ensureIndex(?string $index = null): void
    {
        [$request, $url] = $this->client();
        $index = $index ?: config('search.elasticsearch.index');

        if ($request->head($url.'/'.$index)->successful()) {
            return;
        }

        $response = $request->put($url.'/'.$index, [
            'settings' => [
                'analysis' => [
                    'char_filter' => [
                        'persian_char_map' => [
                            'type' => 'mapping',
                            'mappings' => ["ي=>ی", "ى=>ی", "ك=>ک", "ۀ=>ه", "ة=>ه", "ؤ=>و", "أ=>ا", "إ=>ا"],
                        ],
                    ],
                    'analyzer' => [
                        'persian_search' => [
                            'type' => 'custom',
                            'char_filter' => ['persian_char_map'],
                            'tokenizer' => 'standard',
                            'filter' => ['lowercase'],
                        ],
                    ],
                ],
            ],
            'mappings' => [
                'properties' => [
                    'title' => ['type' => 'text', 'analyzer' => 'persian_search'],
                    'excerpt' => ['type' => 'text', 'analyzer' => 'persian_search'],
                    'body' => ['type' => 'text', 'analyzer' => 'persian_search'],
                    'category' => ['type' => 'keyword'],
                    'type' => ['type' => 'keyword'],
                    'url' => ['type' => 'keyword'],
                    'updated_at' => ['type' => 'date'],
                ],
            ],
        ]);

        if (!$response->successful() && $response->status() !== 400) {
            throw new RuntimeException('Unable to create Elasticsearch index: '.$response->body());
        }
    }

    public function replaceDocuments(array $documents, ?string $targetIndex = null): int
    {
        [$request, $url] = $this->client();
        $index = $targetIndex ?: config('search.elasticsearch.index');
        $request->delete($url.'/'.$index);
        $this->ensureIndex($index);
        [$request, $url] = $this->client();
        $body = '';

        foreach ($documents as $document) {
            $id = sha1(($document['type'] ?? '').'|'.($document['url'] ?? '').'|'.($document['title'] ?? ''));
            $body .= json_encode(['index' => ['_index' => $index, '_id' => $id]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
            $body .= json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
        }

        if ($body !== '') {
            $response = $request->withBody($body, 'application/x-ndjson')->post($url.'/_bulk');
            if (!$response->successful() || ($response->json('errors') ?? false)) {
                throw new RuntimeException('Elasticsearch bulk indexing failed: '.$response->body());
            }
        }

        return count($documents);
    }

    public function search(string $query, int $limit = 8, ?string $targetIndex = null, ?string $typeFilter = null): array
    {
        [$request, $url] = $this->client();
        $index = $targetIndex ?: config('search.elasticsearch.index');
        $response = $request->post($url.'/'.$index.'/_search', [
            'size' => $limit,
            '_source' => ['title', 'excerpt', 'category', 'type', 'url'],
            'query' => [
                'bool' => [
                    'should' => [
                        ['multi_match' => ['query' => $query, 'fields' => ['title^5', 'excerpt^3', 'body'], 'type' => 'best_fields', 'fuzziness' => 'AUTO']],
                        ['multi_match' => ['query' => $query, 'fields' => ['title^5', 'excerpt^3', 'body'], 'type' => 'bool_prefix']],
                    ],
                    'minimum_should_match' => 1,
                    'filter' => $typeFilter ? [['term' => ['type' => $typeFilter]]] : [],
                ],
            ],
            'highlight' => ['fields' => ['title' => new \stdClass(), 'excerpt' => new \stdClass()]],
        ]);

        if (!$response->successful()) {
            throw new RuntimeException('Elasticsearch search failed: '.$response->body());
        }

        return collect($response->json('hits.hits', []))->map(function (array $hit): array {
            $source = $hit['_source'] ?? [];
            return [
                'title' => $source['title'] ?? '',
                'excerpt' => $source['excerpt'] ?? '',
                'category' => $source['category'] ?? 'سایت',
                'type' => $source['type'] ?? 'page',
                'url' => $source['url'] ?? '/',
                'score' => $hit['_score'] ?? 0,
            ];
        })->all();
    }
}
