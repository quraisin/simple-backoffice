<?php

namespace App\Services;

use App\Models\AdminAudit;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AdminAuditLogger
{
    /** @param array<string, mixed>|null $metadata */
    public function record(?User $target, string $event, ?string $reason = null, ?array $metadata = null): void
    {
        AdminAudit::create([
            'actor_user_id' => Auth::id(),
            'target_user_id' => $target?->id,
            'event' => $event,
            'reason' => $reason,
            'metadata' => $metadata,
        ]);
    }
}
