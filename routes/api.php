<?php

use App\Http\Controllers\LoadBalancerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrderController;
use App\Jobs\InventoryAuditJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


// $currentPort = $_SERVER['SERVER_PORT'] ?? 8000;


// Route::get('/user', function (Request $request) {
//     return $request->user();
//     //
// })->middleware('auth:sanctum');


// if ($currentPort == 8000) {
//     Route::post('/products', [LoadBalancerController::class, 'handleRequest']);
// } else {
//     Route::post('/products', [ProductController::class, 'store']);
// }

Route::apiResource('products', ProductController::class)->except(['store']);



Route::post('/inventory/update-stock/{productId}', [InventoryController::class, 'updateStock']);
Route::apiResource('inventory', InventoryController::class);

//Route::post('/orders/checkout', [OrderController::class, 'checkout']);
Route::post('orders/checkout', [OrderController::class, 'checkout'])->middleware('throttle:checkout_capacity');
Route::post('orders/checkout1', [OrderController::class, 'checkout1'])->middleware('throttle:checkout_capacity');

Route::post('/buy/{id}', [OrderController::class, 'buy']);
Route::apiResource('orders', OrderController::class);
Route::post('/orders/secure-checkout', [OrderController::class, 'secureCheckout']);
Route::post('/orders/unsecure-checkout', [OrderController::class, 'unsecureCheckout']);
Route::post('/orders/ASID', [OrderController::class, 'secureCheckoutWithWallet']);

Route::get('/run-audit', function () {
    InventoryAuditJob::dispatch();
    return response()->json([
        'message' => 'Inventory Audit Job has been dispatched to the Queue!'
    ]);
});

Route::post('/admin/inventory/audit', function () {
    InventoryAuditJob::dispatch();
    return response()->json(['message' => 'بدأت عملية الجرد في الخلفية']);
});
