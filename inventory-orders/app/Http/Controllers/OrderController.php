<?php
namespace App\Http\Controllers;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController
{
    public function index(Request $request)
    {
        return Order::where('owner_id', $request->user()->id)->latest('id')->with('items')->paginate(20);
    }

    public function show(Request $request, int $id)
    {
        return Order::where('owner_id', $request->user()->id)->whereKey($id)->with('items')->firstOrFail();
    }

    public function store(Request $request, OrderService $orders)
    {
        $request->merge(['idempotency_key' => $request->header('Idempotency-Key')]);
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:product_id,quantity'],
            'items.*.product_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);
        [$order, $replayed] = $orders->place($request->user()->id, $data['idempotency_key'], $data['items']);
        return response()->json($order, $replayed ? 200 : 201)->header('Idempotent-Replayed', $replayed ? 'true' : 'false');
    }

    public function cancel(Request $request, int $id, OrderService $orders)
    {
        return $orders->cancel($request->user()->id, $id);
    }
}
