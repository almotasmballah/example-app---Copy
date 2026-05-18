<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Exception;

class InventoryAuditJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    
    public $tries = 3;

   
    public $timeout = 600;

    public function __construct()
    {
    }

    public function handle()
    {
        Log::info("=== بدء عملية الجرد والمطابقة الكثيفة للمنتجات على دفعات ===");

        try {

            Product::withSum('orderItems as total_sales_qty', 'quantity')
                ->chunk(100, function ($products) {

                    Log::info("جاري معالجة دفعة جديدة تحتوي على: " . $products->count() . " منتج.");

                    foreach ($products as $product) {
                        $totalSales = $product->total_sales_qty ?? 0;

                        $product->update([
                            'current_stock' => ($product->initial_stock ?? 0) - $totalSales
                        ]);

                        Log::info("Audit: " . $product->name . " | Initial: " . ($product->initial_stock ?? 0) . " | Sales: " . $totalSales . " | New Stock: " . $product->current_stock);
                    }

                });

            Notification::route('mail', 'admin@example.com')->notify(new \App\Notifications\InventoryAuditCompleted());

            Log::info("=== تم الانتهاء من جرد وتحديث كافة المنتجات بنجاح ودون إجهاد للموارد ===");

        } catch (Exception $e) {
            Log::error("خطأ أثناء تنفيذ جرد المخزون: " . $e->getMessage());
            throw $e; 
        }
    }

//     public function handle()
// {
//     Log::info("=== بدء الجرد التقليدي (قبل التحسين) ===");
    
//     $products = \App\Models\Product::all(); 

//     foreach ($products as $product) {
//         $totalSales = $product->orderItems()->sum('quantity'); // N+1 Query Problem
//         $product->update([
//             'current_stock' => ($product->initial_stock ?? 0) - $totalSales
//         ]);
//     }
// }
}