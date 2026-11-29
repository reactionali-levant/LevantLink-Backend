<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Services\Accounts\AccountIdentityMap;

/**
 * Thin text search for the account-lookup Telegram bot.
 *
 * Returns a non-sensitive summary — no financial_status / ameen.
 */
final class TelegramAccountLookupService
{
    public function __construct(
        private readonly AccountIdentityMap $identity,
    ) {}

    /**
     * @param  array<string, mixed>  $update
     * @return array{ok:bool,reply:?string,found:bool}
     */
    public function handleUpdate(array $update): array
    {
        $message = is_array($update['message'] ?? null) ? $update['message'] : [];
        $text = trim((string) ($message['text'] ?? ''));
        if ($text === '' || str_starts_with($text, '/')) {
            return [
                'ok' => true,
                'found' => false,
                'reply' => 'Send an ACC number or device account id to look up.',
            ];
        }

        $query = preg_replace('/\s+/', ' ', $text) ?? $text;
        $account = null;

        if (ctype_digit($query)) {
            $account = \App\Models\Device\DeviceAccount::query()
                ->with(['customerDevice'])
                ->whereKey((int) $query)
                ->first();
        }

        if ($account === null) {
            $account = $this->identity->findByAccNumber($query);
        }

        if ($account === null) {
            return [
                'ok' => true,
                'found' => false,
                'reply' => 'No account matched that search.',
            ];
        }

        $safe = $this->identity->presentSafe($account) ?? [];

        return [
            'ok' => true,
            'found' => true,
            'reply' => sprintf(
                "ACC: %s\nAccount #: %s\nBilling mailbox: %s\nStatus: %s\nSerial: %s",
                (string) ($safe['acc_number'] ?? '—'),
                (string) ($safe['account_number'] ?? '—'),
                (string) ($safe['billing_account'] ?? '—'),
                (string) ($safe['status'] ?? '—'),
                (string) ($safe['serial_number'] ?? '—'),
            ),
            'account' => $safe,
        ];
    }
}
