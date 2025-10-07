<?php

namespace App\Http\Controllers\API\Mobile\Resident;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ComplaintController extends Controller
{
    use ApiResponse;

    /**
     * Get list of complaints for current user
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Complaint::query()
            ->where('user_id', $user->id)
            ->with(['serviceAccount', 'assignee:id,name']);

        // Filter by status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Filter by type
        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        // Filter by service account
        if ($serviceAccountId = $request->input('service_account_id')) {
            $query->where('service_account_id', $serviceAccountId);
        }

        $perPage = $request->input('per_page', 15);
        $complaints = $query->orderByDesc('created_at')->paginate($perPage);

        $data = $complaints->getCollection()->map(function ($complaint) {
            return [
                'id' => $complaint->id,
                'type' => $complaint->type,
                'description' => $complaint->description,
                'status' => $complaint->status,
                'evidence_photo_url' => $complaint->evidence_photo_url ? Storage::url($complaint->evidence_photo_url) : null,
                'service_account' => $complaint->serviceAccount ? [
                    'id' => $complaint->serviceAccount->id,
                    'name' => $complaint->serviceAccount->name,
                    'address' => $complaint->serviceAccount->address,
                ] : null,
                'assignee' => $complaint->assignee ? [
                    'id' => $complaint->assignee->id,
                    'name' => $complaint->assignee->name,
                ] : null,
                'created_at' => $complaint->created_at?->toIso8601String(),
                'updated_at' => $complaint->updated_at?->toIso8601String(),
            ];
        });

        return $this->ok([
            'complaints' => $data,
            'meta' => [
                'current_page' => $complaints->currentPage(),
                'last_page' => $complaints->lastPage(),
                'per_page' => $complaints->perPage(),
                'total' => $complaints->total(),
            ],
        ]);
    }

    /**
     * Create a new complaint
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'service_account_id' => 'nullable|exists:service_accounts,id',
            'type' => 'required|string|max:100',
            'description' => 'required|string|max:1000',
            'evidence_photo' => 'nullable|image|max:5120', // 5MB max
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        // If service_account_id is provided, verify it belongs to the user
        if ($request->service_account_id) {
            $serviceAccount = $user->serviceAccounts()->find($request->service_account_id);
            if (!$serviceAccount) {
                return $this->error('Service account not found or does not belong to you.', 404);
            }
        }

        $data = [
            'user_id' => $user->id,
            'service_account_id' => $request->service_account_id,
            'type' => $request->type,
            'description' => $request->description,
            'status' => 'open',
        ];

        // Handle photo upload
        if ($request->hasFile('evidence_photo')) {
            $file = $request->file('evidence_photo');
            $path = $file->store('complaints', 'public');
            $data['evidence_photo_url'] = $path;
        }

        $complaint = Complaint::create($data);

        return $this->created([
            'id' => $complaint->id,
            'type' => $complaint->type,
            'description' => $complaint->description,
            'status' => $complaint->status,
            'evidence_photo_url' => $complaint->evidence_photo_url ? Storage::url($complaint->evidence_photo_url) : null,
            'service_account' => $complaint->serviceAccount ? [
                'id' => $complaint->serviceAccount->id,
                'name' => $complaint->serviceAccount->name,
                'address' => $complaint->serviceAccount->address,
            ] : null,
            'created_at' => $complaint->created_at?->toIso8601String(),
        ], 'Complaint submitted successfully.');
    }

    /**
     * Get single complaint detail
     */
    public function show(Request $request, string $id)
    {
        $user = $request->user();

        $complaint = Complaint::with(['serviceAccount.area', 'assignee'])
            ->where('user_id', $user->id)
            ->find($id);

        if (!$complaint) {
            return $this->error('Complaint not found.', 404);
        }

        return $this->ok([
            'complaint' => [
                'id' => $complaint->id,
                'type' => $complaint->type,
                'description' => $complaint->description,
                'status' => $complaint->status,
                'evidence_photo_url' => $complaint->evidence_photo_url ? Storage::url($complaint->evidence_photo_url) : null,
                'service_account' => $complaint->serviceAccount ? [
                    'id' => $complaint->serviceAccount->id,
                    'name' => $complaint->serviceAccount->name,
                    'address' => $complaint->serviceAccount->address,
                    'contact_phone' => $complaint->serviceAccount->contact_phone,
                    'area' => $complaint->serviceAccount->area ? [
                        'id' => $complaint->serviceAccount->area->id,
                        'name' => $complaint->serviceAccount->area->name,
                    ] : null,
                ] : null,
                'assignee' => $complaint->assignee ? [
                    'id' => $complaint->assignee->id,
                    'name' => $complaint->assignee->name,
                ] : null,
                'created_at' => $complaint->created_at?->toIso8601String(),
                'updated_at' => $complaint->updated_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Update complaint (only for open complaints)
     */
    public function update(Request $request, string $id)
    {
        $user = $request->user();

        $complaint = Complaint::where('user_id', $user->id)->find($id);

        if (!$complaint) {
            return $this->error('Complaint not found.', 404);
        }

        // Only allow updates if status is 'open'
        if ($complaint->status !== 'open') {
            return $this->error('Cannot update complaint with status: ' . $complaint->status, 400);
        }

        $validator = Validator::make($request->all(), [
            'type' => 'sometimes|string|max:100',
            'description' => 'sometimes|string|max:1000',
            'evidence_photo' => 'nullable|image|max:5120',
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        $data = [];

        if ($request->has('type')) {
            $data['type'] = $request->type;
        }

        if ($request->has('description')) {
            $data['description'] = $request->description;
        }

        // Handle photo upload
        if ($request->hasFile('evidence_photo')) {
            // Delete old photo if exists
            if ($complaint->evidence_photo_url && Storage::disk('public')->exists($complaint->evidence_photo_url)) {
                Storage::disk('public')->delete($complaint->evidence_photo_url);
            }

            $file = $request->file('evidence_photo');
            $path = $file->store('complaints', 'public');
            $data['evidence_photo_url'] = $path;
        }

        $complaint->update($data);

        return $this->ok([
            'id' => $complaint->id,
            'type' => $complaint->type,
            'description' => $complaint->description,
            'status' => $complaint->status,
            'evidence_photo_url' => $complaint->evidence_photo_url ? Storage::url($complaint->evidence_photo_url) : null,
            'updated_at' => $complaint->updated_at?->toIso8601String(),
        ], 'Complaint updated successfully.');
    }

    /**
     * Cancel complaint (change status to rejected by user)
     */
    public function cancel(Request $request, string $id)
    {
        $user = $request->user();

        $complaint = Complaint::where('user_id', $user->id)->find($id);

        if (!$complaint) {
            return $this->error('Complaint not found.', 404);
        }

        // Only allow cancellation if status is 'open' or 'in_progress'
        if (!in_array($complaint->status, ['open', 'in_progress'])) {
            return $this->error('Cannot cancel complaint with status: ' . $complaint->status, 400);
        }

        $complaint->update(['status' => 'rejected']);

        return $this->ok([
            'id' => $complaint->id,
            'status' => $complaint->status,
        ], 'Complaint cancelled successfully.');
    }

    /**
     * Get complaint statistics
     */
    public function statistics(Request $request)
    {
        $user = $request->user();

        $total = Complaint::where('user_id', $user->id)->count();
        $open = Complaint::where('user_id', $user->id)->where('status', 'open')->count();
        $inProgress = Complaint::where('user_id', $user->id)->where('status', 'in_progress')->count();
        $resolved = Complaint::where('user_id', $user->id)->where('status', 'resolved')->count();
        $rejected = Complaint::where('user_id', $user->id)->where('status', 'rejected')->count();

        return $this->ok([
            'statistics' => [
                'total' => $total,
                'open' => $open,
                'in_progress' => $inProgress,
                'resolved' => $resolved,
                'rejected' => $rejected,
            ],
        ]);
    }
}
