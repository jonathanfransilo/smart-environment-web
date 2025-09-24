<?php

namespace App\Http\Controllers\API;

use App\Models\WasteCollection;

class WasteCollectionsController extends BaseResourceController
{
    protected string $modelClass = WasteCollection::class;
    protected array $rulesStore = [
        'waste_delivery_id' => 'required|exists:waste_deliveries,id',
        'collector_id' => 'required|exists:users,id',
        'waste_carry_id' => 'nullable|exists:waste_carries,id',
        'collected_at' => 'required|date',
        'status' => 'required|in:pending,verified,rejected',
        'total_weight' => 'nullable|numeric',
        'evidence_photo_url' => 'nullable|string',
        'note' => 'nullable|string',
    ];
    protected array $rulesUpdate = [
        'waste_delivery_id' => 'sometimes|exists:waste_deliveries,id',
        'collector_id' => 'sometimes|exists:users,id',
        'waste_carry_id' => 'nullable|exists:waste_carries,id',
        'collected_at' => 'sometimes|date',
        'status' => 'sometimes|in:pending,verified,rejected',
        'total_weight' => 'nullable|numeric',
        'evidence_photo_url' => 'nullable|string',
        'note' => 'nullable|string',
    ];
    protected array $filterable = ['status'];
    protected array $sortable = ['id','collected_at'];
    protected ?string $permissionPrefix = 'waste_collection';
}
