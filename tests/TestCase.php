<?php

namespace Tests;

use App\Support\AuditAdminUser;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must never depend on the developer's .env or call a real local LLM.
        // Individual AI tests opt into the local provider with Http::fake().
        config([
            'ai.provider' => 'legacy',
            'ai.local.api_style' => 'openai',
            'ai.local.endpoint' => 'http://ollama.test',
        ]);

        AuditAdminUser::reset();
    }
}
