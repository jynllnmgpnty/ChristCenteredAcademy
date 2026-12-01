<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Room Expansion & Facility Optimization Analytics Configuration
    |--------------------------------------------------------------------------
    |
    | Central configuration for physical facilities, financial benchmarks,
    | simulation parameters, and data-driven fallback thresholds.
    |
    */
    'room_expansion' => [
        // Capacity Benchmarks (DepEd Standards & CCA Benchmark)
        'standard_room_capacity' => (int) env('ANALYTICS_STD_ROOM_CAP', 25),
        'kinder_max_capacity'    => (int) env('ANALYTICS_KINDER_MAX_CAP', 25),

        // Default Simulation Controls
        'default_growth_rate'    => (float) env('ANALYTICS_DEFAULT_GROWTH_RATE', 0.08),

        // Financial Investment Benchmarks (Philippine Peso)
        'construction_cost_per_room'   => (float) env('ANALYTICS_CONSTRUCTION_COST_PER_ROOM', 450000),
        'furnishing_cost_per_room'     => (float) env('ANALYTICS_FURNISHING_COST_PER_ROOM', 45000),
        'teacher_annual_opex_per_room' => (float) env('ANALYTICS_TEACHER_ANNUAL_OPEX', 364000),
        'double_shift_capex_estimate'  => (float) env('ANALYTICS_DOUBLE_SHIFT_CAPEX', 15000),

        // Intelligent Data Fallback Controls (0 means any active SIS student data is strictly utilized)
        'census_fallback_threshold'    => (int) env('ANALYTICS_CENSUS_FALLBACK_MIN_STUDENTS', 0),
        'feedback_sample_size'         => (int) env('ANALYTICS_FEEDBACK_SAMPLE_SIZE', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Hybrid Gemini Prescriptive Synthesis
    |--------------------------------------------------------------------------
    |
    | Enriches deterministic prescriptive telemetry with structured Gemini JSON
    | synthesis using strictly anonymized institutional counts (zero PII).
    |
    */
    'prescriptive_ai' => [
        'enabled'           => (bool) env('ANALYTICS_GEMINI_PRESCRIPTIVE', true),
        'cache_ttl_minutes' => (int) env('ANALYTICS_GEMINI_CACHE_TTL', 360),
        'timeout'           => (int) env('ANALYTICS_GEMINI_TIMEOUT', 8),
    ],
];
