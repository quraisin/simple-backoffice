<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartAudit;
use Illuminate\Support\Facades\Auth;

class CartAuditLogger
{
    /** @param array<string, mixed>|null $metadata */
    public function record(Cart $cart, string $event, ?array $metadata = null): void
    {
        CartAudit::create([
            'cart_id' => $cart->id,
            'cart_reference' => $cart->id,
            'actor_user_id' => Auth::id(),
            'event' => $event,
            'metadata' => $metadata,
        ]);
    }
}
