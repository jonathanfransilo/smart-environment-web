<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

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

    /**
     * Check if collector has conflicting assignment on same day/area
     * 
     * @param int $userId
     * @param int $scheduleId
     * @param string $startDate
     * @param string|null $endDate
     * @param int|null $excludeId
     * @return array|null Array with conflict details if found, null otherwise
     */
    public static function checkConflict($userId, $scheduleId, $startDate, $endDate = null, $excludeId = null)
    {
        // Get the schedule details to check day_of_week and area
        $newSchedule = Schedule::with('area')->findOrFail($scheduleId);
        $newDayOfWeek = $newSchedule->day_of_week;
        $newAreaId = $newSchedule->area_id;
        
        $startDate = Carbon::parse($startDate);
        $endDate = $endDate ? Carbon::parse($endDate) : null;
        
        // Find existing assignments for this collector
        $query = self::where('user_id', $userId)
            ->with(['schedule.area']);
            
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        $existingAssignments = $query->get();
        
        foreach ($existingAssignments as $existing) {
            // Check if schedules are on the same day of week
            if ($existing->schedule->day_of_week !== $newDayOfWeek) {
                continue;
            }
            
            // Check date overlap
            $existingStart = Carbon::parse($existing->start_date);
            $existingEnd = $existing->end_date ? Carbon::parse($existing->end_date) : null;
            
            // Check if date ranges overlap
            $hasOverlap = false;
            
            if ($existingEnd === null && $endDate === null) {
                // Both are ongoing
                $hasOverlap = true;
            } elseif ($existingEnd === null) {
                // Existing is ongoing, new has end date
                $hasOverlap = $existingStart->lte($endDate);
            } elseif ($endDate === null) {
                // New is ongoing, existing has end date
                $hasOverlap = $startDate->lte($existingEnd);
            } else {
                // Both have end dates
                $hasOverlap = $startDate->lte($existingEnd) && $endDate->gte($existingStart);
            }
            
            if ($hasOverlap) {
                // Determine if same or different area for better error message
                $isSameArea = $existing->schedule->area_id === $newAreaId;
                
                return [
                    'conflict' => true,
                    'existing_assignment' => $existing,
                    'collector_name' => $existing->user->name,
                    'day' => $newDayOfWeek,
                    'existing_area' => $existing->schedule->area->name,
                    'new_area' => $newSchedule->area->name,
                    'is_same_area' => $isSameArea,
                    'existing_start' => $existing->start_date->format('d M Y'),
                    'existing_end' => $existing->end_date ? $existing->end_date->format('d M Y') : 'Tidak terbatas',
                ];
            }
        }
        
        return null;
    }
}
