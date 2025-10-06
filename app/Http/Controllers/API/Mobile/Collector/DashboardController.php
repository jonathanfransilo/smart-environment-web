<?php

namespace App\Http\Controllers\API\Mobile\Collector;

use App\Http\Controllers\Controller;
use App\Models\CollectorAssignment;
use App\Models\WasteCollection;
use App\Models\WasteDelivery;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    use ApiResponse;

    /**
     * Get collector dashboard with today's tasks and statistics
     */
    public function __invoke(Request $request)
    {
        $user = $request->user();

        // Check if user is a collector
        if (!$user->hasRole('collector')) {
            return $this->error('Unauthorized. Only collectors can access this endpoint.', 403);
        }

        $today = Carbon::today();
        $dayOfWeek = $today->format('l'); // Monday, Tuesday, etc.

        // Get today's assignments
        $todayAssignments = CollectorAssignment::query()
            ->where('user_id', $user->id)
            ->where('start_date', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', $today);
            })
            ->with(['schedule.area.parent'])
            ->whereHas('schedule', function ($q) use ($dayOfWeek) {
                $q->where('day_of_week', $dayOfWeek);
            })
            ->get();

        // Get deliveries for today based on assignments
        $areaIds = $todayAssignments->pluck('schedule.area_id')->filter()->unique()->toArray();

        $todayDeliveries = WasteDelivery::query()
            ->whereIn('status', ['scheduled', 'on_progress'])
            ->whereDate('scheduled_at', $today)
            ->whereHas('serviceAccount', function ($q) use ($areaIds) {
                $q->whereIn('area_id', $areaIds);
            })
            ->with(['serviceAccount.area', 'user'])
            ->get();

        // Statistics
        $stats = [
            'total_assignments' => $todayAssignments->count(),
            'total_deliveries' => $todayDeliveries->count(),
            'completed_today' => WasteCollection::query()
                ->where('collector_id', $user->id)
                ->whereDate('collected_at', $today)
                ->where('status', 'verified')
                ->count(),
            'pending_collections' => $todayDeliveries->where('status', 'scheduled')->count(),
            'in_progress' => $todayDeliveries->where('status', 'on_progress')->count(),
        ];

        // Recent collections (last 7 days)
        $recentCollections = WasteCollection::query()
            ->where('collector_id', $user->id)
            ->with(['wasteDelivery.serviceAccount'])
            ->orderByDesc('collected_at')
            ->limit(10)
            ->get()
            ->map(function ($collection) {
                return [
                    'id' => $collection->id,
                    'waste_delivery_id' => $collection->waste_delivery_id,
                    'status' => $collection->status,
                    'collected_at' => $collection->collected_at?->toIso8601String(),
                    'total_weight' => (float) $collection->total_weight,
                    'service_account' => $collection->wasteDelivery?->serviceAccount ? [
                        'id' => $collection->wasteDelivery->serviceAccount->id,
                        'name' => $collection->wasteDelivery->serviceAccount->name,
                        'address' => $collection->wasteDelivery->serviceAccount->address,
                    ] : null,
                ];
            });

        // Map assignments to areas
        $areas = $todayAssignments->map(function ($assignment) {
            return [
                'assignment_id' => $assignment->id,
                'area' => $assignment->schedule?->area ? [
                    'id' => $assignment->schedule->area->id,
                    'name' => $assignment->schedule->area->name,
                    'level' => $assignment->schedule->area->level,
                    'parent' => $assignment->schedule->area->parent ? [
                        'id' => $assignment->schedule->area->parent->id,
                        'name' => $assignment->schedule->area->parent->name,
                    ] : null,
                ] : null,
                'schedule' => [
                    'id' => $assignment->schedule->id,
                    'day_of_week' => $assignment->schedule->day_of_week,
                    'pickup_time' => $assignment->schedule->pickup_time,
                ],
            ];
        })->values();

        return $this->ok([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'today' => [
                'date' => $today->toDateString(),
                'day' => $dayOfWeek,
            ],
            'statistics' => $stats,
            'areas' => $areas,
            'recent_collections' => $recentCollections,
        ]);
    }
}
