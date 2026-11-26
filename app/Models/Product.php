<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['sku', 'name', 'slug', 'description', 'price', 'promo_price', 'stock', 'status'])]
class Product extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'promo_price' => 'integer',
            'stock' => 'integer',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(ProductStockMovement::class)->latest();
    }

    public function audits(): HasMany
    {
        return $this->hasMany(ProductAudit::class)->latest();
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ProductCategory::class, 'product_category')->withTimestamps();
    }

    public function primaryImage(): ?ProductImage
    {
        return $this->images->firstWhere('role', 'primary');
    }

    public function galleryImages()
    {
        return $this->images->where('role', 'gallery');
    }

    public function effectivePrice(): int
    {
        return $this->promo_price ?? $this->price;
    }
}
