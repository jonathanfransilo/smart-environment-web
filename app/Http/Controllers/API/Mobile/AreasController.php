<?php

namespace App\Http\Controllers\API\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AreasController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = Area::query()->with('parent');

        if ($request->filled('level')) {
            $query->where('level', $request->query('level'));
        }

        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->query('parent_id'));
        }

        if ($search = $request->query('q')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $limit = min($request->integer('limit', 20), 100);

        $areas = $query->orderBy('name')->paginate($limit);

        $items = $areas->getCollection()->map(function (Area $area) {
            return [
                'id' => $area->id,
                'name' => $area->name,
                'level' => $area->level,
                'parent' => $area->parent ? [
                    'id' => $area->parent->id,
                    'name' => $area->parent->name,
                    'level' => $area->parent->level,
                ] : null,
            ];
        });

        return $this->ok(
            ['items' => $items],
            [
                'current_page' => $areas->currentPage(),
                'per_page' => $areas->perPage(),
                'total' => $areas->total(),
                'last_page' => $areas->lastPage(),
            ]
        );
    }
}
