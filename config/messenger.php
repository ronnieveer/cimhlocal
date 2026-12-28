<?php

return [
    'enabled' => env('MESSENGER_ENABLED', true),

    // Private filesystem disk for messenger attachments. Keep files outside public storage.
    'disk' => env('MESSENGER_DISK', 'messenger'),

    'permissions' => [
        'messenger' => 'messenger',
        'retention' => 'messenger-retention',
    ],

    'max_attachment_kb' => (int) env('MESSENGER_MAX_ATTACHMENT_KB', 10240),

    'allowed_attachment_mimes' => [
        'image/png',
        'image/jpeg',
        'image/gif',
        'image/webp',
        'application/pdf',
        'text/plain',
        'text/csv',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'audio/mpeg',
        'audio/wav',
        'video/mp4',
    ],

    'max_message_length' => (int) env('MESSENGER_MAX_MESSAGE_LENGTH', 10000),

    // Client typing indicators should be throttled to avoid noisy realtime traffic.
    'typing_throttle_seconds' => (int) env('MESSENGER_TYPING_THROTTLE_SECONDS', 2),
];
