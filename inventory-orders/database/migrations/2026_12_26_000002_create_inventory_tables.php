<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id(); $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('sku', 64); $table->string('name'); $table->unsignedBigInteger('price_cents');
            $table->unsignedInteger('stock')->default(0); $table->timestamps();
            $table->unique(['owner_id', 'sku']);
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id(); $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('idempotency_key', 100); $table->string('payload_hash', 64);
            $table->string('status')->default('confirmed'); $table->unsignedBigInteger('total_cents');
            $table->timestamps(); $table->unique(['owner_id', 'idempotency_key']);
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity'); $table->unsignedBigInteger('unit_price_cents');
            $table->unique(['order_id', 'product_id']);
        });
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id(); $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('delta'); $table->string('reason'); $table->timestamps();
            $table->index(['product_id', 'id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('stock_movements'); Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders'); Schema::dropIfExists('products');
    }
};
