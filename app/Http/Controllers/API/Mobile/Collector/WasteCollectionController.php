<?php

namespace App\Http\Controllers\API\Mobile\Collector;

use App\Http\Controllers\Controller;
use App\Models\WasteCollection;
use App\Models\WasteDelivery;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class WasteCollectionController extends Controller
{
    use ApiResponse;

    /**
     * Get list of collections (history)
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user->hasRole('collector')) {
            return $this->error('Unauthorized. Only collectors can access this endpoint.', 403);
        }

        $query = WasteCollection::query()
            ->where('collector_id', $user->id)
            ->with(['wasteDelivery.serviceAccount.area']);

        // Filter by status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Filter by date range
        if ($startDate = $request->input('start_date')) {
            $query->whereDate('collected_at', '>=', $startDate);
        }

        if ($endDate = $request->input('end_date')) {
            $query->whereDate('collected_at', '<=', $endDate);
        }

        $perPage = $request->input('per_page', 15);
        $collections = $query->orderByDesc('collected_at')->paginate($perPage);

        $data = $collections->getCollection()->map(function ($collection) {
            return [
                'id' => $collection->id,
                'waste_delivery_id' => $collection->waste_delivery_id,
                'status' => $collection->status,
                'collected_at' => $collection->collected_at?->toIso8601String(),
                'total_weight' => (float) $collection->total_weight,
                'evidence_photo_url' => $collection->evidence_photo_url ? Storage::url($collection->evidence_photo_url) : null,
                'note' => $collection->note,
                'service_account' => $collection->wasteDelivery?->serviceAccount ? [
                    'id' => $collection->wasteDelivery->serviceAccount->id,
                    'name' => $collection->wasteDelivery->serviceAccount->name,
                    'address' => $collection->wasteDelivery->serviceAccount->address,
                    'area' => $collection->wasteDelivery->serviceAccount->area ? [
                        'id' => $collection->wasteDelivery->serviceAccount->area->id,
                        'name' => $collection->wasteDelivery->serviceAccount->area->name,
                    ] : null,
                ] : null,
            ];
        });

        return $this->ok([
            'collections' => $data,
            'meta' => [
                'current_page' => $collections->currentPage(),
                'last_page' => $collections->lastPage(),
                'per_page' => $collections->perPage(),
                'total' => $collections->total(),
            ],
        ]);
    }

    /**
     * Create a new waste collection (input data sampah)
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if (!$user->hasRole('collector')) {
            return $this->error('Unauthorized. Only collectors can access this endpoint.', 403);
        }

        $validator = Validator::make($request->all(), [
            'waste_delivery_id' => 'required|exists:waste_deliveries,id',
            'waste_carry_id' => 'nullable|exists:waste_carries,id',
            'total_weight' => 'required|numeric|min:0',
            'evidence_photo' => 'nullable|image|max:5120', // 5MB max
            'note' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        // Check if delivery exists and is valid
        $delivery = WasteDelivery::find($request->waste_delivery_id);

        if (!$delivery) {
            return $this->error('Waste delivery not found.', 404);
        }

        // Check if collector is assigned to this delivery's area
        $hasAssignment = DB::table('collector_assignments as ca')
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

        // Check if collection already exists for this delivery
        $existingCollection = WasteCollection::where('waste_delivery_id', $request->waste_delivery_id)->first();

        if ($existingCollection) {
            return $this->error('Collection already exists for this delivery. Use update endpoint instead.', 409);
        }

        DB::beginTransaction();
        try {
            $data = [
                'waste_delivery_id' => $request->waste_delivery_id,
                'collector_id' => $user->id,
                'waste_carry_id' => $request->waste_carry_id,
                'collected_at' => now(),
                'status' => 'pending', // pending verification from admin
                'total_weight' => $request->total_weight,
                'note' => $request->note,
            ];

            // Handle photo upload
            if ($request->hasFile('evidence_photo')) {
                $file = $request->file('evidence_photo');
                $path = $file->store('waste-collections', 'public');
                $data['evidence_photo_url'] = $path;
            }

            $collection = WasteCollection::create($data);

            // Update delivery status to 'collected'
            $delivery->update(['status' => 'collected']);

            DB::commit();

            return $this->created([
                'id' => $collection->id,
                'waste_delivery_id' => $collection->waste_delivery_id,
                'status' => $collection->status,
                'collected_at' => $collection->collected_at?->toIso8601String(),
                'total_weight' => (float) $collection->total_weight,
                'evidence_photo_url' => $collection->evidence_photo_url ? Storage::url($collection->evidence_photo_url) : null,
                'note' => $collection->note,
            ], 'Collection created successfully. Waiting for admin verification.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Failed to create collection: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get single collection detail
     */
    public function show(Request $request, string $id)
    {
        $user = $request->user();

        if (!$user->hasRole('collector')) {
            return $this->error('Unauthorized. Only collectors can access this endpoint.', 403);
        }

        $collection = WasteCollection::with([
            'wasteDelivery.serviceAccount.area.parent',
            'wasteDelivery.wasteDeliveryItems.waste',
            'wasteDelivery.wasteDeliveryItems.pocketSize'
        ])
        ->where('collector_id', $user->id)
        ->find($id);

        if (!$collection) {
            return $this->error('Collection not found.', 404);
        }

        $data = [
            'id' => $collection->id,
            'waste_delivery_id' => $collection->waste_delivery_id,
            'waste_carry_id' => $collection->waste_carry_id,
            'status' => $collection->status,
            'collected_at' => $collection->collected_at?->toIso8601String(),
            'total_weight' => (float) $collection->total_weight,
            'evidence_photo_url' => $collection->evidence_photo_url ? Storage::url($collection->evidence_photo_url) : null,
            'note' => $collection->note,
            'delivery' => $collection->wasteDelivery ? [
                'id' => $collection->wasteDelivery->id,
                'status' => $collection->wasteDelivery->status,
                'scheduled_at' => $collection->wasteDelivery->scheduled_at?->toIso8601String(),
                'total_amount' => (float) $collection->wasteDelivery->total_amount,
                'service_account' => $collection->wasteDelivery->serviceAccount ? [
                    'id' => $collection->wasteDelivery->serviceAccount->id,
                    'name' => $collection->wasteDelivery->serviceAccount->name,
                    'address' => $collection->wasteDelivery->serviceAccount->address,
                    'contact_phone' => $collection->wasteDelivery->serviceAccount->contact_phone,
                    'area' => $collection->wasteDelivery->serviceAccount->area ? [
                        'id' => $collection->wasteDelivery->serviceAccount->area->id,
                        'name' => $collection->wasteDelivery->serviceAccount->area->name,
                        'parent' => $collection->wasteDelivery->serviceAccount->area->parent ? [
                            'id' => $collection->wasteDelivery->serviceAccount->area->parent->id,
                            'name' => $collection->wasteDelivery->serviceAccount->area->parent->name,
                        ] : null,
                    ] : null,
                ] : null,
                'items' => $collection->wasteDelivery->wasteDeliveryItems->map(function ($item) {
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
            ] : null,
        ];

        return $this->ok($data);
    }

    /**
     * Update collection (e.g., add photo or note)
     */
    public function update(Request $request, string $id)
    {
        $user = $request->user();

        if (!$user->hasRole('collector')) {
            return $this->error('Unauthorized. Only collectors can access this endpoint.', 403);
        }

        $collection = WasteCollection::where('collector_id', $user->id)->find($id);

        if (!$collection) {
            return $this->error('Collection not found.', 404);
        }

        // Only allow updates if status is 'pending'
        if ($collection->status !== 'pending') {
            return $this->error('Cannot update collection with status: ' . $collection->status, 400);
        }

        $validator = Validator::make($request->all(), [
            'total_weight' => 'sometimes|numeric|min:0',
            'evidence_photo' => 'nullable|image|max:5120',
            'note' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        $data = [];

        if ($request->has('total_weight')) {
            $data['total_weight'] = $request->total_weight;
        }

        if ($request->has('note')) {
            $data['note'] = $request->note;
        }

        // Handle photo upload
        if ($request->hasFile('evidence_photo')) {
            // Delete old photo if exists
            if ($collection->evidence_photo_url && Storage::disk('public')->exists($collection->evidence_photo_url)) {
                Storage::disk('public')->delete($collection->evidence_photo_url);
            }

            $file = $request->file('evidence_photo');
            $path = $file->store('waste-collections', 'public');
            $data['evidence_photo_url'] = $path;
        }

        $collection->update($data);

        return $this->ok([
            'id' => $collection->id,
            'waste_delivery_id' => $collection->waste_delivery_id,
            'status' => $collection->status,
            'collected_at' => $collection->collected_at?->toIso8601String(),
            'total_weight' => (float) $collection->total_weight,
            'evidence_photo_url' => $collection->evidence_photo_url ? Storage::url($collection->evidence_photo_url) : null,
            'note' => $collection->note,
        ], 'Collection updated successfully.');
    }
}
