<?php

declare(strict_types=1);

namespace App\Http\Controllers\Starlink;

use App\Http\Controllers\Controller;
use App\Services\StarlinkMail\Services\DTO\ResetLinkResult;
use App\Services\StarlinkMail\Services\MailCodeService;
use App\Services\StarlinkMail\Services\PasswordResetMailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class StarlinkCodeController extends Controller
{
    public function latestCode(Request $request, MailCodeService $mail): JsonResponse
    {
        $data = $request->validate([
            'alias' => ['required', 'string', 'max:128'],
            'fresh_within_seconds' => ['nullable', 'integer', 'min:0', 'max:900'],
        ]);

        if (($email = $this->authorizedMailbox($request, $data['alias'])) instanceof JsonResponse) {
            return $email;
        }

        $window = isset($data['fresh_within_seconds']) ? (int) $data['fresh_within_seconds'] : null;
        $result = $mail->fetchLatest($email, now()->getTimestamp() - ($window ?? 900));
        $this->audit($request, 'code', $result->status);

        return response()->json([
            ...$result->toPublicArray(),
            'success' => $result->isSuccess(),
            'fresh_within_seconds' => $window,
        ])->header('Cache-Control', 'no-store');
    }

    public function fetchResetLink(Request $request, PasswordResetMailService $mail): JsonResponse
    {
        $data = $request->validate(['alias_or_email' => ['required', 'string', 'max:128']]);
        if (($email = $this->authorizedMailbox($request, $data['alias_or_email'])) instanceof JsonResponse) {
            return $email;
        }

        $notBefore = now()->getTimestamp() - 900;
        $result = $mail->fetchLatest($email, $notBefore);
        for ($attempt = 1; $attempt < 5 && in_array($result->status, [
            ResetLinkResult::STATUS_NOT_FOUND, ResetLinkResult::STATUS_EMPTY,
        ], true); $attempt++) {
            sleep(3);
            $result = $mail->fetchLatest($email, $notBefore);
        }
        $this->audit($request, 'reset', $result->status);

        return response()->json([
            ...$result->toPublicArray(),
            'success' => $result->isSuccess(),
        ])->header('Cache-Control', 'no-store');
    }

    private function authorizedMailbox(Request $request, string $input): string|JsonResponse
    {
        $mailboxes = config('starlink_extension.mailbox_grants.'.$request->user()->getAuthIdentifier(), []);
        $input = strtolower(trim($input));
        $matches = [];
        foreach (is_array($mailboxes) ? $mailboxes : [] as $mailbox) {
            if (! is_string($mailbox) || ! filter_var($mailbox, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $mailbox = strtolower($mailbox);
            if ($input === $mailbox || $input === strstr($mailbox, '@', true)) {
                $matches[$mailbox] = true;
            }
        }
        if (count($matches) !== 1) {
            $this->audit($request, 'authorize', 'forbidden_account');

            return response()->json(['status' => 'forbidden_account', 'success' => false], 403);
        }

        if (! config('starlink_extension.imap.host') || ! config('starlink_extension.imap.fixed_password')
            || ! function_exists('imap_open')) {
            return response()->json(['status' => 'mail_not_configured', 'success' => false], 503);
        }

        return array_key_first($matches);
    }

    private function audit(Request $request, string $action, string $status): void
    {
        Log::info('starlink.extension.mail', [
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => $action,
            'status' => $status,
        ]);
    }
}
