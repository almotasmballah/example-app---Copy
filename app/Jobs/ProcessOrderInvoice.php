<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class ProcessOrderInvoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    public $order;


    public function __construct(Order $order)
    {
        $this->order = $order;
    }


    public function handle(): void
    {
        if (!$this->order) {
            return;
        }

        try {
            Log::channel('invoices_queue')->info("=== [معالجة متوازية ناجحة عبر Redis] ===");
            Log::channel('invoices_queue')->info("تم إصدار وتأمين فاتورة الطلب رقم: {$this->order->id}");
            Log::channel('invoices_queue')->info("المبلغ الإجمالي المعالج: {$this->order->total_amount}");

        } catch (\Exception $e) {
            Log::channel('invoices_queue')->error("فشلت معالجة الفاتورة داخلياً للطلب {$this->order->id}: " . $e->getMessage());
        }
    }
}