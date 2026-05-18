<?php

namespace App\Jobs;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage; 
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
class ProcessOrderInvoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $order;

    public $tries = 3;

    public $timeout = 60;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function handle()
    {
        

        $pdf = Pdf::loadView('invoices.order', ['order' => $this->order]);


        $fileName = 'invoices/order_' . $this->order->id . '.pdf';
        
        $content = $pdf->output();
        Storage::disk('public')->put($fileName, $content);       
        Log::info("تم توليد الفاتورة للطلب رقم: " . $this->order->id);
    }
}
