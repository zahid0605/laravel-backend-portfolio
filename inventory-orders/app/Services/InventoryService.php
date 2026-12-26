<?php
namespace App\Services;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InventoryService
{
    // Bounded values prevent signed integer overflow in stock and order arithmetic.
    public const MAX_STOCK = 1000000000;

    public function create(int $ownerId, array $data): Product
    {
        return DB::transaction(function () use ($ownerId, $data) {
            User::whereKey($ownerId)->lockForUpdate()->firstOrFail();
            if (Product::where('owner_id', $ownerId)->where('sku', $data['sku'])->exists()) {
                throw ValidationException::withMessages(['sku' => ['SKU is already used.']]);
            }
            $product = Product::create([
                'owner_id' => $ownerId, 'sku' => $data['sku'], 'name' => $data['name'],
                'price_cents' => $data['price_cents'], 'stock' => $data['stock'] ?? 0,
            ]);
            if ($product->stock > 0) {
                $product->movements()->create(['delta' => $product->stock, 'reason' => 'opening_stock']);
            }
            return $product;
        }, 3);
    }

    public function adjust(int $ownerId, int $id, int $delta, string $reason): Product
    {
        return DB::transaction(function () use ($ownerId, $id, $delta, $reason) {
            User::whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $product = Product::where('owner_id', $ownerId)->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->applyDelta($product, $delta, $reason);
            return $product->refresh();
        }, 3);
    }

    // Called within the owning transaction. The conditional write is the actual stock guard.
    public function applyDelta(Product $product, int $delta, string $reason, ?int $orderId = null): void
    {
        $query = Product::whereKey($product->id)->where('owner_id', $product->owner_id);
        $updated = $delta < 0
            ? $query->where('stock', '>=', -$delta)->decrement('stock', -$delta)
            : $query->where('stock', '<=', self::MAX_STOCK - $delta)->increment('stock', $delta);
        if ($updated !== 1) {
            throw ValidationException::withMessages(['stock' => ["Stock adjustment cannot be fulfilled for SKU {$product->sku}."]]);
        }
        $product->movements()->create(['order_id' => $orderId, 'delta' => $delta, 'reason' => $reason]);
    }
}
