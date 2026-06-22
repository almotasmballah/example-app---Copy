<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\Http;

class TestRaceCondition extends Command
{
    /**
     * اسم الأمر الذي ستكتبه في الطرفية لتشغيل الفحص.
     */
    protected $signature = 'test:race-condition';

    /**
     * وصف الأمر.
     */
    protected $description = 'محاكاة حالة السباق بإرسال طلبات متزامنة في نفس اللحظة';

    /**
     * تنفيذ الأمر.
     */
    public function handle()
    {
        $totalRequests = 50; // حدد عدد الطلبات المتزامنة هنا بسهولة
        
        $this->info("بدء فحص {$totalRequests} طلب متزامن بنفس الميكروثانية...");

        // توليد مصفوفة تحتوي على الوظائف المتزامنة ديناميكياً
        $tasks = array_fill(0, $totalRequests, function () {
            return Http::post(url('/api/orders/unsecure-checkout'), ['product_id' => 1]);
        });

        // تشغيل جميع الطلبات في نفس اللحظة برمجياً
        Concurrency::run($tasks);

        $this->info('تم انتهاء الطلبات بنجاح! اذهب الآن لجدول قاعدة البيانات وشاهد تشوه البيانات.');
    }
}
