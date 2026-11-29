<?php

declare(strict_types=1);

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Services\Telegram\TelegramAccountLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TelegramAccountLookupController extends Controller
{
    public function __construct(
        private readonly TelegramAccountLookupService $lookup,
    ) {}

    public function health(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'module' => 'telegram-account-lookup',
            'enabled' => (bool) config('telegram.account_lookup.enabled'),
        ]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $configured = (string) config('telegram.account_lookup.webhook_secret', '');
        $header = (string) config('telegram.account_lookup.secret_header', 'X-Telegram-Bot-Api-Secret-Token');
        $provided = (string) $request->header($header, '');

        if ($configured === '' || ! hash_equals($configured, $provided)) {
            return response()->json(['ok' => false, 'code' => 'unauthorized'], 401);
        }

        if (config('telegram.account_lookup.enabled') !== true) {
            return response()->json(['ok' => true, 'enabled' => false]);
        }

        $result = $this->lookup->handleUpdate($request->all());

        return response()->json([
            'ok' => true,
            'found' => $result['found'],
            // Echo reply for operators / local testing; production bot send is gated.
            'reply' => $result['reply'],
        ]);
    }
}
