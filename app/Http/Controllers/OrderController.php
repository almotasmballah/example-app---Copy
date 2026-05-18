<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Jobs\ProcessOrderInvoice;
use App\Notifications\OrderProcessed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Inventory;
use Exception;
class OrderController extends Controller
{

    public function index()
    {
        $orders = Order::with('items')->get();
        return response()->json($orders, 200);
    }

    //   // الكود الخاص المتطلب الاول  
    public function checkout(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $productId = $request->input('product_id');

        try {
            return DB::transaction(function () use ($productId) {


                $inventory = Inventory::where('product_id', $productId)->lockForUpdate()->first();

                if (!$inventory || $inventory->quantity <= 0) {
                    return response()->json(['message' => 'عذراً، المنتج نفد من المخزون'], 400);
                }

                $inventory->quantity -= 1;
                $inventory->save();

                $product = Product::find($productId);

                $order = Order::create([
                    'user_id' => auth()->id() ?? 1,
                    'status' => 'pending',
                    'total_amount' => $product->price,
                ]);


                ProcessOrderInvoice::dispatch($order);

                $user = auth()->user() ?? \App\Models\User::find(1);
                if ($user) {
                    $user->notify(new OrderProcessed($order));
                }


                return response()->json([
                    'message' => 'تمت عملية الشراء بنجاح، تجري معالجة الفاتورة والإشعارات في الخلفية.',
                    'order_id' => $order->id,
                    'remaining_stock' => $inventory->quantity
                ], 200);
            });

        } catch (Exception $e) {
            return response()->json([
                'message' => 'حدث خطأ أثناء معالجة الطلب، يرجى المحاولة مرة أخرى.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
// //  دون الطلب التالت 
    // public function checkout(Request $request)
    // {
    //     $request->validate([
    //         'product_id' => 'required|exists:products,id',
    //     ]);

    //     $productId = $request->input('product_id');

    //     try {
    //         $inventory = Inventory::where('product_id', $productId)->first();

    //         if (!$inventory || $inventory->quantity <= 0) {
    //             return response()->json(['message' => 'عذراً، المنتج نفد من المخزون'], 400);
    //         }

    //         $inventory->quantity -= 1;
    //         $inventory->save();

    //         $product = Product::find($productId);

    //         $order = Order::create([
    //             'user_id' => auth()->id() ?? 1,
    //             'status' => 'pending',
    //             'total_amount' => $product->price,
    //         ]);


    //         $invoiceJob = new \App\Jobs\ProcessOrderInvoice($order);
    //         $invoiceJob->handle();

    //         $user = auth()->user() ?? \App\Models\User::find(1);
    //         if ($user) {
    //             $user->notify(new OrderProcessed($order));
    //         }

    //         return response()->json([
    //             'message' => 'تمت عملية الشراء بنجاح (معالجة متزامنة بطيئة).',
    //             'order_id' => $order->id,
    //             'remaining_stock' => $inventory->quantity
    //         ], 200);

    //     } catch (Exception $e) {
    //         return response()->json([
    //             'message' => 'حدث خطأ أثناء معالجة الطلب.',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }


    public function show(Order $order)
    {
        return response()->json($order->load('items'), 200);
    }


    public function destroy(Order $order)
    {
        DB::transaction(function () use ($order) {
            $order->items()->delete();
            $order->delete();
        });

        return response()->json(['message' => 'تم حذف الطلب بنجاح'], 200);
    }
}
