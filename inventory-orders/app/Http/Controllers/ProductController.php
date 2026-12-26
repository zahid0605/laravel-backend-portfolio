<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController
{
    public function index(Request $request)
    {
        $data = $request->validate(['low_stock' => ['sometimes', 'integer', 'min:0', 'max:1000000000']]);
        $query = Product::where('owner_id', $request->user()->id);
        if (isset($data['low_stock'])) $query->where('stock', '<=', $data['low_stock']);
        return $query->orderBy('id')->paginate(20);
    }

    public function store(Request $request, InventoryService $inventory)
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->where('owner_id', $request->user()->id)],
            'name' => ['required', 'string', 'max:150'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'stock' => ['sometimes', 'integer', 'min:0', 'max:1000000000'],
        ]);
        return response()->json($inventory->create($request->user()->id, $data), 201);
    }

    public function adjust(Request $request, int $id, InventoryService $inventory)
    {
        $data = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0', 'min:-1000000000', 'max:1000000000'],
            'reason' => ['required', Rule::in(['restock', 'damage', 'correction'])],
        ]);
        abort_if($data['reason'] === 'restock' && $data['delta'] < 0, 422, 'Restock requires a positive delta.');
        abort_if($data['reason'] === 'damage' && $data['delta'] > 0, 422, 'Damage requires a negative delta.');
        return $inventory->adjust($request->user()->id, $id, (int) $data['delta'], $data['reason']);
    }

    public function movements(Request $request, int $id)
    {
        $product = Product::where('owner_id', $request->user()->id)->whereKey($id)->firstOrFail();
        return $product->movements()->latest('id')->paginate(50);
    }
}
