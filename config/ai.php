<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | AI Assistant
    |--------------------------------------------------------------------------
    |
    | The assistant is a fully OFFLINE, in-app assistant. No external AI API is
    | called by the default provider. AI_PROVIDER selects the implementation:
    |
    |   legacy | bigpickle  -> previous offline intent engine (safe default,
    |                          provided for rollback; both names resolve to it)
    |   local               -> new local LLM + RAG implementation via Ollama
    |
    | Additional providers can be added later without touching the controller
    | layer (see app/Providers/AIServiceProvider.php).
    |
    | When enabled=false the whole assistant is disabled (config endpoint says
    | disabled and every AI endpoint rejects the request) while the rest of the
    | application keeps working normally.
    |
    */

    'enabled' => env('AI_ENABLED', true),

    'provider' => env('AI_PROVIDER', 'legacy'),

    'model' => env('AI_MODEL', 'offline-assistant'),

    /*
    |--------------------------------------------------------------------------
    | Version-controlled prompt
    |--------------------------------------------------------------------------
    |
    | Keeping the master prompt in a reviewed file makes prompt changes visible
    | in version control and lets cache keys include the active version.
    |
    */

    'prompt' => [
        'version' => env('AI_PROMPT_VERSION', 'hospital-assistant-v1'),
        'path' => env('AI_PROMPT_PATH', base_path('resources/prompts/hospital-assistant-v1.md')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Request routing and token budgets
    |--------------------------------------------------------------------------
    |
    | General conversation never reaches hospital tools. Only explicit record
    | requests are routed to the authorized read-only tools. Token budgets are
    | intentionally small for the local 2B model.
    |
    */

    'tokens' => [
        'num_ctx' => (int) env('AI_NUM_CTX', 4096),
        'normal' => (int) env('AI_NORMAL_MAX_TOKENS', 256),
        'hospital_knowledge' => (int) env('AI_KNOWLEDGE_MAX_TOKENS', 512),
        'hospital_data' => (int) env('AI_DATA_MAX_TOKENS', 512),
    ],

    'greetings' => [
        'enabled' => (bool) env('AI_GREETINGS_ENABLED', true),
        'aliases' => [
            'hi' => 'hi',
            'hello' => 'hi',
            'hey' => 'hi',
            'yo' => 'hi',
            'good morning' => 'morning',
            'good afternoon' => 'afternoon',
            'good evening' => 'evening',
            'how are you' => 'how_are_you',
        ],
        'responses' => [
            'hi' => ['Hi! How can I help you today?'],
            'morning' => ['Good morning! What can I help you with today?'],
            'afternoon' => ['Good afternoon! How can I help you today?'],
            'evening' => ['Good evening! What can I help you with?'],
            'how_are_you' => ["I'm doing well, thank you. How can I help you?"],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Response caching
    |--------------------------------------------------------------------------
    |
    | Uses Laravel's cache abstraction. Leave AI_CACHE_STORE empty to use the
    | application's default store (database in local use); Redis stays optional.
    |
    */

    'cache' => [
        'enabled' => (bool) env('AI_CACHE_ENABLED', true),
        'store' => env('AI_CACHE_STORE'),
        'data_version' => env('AI_CACHE_DATA_VERSION', '1'),
        'general_ttl_seconds' => (int) env('AI_CACHE_GENERAL_TTL_SECONDS', 86400),
        'knowledge_ttl_seconds' => (int) env('AI_CACHE_KNOWLEDGE_TTL_SECONDS', 21600),
        'lock_wait_seconds' => (int) env('AI_CACHE_LOCK_WAIT_SECONDS', 0),
        'reject_patterns' => [
            "couldn't reach the local AI model",
            'The AI assistant is disabled',
            'something went wrong while preparing',
        ],
        'semantic' => [
            'enabled' => (bool) env('AI_SEMANTIC_CACHE_ENABLED', false),
            'threshold' => (float) env('AI_SEMANTIC_CACHE_THRESHOLD', 0.94),
            'max_entries' => (int) env('AI_SEMANTIC_CACHE_MAX_ENTRIES', 50),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Local model provider (AI_PROVIDER=local)
    |--------------------------------------------------------------------------
    |
    | OpenAI-compatible local inference servers (Ollama, LM Studio). The key, if
    | set, stays server-side and is never sent to the browser.
    |
    */

    'local' => [
        'endpoint' => env('AI_LOCAL_ENDPOINT', 'http://127.0.0.1:11434'),
        'model' => env('AI_LLM_MODEL', 'qwen3:4b'),
        // Request style for the local inference server:
        //   ollama -> Ollama's native /api/chat (honors options.num_gpu at
        //             model load; required on GPUs whose CUDA/PTX cannot run
        //             the model)
        //   openai -> OpenAI-compatible /v1/chat/completions (Ollama, LM Studio)
        'api_style' => env('AI_LOCAL_API_STYLE', 'openai'),
        // Reasoning models such as Qwen3.5 can spend the whole token budget on
        // their thinking trace and return an empty answer. Ollama's native API
        // can disable that; keep it off unless explicitly enabled.
        'think' => (bool) env('AI_LOCAL_THINK', false),
        'api_key' => env('AI_LOCAL_API_KEY', ''),
        'temperature' => (float) env('AI_TEMPERATURE', 0.3),
        'max_tokens' => (int) env('AI_MAX_TOKENS', 800),
        'timeout_seconds' => (int) env('AI_LOCAL_TIMEOUT_SECONDS', 120),
        // Keep the model loaded for this long between requests. Reduces the
        // cold-load churn (and intermittent CUDA/PTX crashes) seen under bursts;
        // use -1 to keep the model loaded permanently (omits keep_alive so
        // Ollama uses its default instead of sending an invalid duration).
        'keep_alive' => env('AI_LOCAL_KEEP_ALIVE', '30m') === '-1' ? null : env('AI_LOCAL_KEEP_ALIVE', '30m'),
        // GPU layers to offload. Omit (null) lets Ollama auto-detect; 0 forces
        // CPU inference for GPUs whose older CUDA/PTX cannot run the model.
        'num_gpu' => env('AI_LOCAL_NUM_GPU') === null || env('AI_LOCAL_NUM_GPU') === '' ? null : (int) env('AI_LOCAL_NUM_GPU'),
    ],

    /*
    |--------------------------------------------------------------------------
    | RAG / knowledge retrieval
    |--------------------------------------------------------------------------
    |
    | When enabled, the local provider injects relevant, ALREADY-AUTHORIZED
    | documents returned by the KnowledgeRetrieverInterface into its context.
    |
    */

    'rag' => [
        'enabled' => (bool) env('AI_RAG_ENABLED', false),
        // Hard cap on retrieved knowledge characters sent to the model per turn.
        'max_context_chars' => (int) env('AI_RAG_MAX_CONTEXT_CHARS', 8000),
        // Top-K chunks combined for one turn (dense search before hybrid RRF).
        'top_k' => (int) env('AI_RAG_TOP_K', 4),
        'score_threshold' => (float) env('AI_RAG_SCORE_THRESHOLD', 0.25),
        // Hybrid RAG: fuse the dense vector leg with the sparse keyword leg.
        'hybrid' => (bool) env('AI_RAG_HYBRID', true),
        // RRF constant (higher = fusion smoother between the two ranked lists).
        'rrf_k' => (int) env('AI_RAG_RRF_K', 60),
        // Sparse keyword leg bounds (never load the whole corpus into memory).
        'sparse_candidate_limit' => (int) env('AI_RAG_SPARSE_CANDIDATE_LIMIT', 200),
        'sparse_result_limit' => (int) env('AI_RAG_SPARSE_RESULT_LIMIT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Embeddings (Ollama, used for RAG)
    |--------------------------------------------------------------------------
    */

    'embedding' => [
        'model' => env('AI_EMBEDDING_MODEL', 'embeddinggemma'),
        // Qdrant collection dimension; must match the embedding model output.
        'dimension' => (int) env('AI_EMBEDDING_DIMENSION', 768),
        // Texts embedded per /api/embed request.
        'batch_size' => (int) env('AI_EMBEDDING_BATCH_SIZE', 8),
    ],

    /*
    |--------------------------------------------------------------------------
    | Qdrant (vector store for the RAG pipeline)
    |--------------------------------------------------------------------------
    |
    | Native local service (no Docker). Only application knowledge documents
    | are stored here - never the live database. Collection is created by the
    | retrieval pipeline with the embedding model's dimension.
    |
    */

    'qdrant' => [
        'url' => env('QDRANT_URL', 'http://127.0.0.1:6333'),
        'collection' => env('QDRANT_COLLECTION', 'application_knowledge'),
        'timeout_seconds' => (int) env('QDRANT_TIMEOUT_SECONDS', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Knowledge documents (indexing pipeline)
    |--------------------------------------------------------------------------
    |
    | Files uploaded for RAG indexing are stored privately, checksum-deduplicated
    | and versioned. Text is chunked, embedded and upserted into Qdrant only
    | through DocumentProcessor (never user-controlled SQL).
    |
    */

    'documents' => [
        'chunk_window' => (int) env('AI_DOC_CHUNK_WINDOW', 1000),
        'chunk_overlap' => (int) env('AI_DOC_CHUNK_OVERLAP', 150),
        'max_size_kb' => (int) env('AI_DOC_MAX_SIZE_KB', 20480),
        'allowed_extensions' => ['txt', 'csv', 'xlsx', 'xls', 'pdf', 'docx'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional Python specialist document worker (DEFAULT OFF)
    |--------------------------------------------------------------------------
    |
    | Python is never required for normal operation. When AI_PYTHON_ENABLED=true
    | the DocumentWorkerInterface resolves to PythonDocumentWorker, which invokes
    | the isolated python/ worker script only for the configured features (e.g.
    | OCR / scanned PDFs). Every failure falls back to the PHP worker.
    |
    */

    'python' => [
        'enabled' => (bool) env('AI_PYTHON_ENABLED', false),
        'bin' => env('AI_PYTHON_BIN', 'python'),
        'script' => env('AI_PYTHON_SCRIPT', base_path('python/worker.py')),
        'timeout_seconds' => (int) env('AI_PYTHON_TIMEOUT_SECONDS', 60),
        'features' => ['pdf'],
    ],

    'max_tokens' => (int) env('AI_MAX_TOKENS', 800),

    'temperature' => (float) env('AI_TEMPERATURE', 0.3),

    // Maximum characters a single user message may contain.
    'max_message_length' => (int) env('AI_MAX_MESSAGE_LENGTH', 10000),

    // Hard limit on how many previous messages are sent to the provider for
    // context (older history is dropped - the offline engine never loads the
    // whole conversation into memory).
    'context_messages' => (int) env('AI_CONTEXT_MESSAGES', 6),

    // Older turns are collapsed into a short deterministic summary instead of
    // being sent verbatim to the model.
    'context_summary_source_messages' => (int) env('AI_CONTEXT_SUMMARY_SOURCE_MESSAGES', 20),

    // Chat endpoint rate limit per user.
    'rate_limit_per_minute' => (int) env('AI_RATE_LIMIT_PER_MINUTE', 20),

    // Storage disk used for generated exports/backups (must stay private).
    'storage_disk' => env('AI_STORAGE_DISK', 'local'),

    'attachments' => [
        'max_size_kb' => (int) env('AI_ATTACHMENT_MAX_SIZE_KB', 10240),
        'max_per_message' => (int) env('AI_ATTACHMENT_MAX_PER_MESSAGE', 3),
        'pending_ttl_hours' => (int) env('AI_ATTACHMENT_PENDING_TTL_HOURS', 24),
        // Max characters of extracted file content sent to the assistant.
        'read_max_chars' => (int) env('AI_ATTACHMENT_READ_MAX_CHARS', 20000),
        // Max rows/cells scanned when extracting xlsx/csv content.
        'read_max_rows' => (int) env('AI_ATTACHMENT_READ_MAX_ROWS', 1000),
        // Max rows written into a converted xlsx/csv/docx file.
        'max_convert_rows' => (int) env('AI_ATTACHMENT_MAX_CONVERT_ROWS', 5000),
    ],

    'exports' => [
        // Download links stay valid for this many minutes.
        'link_ttl_minutes' => (int) env('AI_DOWNLOAD_TTL_MINUTES', 120),
        // Maximum rows included in a single exported file.
        'max_export_rows' => (int) env('AI_MAX_EXPORT_ROWS', 5000),
    ],

    // Subjects (CASL form names) used for AI permissions.
    'permissions' => [
        'assistant' => 'ai-assistant',
        'export' => 'ai-export',
        'backup' => 'ai-backup',
    ],
];
