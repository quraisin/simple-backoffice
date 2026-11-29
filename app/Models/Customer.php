<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'email', 'phone_number'])]
class Customer extends Model
{
    use SoftDeletes;

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(CustomerAudit::class)->latest();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->withTrashed();
    }
}
