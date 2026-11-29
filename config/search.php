<?php

return [
    'elasticsearch' => [
        'url' => env('ELASTICSEARCH_URL', 'http://127.0.0.1:9200'),
        'username' => env('ELASTICSEARCH_USERNAME'),
        'password' => env('ELASTICSEARCH_PASSWORD'),
        'index' => env('ELASTICSEARCH_INDEX', 'radmanict_content_v1'),
    ],
];
