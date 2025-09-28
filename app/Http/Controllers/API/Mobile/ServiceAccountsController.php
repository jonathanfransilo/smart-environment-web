<?php

namespace App\Http\Controllers\API\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\ServiceAccountResource;
use App\Models\ServiceAccount;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

class ServiceAccountsController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $user = $request->user();

        $query = $user->serviceAccounts()
            ->with([
                'area.parent',
                'schedules',
                'invoices' => fn ($q) => $q->where('status', 'not_paid'),
                'wasteDeliveries' => fn ($q) => $q->latest('scheduled_at')->limit(1),
            ]);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $perPage = min($request->integer('page.size', 10), 50);

        $accounts = $query->orderByDesc('created_at')->paginate($perPage);

        $items = ServiceAccountResource::collection($accounts->getCollection()->values())->toArray($request);

        return $this->ok(
            ['items' => $items],
            [
                'current_page' => $accounts->currentPage(),
                'per_page' => $accounts->perPage(),
                'total' => $accounts->total(),
                'last_page' => $accounts->lastPage(),
            ]
        );
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'area_id' => ['required', 'exists:areas,id'],
            'address' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'gte:-90', 'lte:90'],
            'longitude' => ['required', 'numeric', 'gte:-180', 'lte:180'],
            'note' => ['nullable', 'string'],
        ]);

        $serviceAccount = $user->serviceAccounts()->create(array_merge($data, [
            'status' => 'active',
        ]));

        $serviceAccount->load([
            'area.parent',
            'schedules',
            'invoices' => fn ($q) => $q->where('status', 'not_paid'),
            'wasteDeliveries' => fn ($q) => $q->latest('scheduled_at')->limit(1),
        ]);

        return $this->ok(ServiceAccountResource::make($serviceAccount)->toArray($request));
    }

    public function show(Request $request, string $id)
    {
        $serviceAccount = $this->findForUser($request, $id);

        return $this->ok(ServiceAccountResource::make($serviceAccount)->toArray($request));
    }

    public function update(Request $request, string $id)
    {
        $serviceAccount = $this->findForUser($request, $id, loadRelations: false);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'contact_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'area_id' => ['sometimes', 'exists:areas,id'],
            'address' => ['sometimes', 'string'],
            'latitude' => ['sometimes', 'numeric', 'gte:-90', 'lte:90'],
            'longitude' => ['sometimes', 'numeric', 'gte:-180', 'lte:180'],
            'note' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'in:active,inactive'],
        ]);

        $serviceAccount->fill($data);
        $serviceAccount->save();

        $serviceAccount->load([
            'area.parent',
            'schedules',
            'invoices' => fn ($q) => $q->where('status', 'not_paid'),
            'wasteDeliveries' => fn ($q) => $q->latest('scheduled_at')->limit(1),
        ]);

        return $this->ok(ServiceAccountResource::make($serviceAccount)->toArray($request));
    }

    public function destroy(Request $request, string $id)
    {
        $serviceAccount = $this->findForUser($request, $id, loadRelations: false);
        $serviceAccount->delete();

        return $this->ok(['deleted' => true]);
    }

    protected function findForUser(Request $request, string $id, bool $loadRelations = true): ServiceAccount
    {
        $relations = $loadRelations ? [
            'area.parent',
            'schedules',
            'invoices' => fn ($q) => $q->where('status', 'not_paid'),
            'wasteDeliveries' => fn ($q) => $q->latest('scheduled_at')->limit(1),
        ] : [];

        $query = $request->user()->serviceAccounts();

        if (! empty($relations)) {
            $query->with($relations);
        }

        try {
            return $query->where('service_accounts.id', $id)->firstOrFail();
        } catch (ModelNotFoundException $e) {
            throw new HttpResponseException($this->fail('Service account not found', 404));
        }
    }
}
