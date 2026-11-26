<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['number', 'cart_id', 'customer_id', 'customer_name', 'customer_email', 'customer_phone', 'status', 'subtotal', 'tax_rate', 'tax_amount', 'grand_total', 'currency', 'payment_method', 'payment_reference', 'paid_at'])]
class Order extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['subtotal' => 'integer', 'tax_rate' => 'decimal:2', 'tax_amount' => 'integer', 'grand_total' => 'integer', 'paid_at' => 'immutable_datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(OrderAudit::class)->latest();
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }
}
