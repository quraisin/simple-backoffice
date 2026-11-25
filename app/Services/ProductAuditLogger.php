<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductAudit;
use Illuminate\Support\Facades\Auth;

class ProductAuditLogger
{
    /** @param array<string, mixed>|null $metadata */
    public function record(Product $product, string $event, ?array $metadata = null): void
    {
        ProductAudit::create([
            'product_id' => $product->id,
            'actor_user_id' => Auth::id(),
            'event' => $event,
            'metadata' => $metadata,
        ]);
    }
}
