<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WasteDelivery extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'service_account_id',
        'schedule_id',
        'pickup_date',
        'scheduled_at',
        'status',
        'confirmation_status',
        'confirmed_at',
        'collected_at',
        'completed_at',
        'resident_note',
        'collector_notes',
        'photo_url',
        'total_amount'
    ];

    protected $casts = [
        'pickup_date' => 'date',
        'scheduled_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'collected_at' => 'datetime',
        'completed_at' => 'datetime',
        'total_amount' => 'float',
    ];

    // Relations
    public function serviceAccount()
    {
        return $this->belongsTo(ServiceAccount::class);
    }

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    public function wasteDeliveryItems()
    {
        return $this->hasMany(WasteDeliveryItem::class);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    // Accessor untuk mendapatkan collector dari schedule assignment
    public function getCollectorAttribute()
    {
        if (!$this->schedule) {
            return null;
        }

        $assignment = $this->schedule
            ->collectorAssignments()
            ->where('start_date', '<=', $this->pickup_date)
            ->where(function($q) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', $this->pickup_date);
            })
            ->with('user')
            ->first();

        return $assignment?->user;
    }

    // Helper method untuk get collector_id
    public function getCollectorIdAttribute()
    {
        return $this->collector?->id;
    }
}
