<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductStockService
{
    public function __construct(private readonly ProductAuditLogger $audit) {}

    public function adjust(
        Product $product,
        int $delta,
        ?User $actor = null,
        string $sourceType = 'manual',
        ?int $sourceId = null,
        ?string $note = null,
    ): ProductStockMovement {
        if ($delta === 0) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah perubahan stok harus lebih dari nol.']);
        }

        return DB::transaction(function () use ($product, $delta, $actor, $sourceType, $sourceId, $note) {
            $existingMovement = $sourceId !== null ? ProductStockMovement::query()
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->where('product_id', $product->id)
                ->first() : null;

            if ($existingMovement) {
                return $existingMovement;
            }

            $lockedProduct = Product::withTrashed()->lockForUpdate()->findOrFail($product->id);
            $before = (int) $lockedProduct->stock;
            $after = $before + $delta;

            if ($after < 0) {
                throw ValidationException::withMessages(['quantity' => 'Stok tidak mencukupi untuk pengeluaran ini.']);
            }

            if ($after > 2_147_483_647) {
                throw ValidationException::withMessages(['quantity' => 'Jumlah stok melebihi batas penyimpanan.']);
            }

            $lockedProduct->update(['stock' => $after]);

            $movement = ProductStockMovement::create([
                'product_id' => $lockedProduct->id,
                'actor_user_id' => $actor?->id,
                'movement_type' => $delta > 0 ? 'in' : 'out',
                'quantity' => abs($delta),
                'stock_before' => $before,
                'stock_after' => $after,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'note' => $note,
            ]);

            $this->audit->record($lockedProduct, $delta > 0 ? 'product.stock_in' : 'product.stock_out', [
                'movement_id' => $movement->id,
                'quantity' => abs($delta),
                'stock_before' => $before,
                'stock_after' => $after,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]);

            return $movement;
        });
    }

    public function decreaseForOrderItem(Product $product, int $quantity, int $orderItemId, ?User $actor = null): ProductStockMovement
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah stok harus lebih dari nol.']);
        }

        if ($product->trashed() || $product->status !== 'active') {
            throw ValidationException::withMessages(['product' => 'Produk tidak tersedia untuk checkout.']);
        }

        return $this->adjust($product, -$quantity, $actor, 'order_item', $orderItemId, 'Stock reserved for order item');
    }

    public function restoreForCancelledOrderItem(Product $product, int $quantity, int $orderItemId, ?User $actor = null): ProductStockMovement
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah stok harus lebih dari nol.']);
        }

        return $this->adjust($product, $quantity, $actor, 'order_item_cancelled', $orderItemId, 'Stock restored after order cancellation');
    }
}
