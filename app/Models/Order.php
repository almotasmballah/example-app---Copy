<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    
    protected $fillable = ['user_id', 'total_amount'];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
    // الطلب يمتلك فاتورة واحدة فقط
public function invoice()
{
    return $this->hasOne(Invoice::class);
}
}   
