<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrdersTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email): User
    {
        return User::create(['name' => 'Demo', 'email' => $email, 'password' => 'test-password']);
    }
    private function product(string $sku, int $stock = 10): int
    {
        return $this->postJson('/api/products', ['sku' => $sku, 'name' => 'Demo Item', 'price_cents' => 1250, 'stock' => $stock])
            ->assertCreated()->json('id');
    }
    public function test_order_retry_and_cancellation_are_idempotent(): void
    {
        Sanctum::actingAs($this->user('first@example.test'));
        $productId = $this->product('SKU-1');
        $payload = ['items' => [['product_id' => $productId, 'quantity' => 3]]];
        $orderId = $this->postJson('/api/orders', $payload, ['Idempotency-Key' => 'order-1'])
            ->assertCreated()->assertJsonPath('total_cents', 3750)->json('id');
        $this->postJson('/api/orders', $payload, ['Idempotency-Key' => 'order-1'])
            ->assertOk()->assertHeader('Idempotent-Replayed', 'true')->assertJsonPath('id', $orderId);
        $this->assertDatabaseHas('products', ['id' => $productId, 'stock' => 7]);
        $this->assertDatabaseCount('orders', 1);
        $this->postJson("/api/orders/{$orderId}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
        $this->postJson("/api/orders/{$orderId}/cancel")->assertOk();
        $this->assertDatabaseHas('products', ['id' => $productId, 'stock' => 10]);
        $this->assertDatabaseCount('stock_movements', 3);
        $this->getJson("/api/products/{$productId}/movements")->assertOk()->assertJsonPath('total', 3);
    }

    public function test_insufficient_stock_rolls_back_all_items(): void
    {
        Sanctum::actingAs($this->user('first@example.test'));
        $a = $this->product('A', 10);
        $b = $this->product('B', 1);
        $this->postJson('/api/orders', ['items' => [['product_id' => $a, 'quantity' => 4], ['product_id' => $b, 'quantity' => 2]]],
            ['Idempotency-Key' => 'rollback-1'])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('products', ['id' => $a, 'stock' => 10]);
    }

    public function test_conflicting_retry_is_rejected(): void
    {
        Sanctum::actingAs($this->user('first@example.test'));
        $id = $this->product('SKU-1');
        $this->postJson('/api/orders', ['items' => [['product_id' => $id, 'quantity' => 1]]], ['Idempotency-Key' => 'key-1'])->assertCreated();
        $this->postJson('/api/orders', ['items' => [['product_id' => $id, 'quantity' => 2]]], ['Idempotency-Key' => 'key-1'])->assertStatus(409);
        $this->assertDatabaseHas('products', ['id' => $id, 'stock' => 9]);
    }

    public function test_cannot_access_another_users_inventory_or_order(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
        Sanctum::actingAs($this->user('first@example.test'));
        $id = $this->product('SKU-1');
        $order = $this->postJson('/api/orders', ['items' => [['product_id' => $id, 'quantity' => 1]]], ['Idempotency-Key' => 'key-1'])->assertCreated()->json('id');
        Sanctum::actingAs($this->user('second@example.test'));
        $this->getJson("/api/orders/{$order}")->assertNotFound();
        $this->postJson("/api/orders/{$order}/cancel")->assertNotFound();
        $this->postJson('/api/orders', ['items' => [['product_id' => $id, 'quantity' => 1]]], ['Idempotency-Key' => 'key-1'])->assertNotFound();
        $this->getJson("/api/products/{$id}/movements")->assertNotFound();
        $this->getJson('/api/products')->assertOk()->assertJsonPath('total', 0);
    }

    public function test_stock_adjustment_never_goes_negative(): void
    {
        Sanctum::actingAs($this->user('first@example.test'));
        $id = $this->product('SKU-1', 2);
        $this->postJson("/api/products/{$id}/adjust", ['delta' => -3, 'reason' => 'damage'])->assertUnprocessable();
        $this->postJson("/api/products/{$id}/adjust", ['delta' => 5, 'reason' => 'restock'])->assertOk()->assertJsonPath('stock', 7);
        $this->assertDatabaseCount('stock_movements', 2);
    }
}
