<?php

namespace App\Services\AI;

enum AiRequestType: string
{
    case NormalChat = 'normal_chat';
    case HospitalKnowledge = 'hospital_knowledge';
    case HospitalData = 'hospital_data';

    public function is(self $type): bool
    {
        return $this === $type;
    }
}
