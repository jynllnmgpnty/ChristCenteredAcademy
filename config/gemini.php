<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Gemini AI Configuration
    |--------------------------------------------------------------------------
    |
    | Used as the NLP fallback layer in the CCA chatbot when the rule-based
    | engine's confidence score falls below the threshold.
    |
    */

    'api_key'   => env('GEMINI_API_KEY', ''),
    'model'     => env('GEMINI_MODEL', 'gemini-3.5-flash'),
    'fallback_models' => array_filter(array_map('trim', explode(',', env('GEMINI_FALLBACK_MODELS', 'gemini-3.5-flash-lite,gemini-flash-lite-latest')))),
    'enabled'   => env('GEMINI_CHATBOT_ENABLED', true),

    // Rule score must be BELOW this value to trigger Gemini fallback
    // Score >= threshold → rule response used (fast, free, no API call)
    // Score <  threshold → Gemini is called for richer NLP understanding
    'rule_threshold' => (int) env('GEMINI_RULE_THRESHOLD', 3),

    // Gemini API base URL
    'base_url'  => 'https://generativelanguage.googleapis.com/v1beta/models',

    // Max tokens for chatbot responses (keeps replies concise)
    'max_output_tokens' => (int) env('GEMINI_MAX_OUTPUT_TOKENS', 800),

    // Temperature: 0.2 = more factual, less creative (good for FAQ bots)
    'temperature' => (float) env('GEMINI_TEMPERATURE', 0.25),

    // HTTP timeout in seconds per model call
    'timeout' => (int) env('GEMINI_TIMEOUT', 5),

    // Whether deterministic rule replies should be synchronously rephrased via Gemini
    'rephrase_rules' => env('GEMINI_REPHRASE_RULES', false),

];
