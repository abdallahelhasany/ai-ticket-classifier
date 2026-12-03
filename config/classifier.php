<?php

return [
    // "local" = deterministic naive-Bayes model stored in the database (the demo default).
    // "http"  = OpenAI-compatible chat endpoint, configured only through the env vars below.
    'driver' => env('CLASSIFIER_DRIVER', 'local'),

    'dimensions' => ['category', 'priority', 'team'],
    'priorities' => ['low', 'normal', 'high', 'urgent'],

    // A ticket is marked "needs review" when a model-decided field falls below its threshold.
    'thresholds' => [
        'category' => 0.60,
        'priority' => 0.45,
        'team' => 0.60,
    ],

    // Laplace/Lidstone smoothing for the term likelihoods.
    'smoothing' => 0.1,

    'learning' => [
        // Weight added to every distinct term of a corrected ticket for the chosen label.
        'weight' => 3,
        'max_terms' => 40,
    ],

    'bulk_limit' => 500,

    'http' => [
        'base_url' => env('CLASSIFIER_HTTP_BASE_URL', 'https://api.openai.com/v1'),
        'api_key' => env('CLASSIFIER_HTTP_API_KEY'),
        'model' => env('CLASSIFIER_HTTP_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('CLASSIFIER_HTTP_TIMEOUT', 20),
    ],
];
