<?php

declare(strict_types=1);

namespace App\Services\Operations;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class ExtensionReportDelivery
{
    public function isConfigured(): bool
    {
        return filled(config('starlink_extension.report.bot_token'))
            && filled(config('starlink_extension.report.chat_id'));
    }

    public function send(string $message): ?int
    {
        $token = config('starlink_extension.report.bot_token');
        $payload = [
            'chat_id' => config('starlink_extension.report.chat_id'),
            'text' => $message,
            'disable_web_page_preview' => true,
        ];
        $thread = config('starlink_extension.report.thread_id');
        if (filled($thread)) {
            $payload['message_thread_id'] = $thread;
        }

        try {
            $response = Http::asForm()->withoutRedirecting()->timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);
        } catch (ConnectionException) {
            Log::warning('starlink.extension.report_connection_failed');

            return null;
        }

        $id = $response->json('result.message_id');

        return $response->successful() && $response->json('ok') === true && is_int($id) ? $id : null;
    }
}
