<?php

declare(strict_types=1);

namespace App\Platform\Tokens\Models;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PairingCode extends Model
{
    protected $fillable = [
        'user_id',
        'code_hash',
        'label',
        'expires_at',
        'consumed_at',
        'consumed_by_token_id',
        'consumed_ip',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUsable(): bool
    {
        return $this->consumed_at === null && $this->expires_at->isFuture();
    }

    /**
     * Stable hash of the plaintext code. Normalised (uppercased, dashes stripped)
     * so users can paste with or without the visual separator.
     */
    public static function hashCode(string $plain): string
    {
        return hash('sha256', mb_strtoupper(str_replace('-', '', trim($plain))));
    }
}
