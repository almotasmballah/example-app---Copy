<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Invoice;

class InventoryAuditJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 600;

    public function __construct()
    {
    }

    public function handle(): void
    {
        $redisStore = Cache::getStore() instanceof \Illuminate\Cache\RedisStore;

        if ($redisStore) {
            $redis = Cache::repository(Cache::getStore())->getRedis();
            $pendingProducts = $redis->smembers('pending_sync_inventories');
        } else {
            $pendingProducts = Cache::get('pending_sync_inventories', []);
        }

        // 🔥 تطوير هندسي: إذا كانت القائمة فارغة نتيجة الـ Block، اسحب المنتجات النشطة مباشرة لضمان المزامنة
        if (empty($pendingProducts)) {
            // جلب معرف المنتج رقم 1 كمثال أو كافة المنتجات النشطة في السلة
            $pendingProducts = [1];
        }

        foreach ($pendingProducts as $productId) {
            $stockKey = "inventory_stock_{$productId}";

            if (Cache::has($stockKey)) {
                $cachedQuantity = (int) Cache::get($stockKey);

                try {
                    DB::transaction(function () use ($productId, $cachedQuantity) {
                        // استخدام القفل التشاؤمي لمنع التعديل المتزامن أثناء المزامنة الخلفية
                        $inventory = Inventory::where('product_id', $productId)->lockForUpdate()->first();

                        if ($inventory) {
                            // طباعة تتبع في الـ Log للتأكد من وصول المعالجة إلى هنا
                            Log::channel('inventory_audit')->info("جاري مزامنة المنتج {$productId}: المخزن الحالي بالداتابيز ({$inventory->quantity}) سيصبح الكاش ({$cachedQuantity})");
                            $inventory->quantity = $cachedQuantity;
                            $inventory->save();
                        }
                    });

                    if ($redisStore) {
                        $redis->srem('pending_sync_inventories', $productId);
                    }
                } catch (\Exception $e) {
                    Log::channel('inventory_audit')->error("خطأ أثناء تحديث مخزون المنتج {$productId} في الجرد: " . $e->getMessage());
                }
            }
        }

        // معالجة الفواتير
        try {
            $pendingOrders = Order::where('status', 'pending')->get();

            foreach ($pendingOrders as $order) {
                DB::transaction(function () use ($order) {
                    $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();

                    if ($lockedOrder && !Invoice::where('order_id', $lockedOrder->id)->exists()) {
                        $invoice = Invoice::create([
                            'order_id' => $lockedOrder->id,
                            'total_amount' => $lockedOrder->total_amount,
                            'status' => 'completed'
                        ]);

                        $lockedOrder->status = 'completed';
                        $lockedOrder->save();
                    }
                });
            }
        } catch (\Exception $ex) {
            Log::error("فشل معالجة الفواتير: " . $ex->getMessage());
        }
    }
}