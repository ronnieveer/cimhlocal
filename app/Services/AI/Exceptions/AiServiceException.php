<?php

namespace App\Services\AI\Exceptions;

use RuntimeException;

/**
 * Raised when a remote/local AI dependency (Ollama, Qdrant) cannot produce
 * results. Callers translate this into controlled, user-friendly replies or
 * empty results - never a crash or a raw stack trace.
 */
class AiServiceException extends RuntimeException {}
