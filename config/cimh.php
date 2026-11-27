<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | CIMH High-Performance Table Architecture
    |--------------------------------------------------------------------------
    |
    | Tunables for the reusable list architecture (see app/Services/CimhTableList.php
    | and resources/js/composables/tables/). The same endpoint/response contract is
    | used for tiny master tables (local mode) and for large historical datasets
    | (server mode with cursor/chunked loading) - see plan/CIMHHighPerform.pdf.
    |
    */

    'table' => [

        // When the complete filtered result set fits within this many records the
        // API returns everything (lightweight columns) and the browser performs
        // search/sort/pagination locally with zero extra requests. Above it the
        // API returns server-mode chunks driven by a cursor.
        'local_mode_max_records' => (int) env('TABLE_LOCAL_MODE_MAX', 500),

        // Default first-chunk / page size for server-mode tables.
        'chunk_size' => (int) env('TABLE_CHUNK_SIZE', 500),

        // Hard cap so "All" never translates into an unbounded SQL LIMIT.
        'max_chunk_size' => (int) env('TABLE_MAX_CHUNK_SIZE', 1000),

        // Browser-side search debounce in milliseconds (spec section 21).
        'search_debounce_ms' => (int) env('TABLE_SEARCH_DEBOUNCE_MS', 300),

        // Minimum search term length. Shorter terms are ignored server-side so
        // overly broad LIKE '%xy%' scans on large datasets are never executed.
        // The frontend applies the same rule before issuing requests.
        'min_search_chars' => (int) env('TABLE_MIN_SEARCH_CHARS', 3),

        // Prefetch the next chunk when the scroll sentinel reaches this fraction
        // of the currently loaded buffer (spec sections 14 / 16).
        'prefetch_threshold' => (float) env('TABLE_PREFETCH_THRESHOLD', 0.75),

    ],

];
