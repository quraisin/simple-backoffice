<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['customer_id', 'status'])]
class Cart extends Model
{
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->with('product');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(CartAudit::class)->latest();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
