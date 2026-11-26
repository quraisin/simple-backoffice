<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderAudit;
use Illuminate\Support\Facades\Auth;

class OrderAuditLogger
{
    /** @param array<string, mixed>|null $metadata */
    public function record(Order $order, string $event, ?array $metadata = null): void
    {
        OrderAudit::create([
            'order_id' => $order->id,
            'order_reference' => $order->number,
            'actor_user_id' => Auth::id(),
            'event' => $event,
            'metadata' => $metadata,
        ]);
    }
}
