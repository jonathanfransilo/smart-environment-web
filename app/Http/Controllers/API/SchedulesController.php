<?php

namespace App\Http\Controllers\API;

use App\Models\Schedule;

class SchedulesController extends BaseResourceController
{
    protected string $modelClass = Schedule::class;
    protected array $rulesStore = [
        'area_id' => 'required|exists:areas,id',
        'day_of_week' => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
        'pickup_time' => 'required|date_format:H:i:s',
    ];
    protected array $rulesUpdate = [
        'area_id' => 'sometimes|exists:areas,id',
        'day_of_week' => 'sometimes|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
        'pickup_time' => 'sometimes|date_format:H:i:s',
    ];
    protected array $filterable = ['day_of_week'];
    protected array $sortable = ['id','pickup_time'];
    protected ?string $permissionPrefix = 'schedule';
}
