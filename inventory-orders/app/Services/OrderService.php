<?php
namespace App\Services;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class OrderService
{
    public function __construct(private readonly InventoryService $inventory) {}

    /** Returns [order, replayed]. A normalized request makes item ordering irrelevant. */
    public function place(int $ownerId, string $key, array $items): array
    {
        $itemsById = [];
        foreach ($items as $item) $itemsById[(int) $item['product_id']] = (int) $item['quantity'];
        ksort($itemsById, SORT_NUMERIC);
        $hash = hash('sha256', json_encode($itemsById, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($ownerId, $key, $itemsById, $hash) {
            // Consistent lock order serializes the owner's inventory changes on MySQL.
            User::whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $existing = Order::where('owner_id', $ownerId)->where('idempotency_key', $key)->first();
            if ($existing) {
                abort_unless(hash_equals($existing->payload_hash, $hash), 409, 'Idempotency key reused with different items.');
                return [$existing->load('items'), true];
            }
            $products = Product::where('owner_id', $ownerId)->whereIn('id', array_keys($itemsById))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($products->count() === count($itemsById), 404, 'One or more products not found.');
            $total = 0;
            foreach ($itemsById as $id => $qty) $total += $products[$id]->price_cents * $qty;
            $order = Order::create(['owner_id' => $ownerId, 'idempotency_key' => $key, 'payload_hash' => $hash,
                'status' => 'confirmed', 'total_cents' => $total]);
            foreach ($itemsById as $id => $qty) {
                $product = $products[$id];
                $this->inventory->applyDelta($product, -$qty, 'order_confirmed', $order->id);
                $order->items()->create(['product_id' => $id, 'quantity' => $qty, 'unit_price_cents' => $product->price_cents]);
            }
            return [$order->load('items'), false];
        }, 3);
    }

    public function cancel(int $ownerId, int $id): Order
    {
        return DB::transaction(function () use ($ownerId, $id) {
            User::whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $order = Order::where('owner_id', $ownerId)->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'cancelled') return $order->load('items');
            $changed = Order::whereKey($id)->where('owner_id', $ownerId)->where('status', 'confirmed')
                ->update(['status' => 'cancelled']);
            abort_unless($changed === 1, 409, 'Order changed. Retry the request.');
            foreach ($order->items()->orderBy('product_id')->get() as $item) {
                $product = Product::where('owner_id', $ownerId)->whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                $this->inventory->applyDelta($product, $item->quantity, 'order_cancelled', $order->id);
            }
            return $order->refresh()->load('items');
        }, 3);
    }
}
