<?php

namespace App\Http\Controllers\API\Mobile\Collector;

use App\Http\Controllers\Controller;
use App\Models\WasteDelivery;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeliveryController extends Controller
{
    use ApiResponse;

    /**
     * Update delivery status (start pickup, complete, cancel)
     */
    public function updateStatus(Request $request, string $id)
    {
        $user = $request->user();

        if (!$user->hasRole('collector')) {
            return $this->error('Unauthorized. Only collectors can access this endpoint.', 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:on_progress,collected,cancelled',
            'note' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        $delivery = WasteDelivery::with('serviceAccount')->find($id);

        if (!$delivery) {
            return $this->error('Delivery not found.', 404);
        }

        // Verify collector is assigned to this area
        $hasAssignment = \DB::table('collector_assignments as ca')
            ->join('schedules as s', 'ca.schedule_id', '=', 's.id')
            ->join('service_accounts as sa', 's.area_id', '=', 'sa.area_id')
            ->where('ca.user_id', $user->id)
            ->where('sa.id', $delivery->service_account_id)
            ->where('ca.start_date', '<=', now())
            ->where(function ($q) {
                $q->whereNull('ca.end_date')
                  ->orWhere('ca.end_date', '>=', now());
            })
            ->exists();

        if (!$hasAssignment) {
            return $this->error('You are not assigned to collect from this area.', 403);
        }

        // Status transition validation
        $allowedTransitions = [
            'scheduled' => ['on_progress', 'cancelled'],
            'on_progress' => ['collected', 'cancelled'],
        ];

        if (!isset($allowedTransitions[$delivery->status]) || 
            !in_array($request->status, $allowedTransitions[$delivery->status])) {
            return $this->error(
                "Cannot change status from '{$delivery->status}' to '{$request->status}'",
                400
            );
        }

        $delivery->status = $request->status;

        if ($request->has('note')) {
            $delivery->note = $request->note;
        }

        $delivery->save();

        return $this->ok([
            'id' => $delivery->id,
            'status' => $delivery->status,
            'scheduled_at' => $delivery->scheduled_at?->toIso8601String(),
            'note' => $delivery->note,
            'service_account' => [
                'id' => $delivery->serviceAccount->id,
                'name' => $delivery->serviceAccount->name,
                'address' => $delivery->serviceAccount->address,
            ],
        ], 'Delivery status updated successfully.');
    }

    /**
     * Get delivery detail
     */
    public function show(Request $request, string $id)
    {
        $user = $request->user();

        if (!$user->hasRole('collector')) {
            return $this->error('Unauthorized. Only collectors can access this endpoint.', 403);
        }

        $delivery = WasteDelivery::with([
            'serviceAccount.area.parent',
            'wasteDeliveryItems.waste',
            'wasteDeliveryItems.pocketSize',
            'wasteCollections'
        ])->find($id);

        if (!$delivery) {
            return $this->error('Delivery not found.', 404);
        }

        return $this->ok([
            'id' => $delivery->id,
            'status' => $delivery->status,
            'scheduled_at' => $delivery->scheduled_at?->toIso8601String(),
            'total_amount' => (float) $delivery->total_amount,
            'note' => $delivery->note,
            'service_account' => [
                'id' => $delivery->serviceAccount->id,
                'name' => $delivery->serviceAccount->name,
                'address' => $delivery->serviceAccount->address,
                'contact_phone' => $delivery->serviceAccount->contact_phone,
                'latitude' => $delivery->serviceAccount->latitude,
                'longitude' => $delivery->serviceAccount->longitude,
                'area' => $delivery->serviceAccount->area ? [
                    'id' => $delivery->serviceAccount->area->id,
                    'name' => $delivery->serviceAccount->area->name,
                    'parent' => $delivery->serviceAccount->area->parent ? [
                        'id' => $delivery->serviceAccount->area->parent->id,
                        'name' => $delivery->serviceAccount->area->parent->name,
                    ] : null,
                ] : null,
            ],
            'items' => $delivery->wasteDeliveryItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'total_price' => (float) $item->total_price,
                    'waste' => [
                        'id' => $item->waste->id,
                        'category' => $item->waste->category,
                        'code' => $item->waste->code,
                    ],
                    'pocket_size' => [
                        'id' => $item->pocketSize->id,
                        'name' => $item->pocketSize->name,
                    ],
                ];
            })->values(),
            'collection' => $delivery->wasteCollections->first() ? [
                'id' => $delivery->wasteCollections->first()->id,
                'status' => $delivery->wasteCollections->first()->status,
                'collected_at' => $delivery->wasteCollections->first()->collected_at?->toIso8601String(),
                'total_weight' => (float) $delivery->wasteCollections->first()->total_weight,
            ] : null,
        ]);
    }
}
