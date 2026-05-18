<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderItemController extends Controller
{
   
    public function index()
    {
        return response()->json(OrderItem::with('product')->get());
    }

 
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id'   => 'required|exists:orders,id',
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1',
            'price'      => 'required|numeric'
        ]);

        $orderItem = OrderItem::create($validated);

        $orderItem->order->increment('total_amount', ($request->quantity * $request->price));

        return response()->json([
            'message' => 'تم إضافة العنصر للطلب بنجاح',
            'item' => $orderItem
        ], 201);
    }

    
    public function show(OrderItem $orderItem)
    {
        return response()->json($orderItem->load('product'));
    }

  
    public function update(Request $request, OrderItem $orderItem)
    {
        $request->validate(['quantity' => 'required|integer|min:1']);

        DB::transaction(function () use ($request, $orderItem) {
            $oldSubtotal = $orderItem->quantity * $orderItem->price;
            $newSubtotal = $request->quantity * $orderItem->price;
            $difference = $newSubtotal - $oldSubtotal;

            $orderItem->update(['quantity' => $request->quantity]);

            $orderItem->order->increment('total_amount', $difference);
        });

        return response()->json(['message' => 'تم تحديث الكمية بنجاح', 'item' => $orderItem]);
    }

   
    public function destroy(OrderItem $orderItem)
    {
        DB::transaction(function () use ($orderItem) {
            $subtotal = $orderItem->quantity * $orderItem->price;
            $orderItem->order->decrement('total_amount', $subtotal);

            $orderItem->delete();
        });

        return response()->json(['message' => 'تم حذف العنصر وتحديث إجمالي الطلب']);
    }
}
