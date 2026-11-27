<?php

namespace App\Services\AI;

/**
 * Deterministic first-stage router. It decides whether a turn is ordinary
 * conversation, approved knowledge, or an explicit request for live hospital
 * data before any tool or model is selected.
 *
 * This class never performs authorization itself. Protected tools still
 * re-check the authenticated user's permissions through PermissionService.
 */
class AiRequestRouter
{
    private const DATA_PATTERN = '/\b(?:show|list|display|find|search|count|how\s+many|total|number\s+of|give\s+me|fetch|get|view|report|generate|summari[sz]e)\b/i';

    private const DATA_RESOURCES = '/\b(?:employees?|staff|patients?|appointments?|bills?|revenue|doctors?|users?|roles?|menus?|forms?|buttons?|centers?|countries?|records?|entries|rows|admissions?|invoices?|payments?|salary|payroll|schedule)\b/i';

    private const KNOWLEDGE_PATTERN = '/\b(?:polic(?:y|ies)|guidelines?|procedures?|protocols?|manual|faqs?|documents?|compliance|accreditation|knowledge\s+base|hospital\s+rules)\b/i';

    public function __construct(private readonly AIToolRunner $tools) {}

    public function classify(string $question, ?string $pageModule = null, bool $hasAttachments = false): AiRouteDecision
    {
        $question = trim($question);

        if ($hasAttachments) {
            return new AiRouteDecision(AiRequestType::NormalChat, reason: 'attachments');
        }

        if ($this->isGreetingOrCapability($question)) {
            return new AiRouteDecision(AiRequestType::NormalChat, reason: 'conversation');
        }

        if (preg_match(self::DATA_PATTERN, $question) === 1
            && preg_match(self::DATA_RESOURCES, $question) === 1) {
            return new AiRouteDecision(
                AiRequestType::HospitalData,
                $this->moduleFor($question, $pageModule),
                'explicit_data_request',
            );
        }

        if ($this->asksAboutPageRecords($question)) {
            return new AiRouteDecision(
                AiRequestType::HospitalData,
                $this->moduleFor($question, $pageModule),
                'current_page_records',
            );
        }

        if (preg_match(self::KNOWLEDGE_PATTERN, $question) === 1) {
            return new AiRouteDecision(AiRequestType::HospitalKnowledge, reason: 'approved_knowledge');
        }

        return new AiRouteDecision(AiRequestType::NormalChat, reason: 'general_conversation');
    }

    private function isGreetingOrCapability(string $question): bool
    {
        return $question !== '' && (bool) preg_match(
            '/^(?:hi|hello|hey|yo|good\s+(?:morning|afternoon|evening))\b'
            .'|^how\s+are\s+you\b'
            .'|\b(?:what\s+can\s+you\s+do|what\s+do\s+you\s+do|your\s+capabilities|how\s+can\s+you\s+help\s+me|what\s+modules\s+can\s+i\s+use)\b/i',
            $question,
        );
    }

    private function asksAboutPageRecords(string $question): bool
    {
        return (bool) preg_match(
            '/\b(?:on|in)\s+(?:this|the)\s+(?:page|module|screen|list|table)\b'
            .'|\b(?:current|this)\s+(?:page|module|list|table)\b'
            .'|\b(?:show|list|count|how\s+many|give\s+me)\s+(?:the\s+)?(?:ones|them|these|those|records|entries|rows)\b/i',
            $question,
        );
    }

    private function moduleFor(string $question, ?string $pageModule): ?string
    {
        foreach ([$question, (string) $pageModule] as $text) {
            if (trim($text) === '') {
                continue;
            }

            $module = $this->tools->module($text);

            if ($module !== null) {
                return (string) $module['key'];
            }
        }

        return null;
    }
}
