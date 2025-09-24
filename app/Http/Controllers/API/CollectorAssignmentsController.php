<?php

namespace App\Http\Controllers\API;

use App\Models\CollectorAssignment;

class CollectorAssignmentsController extends BaseResourceController
{
    protected string $modelClass = CollectorAssignment::class;
    protected array $rulesStore = [
        'user_id' => 'required|exists:users,id',
        'area_id' => 'required|exists:areas,id',
        'start_date' => 'required|date',
        'end_date' => 'nullable|date',
    ];
    protected array $rulesUpdate = [
        'user_id' => 'sometimes|exists:users,id',
        'area_id' => 'sometimes|exists:areas,id',
        'start_date' => 'sometimes|date',
        'end_date' => 'nullable|date',
    ];
    protected array $filterable = [];
    protected array $sortable = ['id','start_date'];
    protected ?string $permissionPrefix = 'collector_assignment';
}
