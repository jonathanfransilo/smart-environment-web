<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CollectorAssignment extends Model
{
    use HasFactory;

    protected $fillable = ['user_id','schedule_id','rw_id','start_date','end_date'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    public function rw()
    {
        return $this->belongsTo(Rw::class);
    }

    // Helper untuk akses area melalui schedule
    public function getAreaAttribute()
    {
        return $this->schedule?->area;
    }
}
