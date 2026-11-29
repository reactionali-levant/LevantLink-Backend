<?php

declare(strict_types=1);

namespace App\Models\ProviderBilling;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ProviderBillingCapturer extends Model
{
    protected $table = 'provider_billing_capturers';

    /** @var list<string> */
    protected $fillable = ['user_id', 'billing_account', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
