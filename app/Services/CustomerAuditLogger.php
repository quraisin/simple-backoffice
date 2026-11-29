<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerAudit;
use Illuminate\Support\Facades\Auth;

class CustomerAuditLogger
{
    /** @param array<string, mixed>|null $metadata */
    public function record(?Customer $customer, int $reference, string $event, ?array $metadata = null): void
    {
        CustomerAudit::create([
            'customer_id' => $customer?->id,
            'customer_reference' => $reference,
            'actor_user_id' => Auth::id(),
            'event' => $event,
            'metadata' => $metadata,
        ]);
    }
}
