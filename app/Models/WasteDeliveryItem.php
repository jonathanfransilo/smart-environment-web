<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WasteDeliveryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'waste_delivery_id','waste_id','pocket_size_id','quantity','unit_price','total_price'
    ];
}
