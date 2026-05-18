<?php

use Illuminate\Support\Facades\Route;
use App\Models\Order;
use App\Jobs\InventoryAuditJob;
Route::get('/', function () {
    return view('welcome');
});

Route::get('/invoices', function () {
    return view('invoices/order');
});

Route::get('/test-invoice', function () {
    $order = Order::first(); // جلب أول طلب موجود لتجربة العرض
    return view('invoices.order', compact('order'));
});
Route::get('/run-audit', function () {
    InventoryAuditJob::dispatch();
    return "تم إرسال عملية الجرد إلى الطابور بنجاح!";
});
