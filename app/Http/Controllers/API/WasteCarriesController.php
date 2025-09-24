<?php

namespace App\Http\Controllers\API;

use App\Models\WasteCarry;

class WasteCarriesController extends BaseResourceController
{
    protected string $modelClass = WasteCarry::class;
    protected array $rulesStore = [
        'operator_id' => 'nullable|exists:users,id',
        'vehicle_plate' => 'nullable|string',
        'carried_at' => 'required|date',
        'origin' => 'required|string',
        'destination_id' => 'required|exists:garbage_dumps,id',
        'total_weight' => 'nullable|numeric',
        'note' => 'nullable|string',
    ];
    protected array $rulesUpdate = [
        'operator_id' => 'nullable|exists:users,id',
        'vehicle_plate' => 'nullable|string',
        'carried_at' => 'sometimes|date',
        'origin' => 'sometimes|string',
        'destination_id' => 'sometimes|exists:garbage_dumps,id',
        'total_weight' => 'nullable|numeric',
        'note' => 'nullable|string',
    ];
    protected array $filterable = [];
    protected array $sortable = ['id','carried_at'];
    protected ?string $permissionPrefix = 'waste_carry';
}
