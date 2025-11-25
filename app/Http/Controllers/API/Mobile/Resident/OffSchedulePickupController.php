<?php

namespace App\Http\Controllers\API\Mobile\Resident;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\WasteDelivery;
use App\Services\OffSchedulePickupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OffSchedulePickupController extends Controller
{
    public function __construct(private OffSchedulePickupService $service)
    {
    }

    /**
     * Get pricing info including off-schedule surcharge
     * Allows resident to see additional fee before creating request
     */
    public function getPricingInfo()
    {
        $settings = AppSetting::first();
        $surcharge = (float) ($settings?->off_schedule_surcharge ?? 0);

        return response()->json([
            'success' => true,
            'data' => [
                'off_schedule_surcharge' => $surcharge,
                'surcharge_label' => 'Biaya tambahan pickup di luar jadwal',
                'note' => 'Biaya ini akan ditambahkan ke total tagihan Anda untuk setiap request pickup di luar jadwal.',
            ],
        ]);
    }

    public function index(Request $request)
    {
        $resident = $request->user();

        $query = WasteDelivery::with(['serviceAccount.area', 'assignedCollector', 'invoice'])
            ->whereHas('serviceAccount', function ($q) use ($resident) {
                $q->where('user_id', $resident->id);
            })
            ->where('pickup_type', 'request')
            ->latest('requested_at');

        if ($status = $request->input('status')) {
            $query->where('request_status', $status);
        }

        $requests = $query->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $requests->getCollection()->map(fn ($delivery) => $this->transform($delivery)),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $resident = $request->user();

        $data = $request->validate([
            'service_account_id' => 'required|exists:service_accounts,id',
            'requested_pickup_date' => 'required|date|after_or_equal:today',
            'requested_pickup_time' => 'nullable|date_format:H:i',
            'resident_note' => 'nullable|string',
        ]);

        $delivery = $this->service->createRequest($resident, $data);

        return response()->json([
            'success' => true,
            'message' => 'Request pengambilan berhasil dikirim',
            'data' => $this->transform($delivery),
        ], 201);
    }

    public function show(Request $request, int $id)
    {
        $delivery = $this->getResidentDelivery($request->user()->id, $id);

        return response()->json([
            'success' => true,
            'data' => $this->transform($delivery->load(['invoice', 'assignedCollector', 'serviceAccount.area'])),
        ]);
    }

    public function confirm(Request $request, int $id)
    {
        $delivery = $this->getResidentDelivery($request->user()->id, $id);

        if ($delivery->request_status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Request ini belum dapat dikonfirmasi.',
            ]);
        }

        [$updatedDelivery, $invoice] = $this->service->markResidentConfirmation($delivery);

        return response()->json([
            'success' => true,
            'message' => 'Pickup dikonfirmasi, silakan lanjutkan pembayaran',
            'data' => array_merge(
                $this->transform($updatedDelivery),
                [
                    'invoice' => $invoice ? [
                        'id' => $invoice->id,
                        'invoice_number' => $invoice->invoice_number,
                        'status' => $invoice->status,
                        'total_amount' => $invoice->total_amount,
                    ] : null,
                ]
            ),
        ]);
    }

    protected function getResidentDelivery(int $residentId, int $deliveryId): WasteDelivery
    {
        return WasteDelivery::where('pickup_type', 'request')
            ->where('id', $deliveryId)
            ->whereHas('serviceAccount', function ($q) use ($residentId) {
                $q->where('user_id', $residentId);
            })
            ->firstOrFail();
    }

    protected function transform(WasteDelivery $delivery): array
    {
        return [
            'id' => $delivery->id,
            'service_account_id' => $delivery->service_account_id,
            'service_account_name' => $delivery->serviceAccount?->name,
            'address' => $delivery->serviceAccount?->address,
            'pickup_type' => $delivery->pickup_type,
            'request_status' => $delivery->request_status,
            'status' => $delivery->status,
            'bag_count' => $delivery->bag_count,
            'unit_price' => $delivery->unit_price_snapshot,
            'base_amount' => $delivery->base_amount,
            'extra_fee' => $delivery->extra_fee,
            'total_amount' => $delivery->total_amount,
            'requested_at' => optional($delivery->requested_at)->toIso8601String(),
            'requested_pickup_date' => optional($delivery->requested_pickup_date)->toDateString(),
            'requested_pickup_time' => $delivery->requested_pickup_time
                ? substr($delivery->requested_pickup_time, 0, 5)
                : null,
            'assigned_collector' => $delivery->assignedCollector?->only(['id', 'name']),
            'rejection_reason' => $delivery->rejection_reason,
            'photo_url' => $delivery->photo_url ? Storage::url($delivery->photo_url) : null,
            'invoice' => $delivery->invoice ? [
                'id' => $delivery->invoice->id,
                'status' => $delivery->invoice->status,
                'total_amount' => $delivery->invoice->total_amount,
            ] : null,
        ];
    }
}
