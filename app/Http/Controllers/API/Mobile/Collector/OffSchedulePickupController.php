<?php

namespace App\Http\Controllers\API\Mobile\Collector;

use App\Http\Controllers\Controller;
use App\Models\WasteDelivery;
use App\Services\OffSchedulePickupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OffSchedulePickupController extends Controller
{
    public function __construct(private OffSchedulePickupService $service)
    {
    }

    public function index(Request $request)
    {
        $collector = $request->user();

        $query = WasteDelivery::with(['serviceAccount.area', 'serviceAccount.user'])
            ->where('pickup_type', 'request')
            ->where('assigned_collector_id', $collector->id)
            ->orderByDesc('requested_at');

        if ($status = $request->input('status')) {
            $query->where('request_status', $status);
        }

        $pickups = $query->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $pickups->getCollection()->map(fn ($delivery) => $this->transform($delivery)),
            'meta' => [
                'current_page' => $pickups->currentPage(),
                'last_page' => $pickups->lastPage(),
                'per_page' => $pickups->perPage(),
                'total' => $pickups->total(),
            ],
        ]);
    }

    public function show(Request $request, int $id)
    {
        $delivery = $this->getCollectorDelivery($request->user()->id, $id);

        return response()->json([
            'success' => true,
            'data' => $this->transform($delivery->load(['serviceAccount.area', 'serviceAccount.user'])),
        ]);
    }

    public function complete(Request $request, int $id)
    {
        $delivery = $this->getCollectorDelivery($request->user()->id, $id);

        $data = $request->validate([
            'bag_count' => 'required|integer|min:0',
            'photo' => 'required|string',
            'collector_notes' => 'nullable|string',
            'extra_fee' => 'nullable|numeric|min:0',
        ]);

        $photoPath = $this->storePhoto($data['photo'], $delivery->id);

        $updated = $this->service->collectorSubmit($delivery, [
            'bag_count' => $data['bag_count'],
            'collector_notes' => $data['collector_notes'] ?? null,
            'extra_fee' => $data['extra_fee'] ?? null,
            'photo_path' => $photoPath,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pickup berhasil diperbarui dan menunggu konfirmasi warga',
            'data' => $this->transform($updated),
        ]);
    }

    public function skip(Request $request, int $id)
    {
        $delivery = $this->getCollectorDelivery($request->user()->id, $id);

        $data = $request->validate([
            'reason' => 'required|string',
            'notes' => 'nullable|string',
        ]);

        $delivery->update([
            'status' => 'cancelled',
            'request_status' => 'rejected',
            'rejection_reason' => $data['reason'],
            'collector_notes' => $data['notes'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Request dibatalkan oleh kolektor',
            'data' => $this->transform($delivery->fresh()),
        ]);
    }

    protected function getCollectorDelivery(int $collectorId, int $deliveryId): WasteDelivery
    {
        return WasteDelivery::where('pickup_type', 'request')
            ->where('id', $deliveryId)
            ->where('assigned_collector_id', $collectorId)
            ->firstOrFail();
    }

    protected function transform(WasteDelivery $delivery): array
    {
        return [
            'id' => $delivery->id,
            'service_account' => [
                'id' => $delivery->serviceAccount?->id,
                'name' => $delivery->serviceAccount?->name,
                'address' => $delivery->serviceAccount?->address,
                'latitude' => $delivery->serviceAccount?->latitude,
                'longitude' => $delivery->serviceAccount?->longitude,
                'resident_name' => $delivery->serviceAccount?->user?->name,
                'phone_number' => $delivery->serviceAccount?->contact_phone ?? $delivery->serviceAccount?->user?->phone_number,
            ],
            'requested_pickup_date' => optional($delivery->requested_pickup_date)->toDateString(),
            'requested_pickup_time' => $delivery->requested_pickup_time
                ? substr($delivery->requested_pickup_time, 0, 5)
                : null,
            'bag_count' => $delivery->bag_count,
            'unit_price' => $delivery->unit_price_snapshot,
            'base_amount' => $delivery->base_amount,
            'extra_fee' => $delivery->extra_fee,
            'total_amount' => $delivery->total_amount,
            'request_status' => $delivery->request_status,
            'photo_url' => $delivery->photo_url ? Storage::url($delivery->photo_url) : null,
            'collector_notes' => $delivery->collector_notes,
            'resident_note' => $delivery->resident_note,
        ];
    }

    protected function storePhoto(string $base64Image, int $deliveryId): string
    {
        $image = preg_replace('#^data:image/\w+;base64,#i', '', $base64Image);
        $image = str_replace(' ', '+', $image);

        $imageName = 'off_schedule_' . $deliveryId . '_' . time() . '.jpg';

        Storage::disk('public')->put('pickups/' . $imageName, base64_decode($image));

        return 'pickups/' . $imageName;
    }
}
