<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\Product;
use App\Models\Inventory;
use App\Jobs\ProcessOrderInvoice;
use App\Models\Wallet;
use App\Notifications\OrderProcessed;
use Exception;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with('items')->get();
        return response()->json($orders, 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $productId = $request->input('product_id');
        $userId = $request->input('user_id') ?? auth()->id() ?? $request->ip();

        $userLock = Cache::lock("lock:user_checkout_{$userId}", 5);

        if (!$userLock->get()) {
            Log::channel('checkout_stock')->warning("محاولة شراء مرفوضة (حساب مقفل متزامناً) للمستخدم: {$userId} على المنتج: {$productId}");

            return response()->json([
                'status' => 'locked',
                'message' => 'هناك عملية طلب قيد المعالجة حالياً لهذا الحساب.'
            ], 429, [], JSON_UNESCAPED_UNICODE);
        }

        try {
            $stockKey = "inventory_stock_{$productId}";

            if (!Cache::has($stockKey)) {
                Cache::lock("lock:init_stock_{$productId}", 10)->block(5, function () use ($stockKey, $productId) {
                    if (!Cache::has($stockKey)) {
                        $inv = DB::table('inventories')->where('product_id', $productId)->value('quantity');
                        Cache::forever($stockKey, $inv ?? 0);
                        Log::channel('checkout_stock')->info("تم تهيئة كاش المخزن للمنتج {$productId} بالقيمة الفعالة: {$inv}");
                    }
                });
            }

            $newStock = Cache::decrement($stockKey);

            if ($newStock < 0) {
                Cache::increment($stockKey);
                $userLock->release();

                Log::channel('checkout_stock')->warning("محاولة شراء فاشلة للمنتج {$productId} - المخزون في الكاش غير كافٍ.");

                return response()->json(['message' => 'عذراً، نفد المخزون.'], 400, [], JSON_UNESCAPED_UNICODE);
            }

            $order = DB::transaction(function () use ($productId, $userId) {
                $product = Product::find($productId);

                return Order::create([
                    'user_id' => auth()->id() ?? 1,
                    'status' => 'pending',
                    'total_amount' => $product->price,
                ]);
            });

            if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
                Cache::repository(Cache::getStore())->getRedis()->sadd('pending_sync_inventories', $productId);
            } else {
                $pendingSync = Cache::get('pending_sync_inventories', []);
                if (!in_array($productId, $pendingSync)) {
                    $pendingSync[] = $productId;
                    Cache::put('pending_sync_inventories', $pendingSync, 3600);
                }
            }

            ProcessOrderInvoice::dispatch($order)->onQueue('low');

            $userLock->release();

            Log::channel('checkout_stock')->info("عملية شراء ناجحة للطلب رقم: {$order->id} - المنتج: {$productId} - المخزون المتبقي في الكاش: {$newStock}");

            return response()->json([
                'status' => 'success',
                'order_id' => $order->id,
                'remaining_cached_stock' => $newStock
            ], 200, [], JSON_UNESCAPED_UNICODE);

        } catch (\Exception $e) {
            $userLock->release();

            Log::channel('checkout_stock')->error("خطأ استثنائي أثناء الـ Checkout للمنتج {$productId}: " . $e->getMessage());

            return response()->json([
                'message' => 'حدث خطأ أثناء معالجة الطلب السريع.',
                'error' => $e->getMessage()
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    public function show(Order $order)
    {
        return response()->json($order->load('items'), 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function destroy(Order $order)
    {
        DB::transaction(function () use ($order) {
            $order->items()->delete();
            $order->delete();
        });

        return response()->json(['message' => 'تم حذف الطلب بنجاح.'], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function unsecureCheckout(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $productId = $request->input('product_id');
        $inventory = Inventory::where('product_id', $productId)->first();

        if (!$inventory || $inventory->quantity <= 0) {
            return response()->json(['message' => 'عذراً، المنتج نفد من المخزون.'], 400, [], JSON_UNESCAPED_UNICODE);
        }

        usleep(200000);

        $inventory->quantity -= 1;
        $inventory->save();

        $product = Product::find($productId);

        $order = Order::create([
            'user_id' => auth()->id() ?? 1,
            'status' => 'completed',
            'total_amount' => $product->price ?? 100,
        ]);

        return response()->json([
            'message' => 'تمت العملية بدون حماية إطلاقاً (وضع ما قبل الإصلاح).',
            'order_id' => $order->id,
            'remaining_stock' => $inventory->quantity
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function secureCheckout(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $productId = $request->input('product_id');
        $userId = auth()->id() ?? $request->ip();

        $userLock = Cache::lock("lock:user_secure_checkout_{$userId}", 5);

        if (!$userLock->get()) {
            return response()->json([
                'status' => 'locked',
                'message' => 'هناك عملية شراء قيد المعالجة حالياً، يرجى الانتظار وعدم تكرار النقر.'
            ], 429, [], JSON_UNESCAPED_UNICODE);
        }

        try {
            $inventory = DB::transaction(function () use ($productId) {
                $inventory = Inventory::where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                if (!$inventory || $inventory->quantity <= 0) {
                    return false;
                }

                usleep(200000);

                $inventory->quantity -= 1;
                $inventory->save();

                return $inventory;
            });

            if (!$inventory) {
                $userLock->release();
                return response()->json(['message' => 'عذراً، المنتج نفد من المخزون.'], 400, [], JSON_UNESCAPED_UNICODE);
            }

            $product = Product::find($productId);
            $order = Order::create([
                'user_id' => auth()->id() ?? 1,
                'status' => 'completed',
                'total_amount' => $product->price ?? 100,
            ]);

            $userLock->release();

            return response()->json([
                'message' => 'تمت العملية بأمان مزدوج: Distributed Lock للمستخدم و Pessimistic Locking للمخزن.',
                'order_id' => $order->id,
                'remaining_stock' => $inventory->quantity
            ], 200, [], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            $userLock->release();
            return response()->json(['message' => 'حدث خطأ في الخادم.', 'error' => $e->getMessage()], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    public function secureCheckoutWithWallet(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $productId = $request->input('product_id');
        $userId = auth()->id() ?? 1;

        $userLock = Cache::lock("lock:user_secure_checkout_{$userId}", 10);

        try {
            $result = $userLock->block(10, function () use ($productId, $userId) {
                return DB::transaction(function () use ($productId, $userId) {
                    $inventory = Inventory::where('product_id', $productId)
                        ->lockForUpdate()
                        ->first();

                    if (!$inventory || $inventory->quantity <= 0) {
                        return [
                            'success' => false,
                            'status_code' => 400,
                            'message' => 'عذراً، المنتج نفد من المخزون.'
                        ];
                    }

                    $product = Product::find($productId);
                    $productPrice = $product->price ?? 100;

                    $wallet = Wallet::where('user_id', $userId)
                        ->lockForUpdate()
                        ->first();

                    if (!$wallet) {
                        $wallet = Wallet::create([
                            'user_id' => $userId,
                            'balance' => 5000.00
                        ]);
                    }

                    if ($wallet->balance < $productPrice) {
                        return [
                            'success' => false,
                            'status_code' => 402,
                            'message' => 'رصيد المحفظة غير كافٍ.'
                        ];
                    }

                    usleep(20000);

                    $inventory->quantity -= 1;
                    $inventory->save();

                    $wallet->balance -= $productPrice;
                    $wallet->save();

                    $order = Order::create([
                        'user_id' => $userId,
                        'status' => 'completed',
                        'total_amount' => $productPrice,
                    ]);

                    return [
                        'success' => true,
                        'order_id' => $order->id,
                        'remaining_stock' => $inventory->quantity,
                        'remaining_balance' => $wallet->balance
                    ];
                });
            });

            if (!$result['success']) {
                return response()->json(['message' => $result['message']], $result['status_code'], [], JSON_UNESCAPED_UNICODE);
            }

            return response()->json([
                'message' => 'تمت العملية بنجاح وتوافق تام مع معايير ACID والمحفظة.',
                'order_id' => $result['order_id'],
                'remaining_stock' => $result['remaining_stock'],
                'remaining_wallet_balance' => $result['remaining_balance']
            ], 200, [], JSON_UNESCAPED_UNICODE);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'حدث خطأ غير متوقع في الخادم.',
                'error' => $e->getMessage()
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    public function checkout1(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $productId = $request->input('product_id');

        try {
            return DB::transaction(function () use ($productId) {
                $inventory = Inventory::where('product_id', $productId)->lockForUpdate()->first();

                if (!$inventory || $inventory->quantity <= 0) {
                    return response()->json(['message' => 'عذراً، المنتج نفد من المخزون.'], 400, [], JSON_UNESCAPED_UNICODE);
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
                ], 200, [], JSON_UNESCAPED_UNICODE);
            });

        } catch (Exception $e) {
            return response()->json([
                'message' => 'حدث خطأ أثناء معالجة الطلب، يرجى المحاولة مرة أخرى.',
                'error' => $e->getMessage()
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }
}
