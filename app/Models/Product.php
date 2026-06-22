<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['name', 'price', 'description', 'initial_stock', 'current_stock'];

    // 1. علاقة المبيعات (موجودة لديك بالفعل)
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // 2. 🔥 الإضافة المطلوبة والحل السحري للمشكلة:
    public function inventory()
    {
        // افترضت هنا أن اسم الموديل الخاص بالمخزون هو Inventory وعلاقته HasOne مع المنتج
        return $this->hasOne(Inventory::class); 
    }
}