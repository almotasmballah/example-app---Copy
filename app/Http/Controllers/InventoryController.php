<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
   
    public function index()
    {
        return response()->json(Inventory::with('product')->get());
    }


    // public function updateStock(Request $request, $productId)
    // {
    //     $request->validate(['amount' => 'required|integer|min:1']);

    //     return DB::transaction(function () use ($request, $productId) {
    //         $inventory = Inventory::where('product_id', $productId)
    //             ->lockForUpdate()
    //             ->first();

    //         if ($inventory && $inventory->quantity >= $request->amount) {
    //             $inventory->decrement('quantity', $request->amount);

    //             $inventory->refresh();

    //             return response()->json([
    //                 'message' => 'تم خصم الكمية بنجاح',
    //                 'current_stock' => $inventory->quantity // سيظهر هنا الرقم الصحيح في JMeter
    //             ]);
    //         }

    //         return response()->json(['message' => 'الكمية غير كافية'], 400);
    //     });
    // }

    public function updateStock(Request $request, $productId)
    {
        $inventory = Inventory::where('product_id', $productId)->first();

        $current = $inventory->quantity;

        sleep(5);

        $inventory->quantity = $current - 1;

        $inventory->save();

        return response()->json([
            'before' => $current,
            'after' => $inventory->quantity
        ]);
    }
  
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id|unique:inventories,product_id',
            'quantity' => 'required|integer|min:0'
        ]);

        $inventory = Inventory::create($validated);

        return response()->json(['message' => 'تم إنشاء سجل المخزون بنجاح', 'inventory' => $inventory], 201);
    }

   
    public function show($productId)
    {
        $inventory = Inventory::where('product_id', $productId)->with('product')->firstOrFail();
        return response()->json($inventory);
    }

    
    public function update(Request $request, $productId)
    {
        $request->validate(['quantity' => 'required|integer|min:0']);

        $inventory = Inventory::where('product_id', $productId)->firstOrFail();
        $inventory->update(['quantity' => $request->quantity]);

        return response()->json(['message' => 'تم تحديث سجل المخزون يدوياً', 'inventory' => $inventory]);
    }

   
    public function destroy($productId)
    {
        Inventory::where('product_id', $productId)->delete();
        return response()->json(['message' => 'تم حذف سجل المخزون']);
    }
}
