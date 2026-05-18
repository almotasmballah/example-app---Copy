<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessOrderInvoice;
use App\Models\Order;
use Illuminate\Http\Request;

abstract class Controller
{
public function checkout(Request $request)
{
    $order = Order::create($request->all());


    ProcessOrderInvoice::dispatch($order)->onQueue('high');

    return response()->json(['message' => 'Order placed successfully!']);
}}
