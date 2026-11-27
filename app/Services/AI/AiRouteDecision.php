<?php

namespace App\Services\AI;

readonly class AiRouteDecision
{
    public function __construct(
        public AiRequestType $type,
        public ?string $module = null,
        public string $reason = 'rule',
    ) {}

    public function is(AiRequestType $type): bool
    {
        return $this->type === $type;
    }
}
