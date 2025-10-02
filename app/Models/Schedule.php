<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = ['area_id','day_of_week','pickup_time'];

    protected $casts = [
        'pickup_time' => 'datetime:H:i:s',
    ];

    public function area()
    {
        return $this->belongsTo(Area::class);
    }
}
