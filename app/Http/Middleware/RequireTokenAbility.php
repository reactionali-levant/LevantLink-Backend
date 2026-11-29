<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces a Sanctum token ability.
 *
 *   token.ability:<ability>         — bearer, or already-resolved user (tests)
 *   token.ability:<ability>,strict  — real bearer token only (rejects TransientToken / session)
 *
 *   401 token_missing | token_expired | account_disabled
 *   403 token_legacy
 */
class RequireTokenAbility
{
    private const STRICT = 'strict';

    public function handle(Request $request, Closure $next, string $ability, ?string $mode = null, ?string $permission = null): Response
    {
        $strict = $mode === self::STRICT;

        $bearer = $request->bearerToken();
        if ($bearer !== null && $bearer !== '') {
            $token = PersonalAccessToken::findToken($bearer);
            if (! $token) {
                return $this->json('token_missing', 401);
            }
            if ($token->expires_at !== null && $token->expires_at->isPast()) {
                return $this->json('token_expired', 401);
            }
            $abilities = (array) $token->abilities;
            if (! in_array('*', $abilities, true) && ! in_array($ability, $abilities, true)) {
                return $this->json('token_legacy', 403);
            }

            $tokenable = $token->tokenable;
            if ($tokenable === null) {
                return $this->json('token_missing', 401);
            }
            if (method_exists($tokenable, 'isDisabled') && $tokenable->isDisabled()) {
                return $this->json('account_disabled', 401);
            }
            if ($permission !== null && ! $tokenable->checkPermissionTo($permission, 'api')) {
                return $this->json('forbidden', 403);
            }
            /*
             * Do not call Passport's withAccessToken() here — it type-hints
             * ScopeAuthorizable, while pairing uses Sanctum PersonalAccessToken.
             * Ability was already verified against the Sanctum row above.
             */
            $request->attributes->set('sanctum_token', $token);
            $request->setUserResolver(fn () => $tokenable);
            $token->forceFill(['last_used_at' => now()])->save();

            return $next($request);
        }

        $user = $request->user();
        if (! $strict && $user !== null && method_exists($user, 'isDisabled') && $user->isDisabled()) {
            return $this->json('account_disabled', 401);
        }
        if (! $strict && $user !== null && method_exists($user, 'tokenCan')) {
            if (! $user->tokenCan($ability) && ! $user->tokenCan('*')) {
                return $this->json('token_legacy', 403);
            }

            return $next($request);
        }

        return $this->json('token_missing', 401);
    }

    private function json(string $code, int $status): Response
    {
        $message = match ($code) {
            'token_missing' => 'Token missing.',
            'token_expired' => 'Token expired.',
            'token_legacy' => 'Token lacks required ability. Re-pair the extension.',
            'account_disabled' => 'Account disabled.',
            'forbidden' => 'Forbidden.',
            default => 'Unauthorized.',
        };

        return response()->json(['message' => $message, 'code' => $code], $status);
    }
}
