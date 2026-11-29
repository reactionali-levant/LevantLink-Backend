<?php

declare(strict_types=1);

namespace App\Platform\Tokens\Services;

use App\Models\User\User;
use App\Platform\Tokens\Models\PairingCode;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Extension pairing: short code → Sanctum personal access token with abilities.
 *
 * Tokens are minted into `personal_access_tokens` (Sanctum) even though the
 * main API guard uses Passport — the extension surface is bearer-only.
 */
class PairingService
{
    public const TTL_SECONDS = 5 * 60;

    public const TOKEN_ABILITY = 'module.starlink.code.request';

    public const OPERATIONS_ABILITY = 'module.starlink.operations';

    public const PROVIDER_BILLING_ABILITY = 'module.starlink.provider_billing';

    public const INTAKE_READ_ABILITY = 'module.starlink.intake.read';

    public const INTAKE_OPERATE_ABILITY = 'module.starlink.intake.operate';

    public const TOKEN_TTL_DAYS = 90;

    public const MAX_TOKENS_PER_USER = 5;

    /**
     * @return array{code:string, expires_at:CarbonImmutable}
     */
    public function start(User $user, ?string $label = null): array
    {
        $plain = $this->generatePlaintextCode();

        return DB::transaction(function () use ($user, $plain, $label) {
            PairingCode::where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now(), 'consumed_ip' => null]);

            $expires = now()->addSeconds(self::TTL_SECONDS);

            PairingCode::create([
                'user_id' => $user->id,
                'code_hash' => PairingCode::hashCode($plain),
                'label' => $label,
                'expires_at' => $expires,
            ]);

            return [
                'code' => $plain,
                'expires_at' => $expires->toImmutable(),
            ];
        });
    }

    public function exchange(string $plain, ?string $tokenName, ?string $ip): ?NewAccessToken
    {
        $hash = PairingCode::hashCode($plain);

        return DB::transaction(function () use ($hash, $tokenName, $ip) {
            /** @var PairingCode|null $code */
            $code = PairingCode::where('code_hash', $hash)
                ->lockForUpdate()
                ->first();

            if (! $code || ! $code->isUsable()) {
                return null;
            }

            $user = $code->user;
            if (! $user || $user->isDisabled()) {
                return null;
            }

            $active = PersonalAccessToken::query()
                ->where('tokenable_type', $user->getMorphClass())
                ->where('tokenable_id', $user->getKey())
                ->whereJsonContains('abilities', self::TOKEN_ABILITY)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->count();

            if ($active >= self::MAX_TOKENS_PER_USER) {
                throw new TooManyTokensException;
            }

            $name = $this->normaliseTokenName($tokenName, $code->label);

            $token = $this->mintSanctumToken(
                $user,
                $name,
                $this->abilitiesFor($user),
                now()->addDays(self::TOKEN_TTL_DAYS),
            );

            $code->forceFill([
                'consumed_at' => now(),
                'consumed_by_token_id' => $token->accessToken->getKey(),
                'consumed_ip' => $ip,
            ])->save();

            return $token;
        });
    }

    /**
     * @return list<string>
     */
    public function abilitiesFor(User $user): array
    {
        $abilities = [self::TOKEN_ABILITY];

        if ($this->userMay($user, 'starlink-operations.use')) {
            $abilities[] = self::OPERATIONS_ABILITY;
        }

        if ($this->userMay($user, 'provider-billing.capture')) {
            $abilities[] = self::PROVIDER_BILLING_ABILITY;
        }

        return $abilities;
    }

    public function pruneExpired(): int
    {
        return PairingCode::where('expires_at', '<', now()->subHours(1))
            ->whereNull('consumed_at')
            ->delete();
    }

    /**
     * @param  list<string>  $abilities
     */
    private function mintSanctumToken(
        User $user,
        string $name,
        array $abilities,
        DateTimeInterface $expiresAt,
    ): NewAccessToken {
        $plainTextToken = Str::random(40);

        $token = PersonalAccessToken::query()->forceCreate([
            'tokenable_type' => $user->getMorphClass(),
            'tokenable_id' => $user->getKey(),
            'name' => $name,
            'token' => hash('sha256', $plainTextToken),
            'abilities' => $abilities,
            'expires_at' => $expiresAt,
        ]);

        return new NewAccessToken($token, $token->getKey().'|'.$plainTextToken);
    }

    private function userMay(User $user, string $permission): bool
    {
        try {
            return $user->hasPermissionTo($permission, 'api');
        } catch (\Throwable) {
            return false;
        }
    }

    private function generatePlaintextCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < 8; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return substr($out, 0, 4).'-'.substr($out, 4, 4);
    }

    private function normaliseTokenName(?string $given, ?string $label): string
    {
        $base = trim((string) $label);
        if ($base === '') {
            $base = trim((string) $given);
        }
        $base = preg_replace('/[^\p{L}\p{N}._\-\s]/u', '', $base) ?? '';
        $base = trim(mb_substr($base, 0, 60));

        return $base !== '' ? $base : 'extension';
    }
}
