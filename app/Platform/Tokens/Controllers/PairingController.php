<?php

declare(strict_types=1);

namespace App\Platform\Tokens\Controllers;

use App\Http\Controllers\Controller;
use App\Platform\Tokens\Services\PairingService;
use App\Platform\Tokens\Services\TooManyTokensException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * POST /api/platform/pairing            (auth:api)  → start
 * POST /api/platform/pairing/exchange   (public)    → mint Sanctum token
 */
class PairingController extends Controller
{
    private const EXCHANGE_ATTEMPTS = 10;

    private const EXCHANGE_DECAY_SEC = 60 * 5;

    public function __construct(private readonly PairingService $pairing) {}

    public function start(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->isDisabled(), 403);

        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:64'],
        ]);

        $result = $this->pairing->start($user, $data['label'] ?? null);

        return response()->json([
            'code' => $result['code'],
            'expires_at' => $result['expires_at']->toIso8601String(),
            'expires_in_secs' => PairingService::TTL_SECONDS,
        ])->header('Cache-Control', 'no-store');
    }

    public function exchange(Request $request): JsonResponse
    {
        $key = 'pairing-exchange|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::EXCHANGE_ATTEMPTS)) {
            return response()->json([
                'message' => 'Too many attempts. Try again later.',
                'code' => 'throttled',
            ], 429);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'min:8', 'max:32'],
            'name' => ['nullable', 'string', 'max:60'],
        ]);

        try {
            $token = $this->pairing->exchange(
                plain: $data['code'],
                tokenName: $data['name'] ?? null,
                ip: $request->ip(),
            );
        } catch (TooManyTokensException) {
            return response()->json([
                'message' => 'Too many paired devices. Revoke an old token first.',
                'code' => 'too_many_tokens',
                'limit' => PairingService::MAX_TOKENS_PER_USER,
            ], 422);
        }

        if ($token === null) {
            RateLimiter::hit($key, self::EXCHANGE_DECAY_SEC);

            return response()->json([
                'message' => 'Invalid or expired pairing code.',
                'code' => 'invalid_pairing_code',
            ], 422);
        }

        RateLimiter::clear($key);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_id' => $token->accessToken->getKey(),
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'abilities' => $token->accessToken->abilities,
            'user' => [
                'id' => $token->accessToken->tokenable->id,
                'email' => $token->accessToken->tokenable->email,
                'name' => $token->accessToken->tokenable->name,
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function devices(Request $request): JsonResponse
    {
        return response()->json($this->devicesFor($request)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('id')
            ->get(['id', 'name', 'expires_at', 'last_used_at']))
            ->header('Cache-Control', 'no-store');
    }

    public function revoke(Request $request, string $token): Response
    {
        abort_unless($this->devicesFor($request)->whereKey($token)->delete() === 1, 404);

        return response()->noContent();
    }

    private function devicesFor(Request $request): Builder
    {
        $user = $request->user();
        abort_if($user->isDisabled(), 403);

        return PersonalAccessToken::query()
            ->where('tokenable_type', $user->getMorphClass())
            ->where('tokenable_id', $user->getKey())
            ->whereJsonContains('abilities', PairingService::TOKEN_ABILITY);
    }
}
