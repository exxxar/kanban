<?php

return [
    'key' => env('OPENROUTER_API_KEY'),
    'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
    'model' => env('OPENROUTER_MODEL', 'openai/gpt-4o-mini'),
    'timeout' => env('OPENROUTER_TIMEOUT', 60),
    'max_tokens' => env('OPENROUTER_MAX_TOKENS', 4000),
];
