<?php

declare(strict_types=1);

return [
    'account_lookup' => [
        'enabled' => (bool) env('TELEGRAM_ACCOUNT_LOOKUP_ENABLED', false),
        'bot_token' => env('TELEGRAM_ACCOUNT_LOOKUP_BOT_TOKEN', ''),
        'webhook_secret' => env('TELEGRAM_ACCOUNT_LOOKUP_WEBHOOK_SECRET', ''),
        'secret_header' => env('TELEGRAM_ACCOUNT_LOOKUP_SECRET_HEADER', 'X-Telegram-Bot-Api-Secret-Token'),
    ],
];
