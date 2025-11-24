<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WasteDelivery;
use App\Services\OffSchedulePickupService;
use Illuminate\Http\Request;

class OffSchedulePickupController extends Controller
{
    public function __construct(private OffSchedulePickupService $service)
    {
    }

    public function index(Request $request)
    {
        $query = WasteDelivery::with(['serviceAccount.area', 'assignedCollector', 'invoice'])
            ->where('pickup_type', 'request')
            ->latest('requested_at');

        if ($status = $request->input('status')) {
            $query->where('request_status', $status);
        }

        if ($search = $request->input('search')) {
            $query->whereHas('serviceAccount', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $deliveries = $query->paginate(20)->withQueryString();

        return view('admin.off_schedule_pickups.index', compact('deliveries'));
    }

    public function show(int $id)
    {
        $delivery = WasteDelivery::with(['serviceAccount.area', 'serviceAccount.user', 'assignedCollector', 'invoice'])
            ->where('pickup_type', 'request')
            ->findOrFail($id);

        $collectors = User::role('collector')->get(['id', 'name']);

        return view('admin.off_schedule_pickups.show', compact('delivery', 'collectors'));
    }

    public function assignCollector(Request $request, int $id)
    {
        $delivery = $this->findDelivery($id);

        $data = $request->validate([
            'collector_id' => 'required|exists:users,id',
            'bag_count' => 'nullable|integer|min:0',
            'extra_fee' => 'nullable|numeric|min:0',
        ]);

        $collector = User::findOrFail($data['collector_id']);

        $this->service->assignCollector(
            $delivery,
            $collector,
            $data['bag_count'] ?? null,
            $data['extra_fee'] ?? null
        );

        return back()->with('success', 'Kolektor berhasil ditugaskan.');
    }

    public function updateCost(Request $request, int $id)
    {
        $delivery = $this->findDelivery($id);

        $data = $request->validate([
            'bag_count' => 'required|integer|min:0',
            'extra_fee' => 'nullable|numeric|min:0',
        ]);

        $this->service->updateCosts($delivery, $data['bag_count'], $data['extra_fee'] ?? null);

        return back()->with('success', 'Perkiraan biaya berhasil diperbarui.');
    }

    public function reject(Request $request, int $id)
    {
        $delivery = $this->findDelivery($id);

        $data = $request->validate([
            'reason' => 'required|string|min:10',
        ]);

        $this->service->reject($delivery, $data['reason']);

        return redirect()->route('admin.off-schedule-pickups.index')
            ->with('success', 'Request berhasil ditolak.');
    }

    protected function findDelivery(int $id): WasteDelivery
    {
        return WasteDelivery::where('pickup_type', 'request')->findOrFail($id);
    }
}
