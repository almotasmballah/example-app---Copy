<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Motasm Olian',
            'email' => 'admin@example.com',
        ]);


        $product1 = Product::create([
            'name' => 'Laptop HP',
            'price' => 1200.00,
            'initial_stock' => 100,
            'current_stock' => 0,
        ]);

        $product2 = Product::create([
            'name' => 'Wireless Mouse',
            'price' => 25.00,
            'initial_stock' => 200,
            'current_stock' => 0,
        ]);
        Inventory::create([
            'product_id' => 1,
            'quantity' => 600,
            'version' => 0,
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'total_amount' => 1250.00,
            'status' => 'completed',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product1->id,
            'quantity' => 10,
            'price' => 1200.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product2->id,
            'quantity' => 50,
            'price' => 25.00,
        ]);
    }
}
