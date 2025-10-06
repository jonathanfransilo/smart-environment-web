<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WasteCollection extends Model
{
    use HasFactory;

    protected $fillable = [
        'waste_delivery_id','collector_id','waste_carry_id','collected_at','status','total_weight','evidence_photo_url','note'
    ];

    protected $casts = [
        'collected_at' => 'datetime',
        'total_weight' => 'float',
    ];

    public function wasteDelivery()
    {
        return $this->belongsTo(WasteDelivery::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function wasteCarry()
    {
        return $this->belongsTo(WasteCarry::class);
    }
}
