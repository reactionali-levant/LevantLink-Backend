<?php

namespace App\Models\Invoice;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceStatus extends Model
{
    protected $fillable = ['name'];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
