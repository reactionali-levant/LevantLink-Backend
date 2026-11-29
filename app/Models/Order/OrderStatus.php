<?php

namespace App\Models\Order;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderStatus extends Model
{
    protected $fillable = ['name'];

    protected $casts = [
        'name' => 'array',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'status_id');
    }

    public function getNameAttribute(mixed $value): string
    {
        if (empty($value)) {
            return '';
        }
        $names = is_array($value) ? $value : json_decode($value, true);
        if (is_string($names)) {
            $names = json_decode($names, true);
        }

        if (is_array($names)) {
            $locale = request()->header('Lang') ?? app()->getLocale();

            return $names[$locale] ?? $names['ar'] ?? $names['en'] ?? reset($names) ?? '';
        }

        return is_string($value) ? $value : '';
    }
}
