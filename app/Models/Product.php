<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['name', 'price', 'description', 'initial_stock', 'current_stock'];

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
