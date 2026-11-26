<?php

namespace App\Services;

use App\Models\ProductCategory;
use App\Models\ProductCategoryAudit;
use Illuminate\Support\Facades\Auth;

class ProductCategoryAuditLogger
{
    /** @param array<string, mixed>|null $metadata */
    public function record(?ProductCategory $category, string $event, ?array $metadata = null): void
    {
        ProductCategoryAudit::create([
            'product_category_id' => $category?->id,
            'actor_user_id' => Auth::id(),
            'event' => $event,
            'metadata' => $metadata,
        ]);
    }
}
