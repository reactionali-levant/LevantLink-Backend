<?php

return [
    'mailbox_grants' => json_decode((string) env('STARLINK_MAILBOX_GRANTS', '{}'), true) ?: [],
    'report' => [
        'bot_token' => env('OPS_REPORT_TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('OPS_REPORT_TELEGRAM_CHAT_ID'),
        'thread_id' => env('OPS_REPORT_TELEGRAM_THREAD_ID'),
    ],
    'imap' => [
        'host' => env('STARLINK_IMAP_HOST'),
        'port' => (int) env('STARLINK_IMAP_PORT', 993),
        'encryption' => 'ssl',
        'mailbox' => 'INBOX',
        'fixed_password' => env('STARLINK_IMAP_PASSWORD'),
        'open_timeout' => 5,
        'read_timeout' => 5,
        'scan_recent_count' => 5,
    ],
];
