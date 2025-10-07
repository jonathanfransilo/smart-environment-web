<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WasteDelivery extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'service_account_id','user_id','status','scheduled_at','note','total_amount'
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'total_amount' => 'float',
    ];

    public function serviceAccount()
    {
        return $this->belongsTo(ServiceAccount::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function wasteDeliveryItems()
    {
        return $this->hasMany(WasteDeliveryItem::class);
    }

    public function wasteCollections()
    {
        return $this->hasMany(WasteCollection::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
