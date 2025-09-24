<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WasteCarry extends Model
{
    use HasFactory;

    protected $fillable = [
        'operator_id','vehicle_plate','carried_at','origin','destination_id','total_weight','note'
    ];
}
