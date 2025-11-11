<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\CollectorAssignment;
use App\Models\Schedule;
use App\Models\User;
use App\Services\WasteDeliveryGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CollectorAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = CollectorAssignment::query()
            ->with(['user', 'schedule.area', 'schedule.area.parent', 'rw.kelurahan'])
            ->orderBy('start_date', 'desc');

        // Filter by collector
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        // Filter by kecamatan (parent area)
        if ($kecamatanId = $request->input('kecamatan_id')) {
            $query->whereHas('schedule.area', function($q) use ($kecamatanId) {
                $q->where('parent_id', $kecamatanId);
            });
        }

        // Filter by specific kelurahan (area)
        if ($areaId = $request->input('area_id')) {
            $query->whereHas('schedule', function($q) use ($areaId) {
                $q->where('area_id', $areaId);
            });
        }

        // Filter by day
        if ($day = $request->input('day_of_week')) {
            $query->whereHas('schedule', function($q) use ($day) {
                $q->where('day_of_week', $day);
            });
        }

        // Filter by status (aktif/selesai)
        if ($status = $request->input('status')) {
            $today = now()->toDateString();
            if ($status === 'active') {
                $query->where(function($q) use ($today) {
                    $q->where('start_date', '<=', $today)
                      ->where(function($sq) use ($today) {
                          $sq->whereNull('end_date')
                             ->orWhere('end_date', '>=', $today);
                      });
                });
            } elseif ($status === 'ended') {
                $query->where('end_date', '<', $today);
            }
        }

        $assignments = $query->paginate(10)->withQueryString();

        // Get collectors (users with collector role)
        $collectors = User::role('collector')->orderBy('name')->get();

        // Get kecamatans that have kelurahans with schedules
        $kecamatans = Area::where('level', 'Kecamatan')
            ->whereHas('children', function($q) {
                $q->where('level', 'Kelurahan')
                  ->whereHas('schedules');
            })
            ->orderBy('name')
            ->get();

        $dayOptions = $this->dayOptions();

        $statusOptions = [
            ['value' => 'active', 'label' => 'Aktif'],
            ['value' => 'ended', 'label' => 'Selesai'],
        ];

        return view('admin.collector_assignments.index', compact(
            'assignments',
            'collectors',
            'kecamatans',
            'dayOptions',
            'statusOptions'
        ));
    }

    public function create(): View
    {
        $collectors = User::role('collector')->orderBy('name')->get();
        
        // Only get kecamatans that have kelurahans with schedules
        $kecamatans = Area::where('level', 'Kecamatan')
            ->whereHas('children', function($q) {
                $q->where('level', 'Kelurahan')
                  ->whereHas('schedules');
            })
            ->orderBy('name')
            ->get();

        return view('admin.collector_assignments.create', compact('collectors', 'kecamatans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'schedule_id' => ['required', 'exists:schedules,id'],
            'rw_id' => ['nullable', 'exists:rws,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'generate_deliveries' => ['nullable', 'boolean'],
        ]);

        // Check for conflicts with existing assignments for same collector
        $conflict = CollectorAssignment::checkConflict(
            $data['user_id'],
            $data['schedule_id'],
            $data['start_date'],
            $data['end_date'] ?? null,
            null, // excludeId
            $data['rw_id'] ?? null
        );

        if ($conflict) {
            $rwText = isset($conflict['rw_info']) ? ' (' . $conflict['rw_info'] . ')' : '';
            $errorMessage = sprintf(
                'Collector %s sudah ditugaskan ke area "%s"%s pada hari %s (periode %s - %s). Tidak boleh ada penugasan duplikat ke area dan RW yang sama.',
                $conflict['collector_name'],
                $conflict['existing_area'],
                $rwText,
                $this->translateDay($conflict['day']),
                $conflict['existing_start'],
                $conflict['existing_end']
            );
            
            return redirect()->back()
                ->withInput()
                ->withErrors(['schedule_id' => $errorMessage]);
        }

        // Check if area/RW already has another collector assigned
        $areaRwConflict = CollectorAssignment::checkAreaRwConflict(
            $data['schedule_id'],
            $data['start_date'],
            $data['end_date'] ?? null,
            null, // excludeId
            $data['rw_id'] ?? null
        );

        if ($areaRwConflict) {
            $rwText = isset($areaRwConflict['rw_info']) ? ' ' . $areaRwConflict['rw_info'] : '';
            $errorMessage = sprintf(
                'Area "%s"%s pada hari %s sudah ditugaskan ke collector %s (%s) untuk periode %s - %s. Tidak boleh ada 2 collector di area yang sama pada waktu yang sama.',
                $areaRwConflict['area'],
                $rwText,
                $this->translateDay($areaRwConflict['day']),
                $areaRwConflict['collector_name'],
                $areaRwConflict['collector_email'],
                $areaRwConflict['existing_start'],
                $areaRwConflict['existing_end']
            );
            
            return redirect()->back()
                ->withInput()
                ->withErrors(['schedule_id' => $errorMessage]);
        }

        $assignment = CollectorAssignment::create($data);

        // Auto-generate deliveries jika diminta
        if ($request->input('generate_deliveries', false)) {
            try {
                $generator = app(WasteDeliveryGeneratorService::class);
                $count = $generator->generateForCollectorAssignment($assignment);
                
                Log::info("Auto-generated {$count} deliveries for collector assignment {$assignment->id}");
                
                return redirect()->route('admin.collector-assignments.index')
                    ->with('success', "Penugasan collector berhasil dibuat dan {$count} delivery telah di-generate untuk 30 hari ke depan.");
            } catch (\Exception $e) {
                Log::error("Failed to generate deliveries for assignment {$assignment->id}: " . $e->getMessage());
                
                return redirect()->route('admin.collector-assignments.index')
                    ->with('warning', 'Penugasan collector berhasil dibuat, tetapi gagal generate deliveries: ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.collector-assignments.index')
            ->with('success', 'Penugasan collector berhasil dibuat.');
    }

    public function edit(CollectorAssignment $collectorAssignment): View
    {
        $collectors = User::role('collector')->orderBy('name')->get();
        
        // Only get kecamatans that have kelurahans with schedules
        $kecamatans = Area::where('level', 'Kecamatan')
            ->whereHas('children', function($q) {
                $q->where('level', 'Kelurahan')
                  ->whereHas('schedules');
            })
            ->orderBy('name')
            ->get();

        // Get kelurahans and schedules for the selected schedule
        $selectedKecamatanId = null;
        $kelurahans = collect();
        $schedules = collect();
        $selectedAreaId = null;

        if ($collectorAssignment->schedule && $collectorAssignment->schedule->area) {
            $area = $collectorAssignment->schedule->area;
            $selectedAreaId = $area->id;

            if ($area->level === 'Kelurahan' && $area->parent_id) {
                $selectedKecamatanId = $area->parent_id;
                
                // Only get kelurahans that have schedules
                $kelurahans = Area::where('parent_id', $selectedKecamatanId)
                    ->where('level', 'Kelurahan')
                    ->whereHas('schedules')
                    ->orderBy('name')
                    ->get();

                // Get schedules for this area
                $schedules = Schedule::where('area_id', $selectedAreaId)
                    ->orderBy('day_of_week')
                    ->orderBy('pickup_time')
                    ->get();
            }
        }

        return view('admin.collector_assignments.edit', compact(
            'collectorAssignment',
            'collectors',
            'kecamatans',
            'kelurahans',
            'schedules',
            'selectedKecamatanId',
            'selectedAreaId'
        ));
    }

    public function update(Request $request, CollectorAssignment $collectorAssignment): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['sometimes', 'exists:users,id'],
            'schedule_id' => ['sometimes', 'exists:schedules,id'],
            'rw_id' => ['nullable', 'exists:rws,id'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        // Check for conflicts with existing assignments (excluding current assignment)
        $conflict = CollectorAssignment::checkConflict(
            $data['user_id'] ?? $collectorAssignment->user_id,
            $data['schedule_id'] ?? $collectorAssignment->schedule_id,
            $data['start_date'] ?? $collectorAssignment->start_date,
            $data['end_date'] ?? $collectorAssignment->end_date,
            $collectorAssignment->id, // Exclude current assignment from check
            $data['rw_id'] ?? $collectorAssignment->rw_id
        );

        if ($conflict) {
            $rwText = isset($conflict['rw_info']) ? ' (' . $conflict['rw_info'] . ')' : '';
            $errorMessage = sprintf(
                'Collector %s sudah ditugaskan ke area "%s"%s pada hari %s (periode %s - %s). Tidak boleh ada penugasan duplikat ke area dan RW yang sama.',
                $conflict['collector_name'],
                $conflict['existing_area'],
                $rwText,
                $this->translateDay($conflict['day']),
                $conflict['existing_start'],
                $conflict['existing_end']
            );
            
            return redirect()->back()
                ->withInput()
                ->withErrors(['schedule_id' => $errorMessage]);
        }

        // Check if area/RW already has another collector assigned (excluding current assignment)
        $areaRwConflict = CollectorAssignment::checkAreaRwConflict(
            $data['schedule_id'] ?? $collectorAssignment->schedule_id,
            $data['start_date'] ?? $collectorAssignment->start_date,
            $data['end_date'] ?? $collectorAssignment->end_date,
            $collectorAssignment->id, // Exclude current assignment from check
            $data['rw_id'] ?? $collectorAssignment->rw_id
        );

        if ($areaRwConflict) {
            $rwText = isset($areaRwConflict['rw_info']) ? ' ' . $areaRwConflict['rw_info'] : '';
            $errorMessage = sprintf(
                'Area "%s"%s pada hari %s sudah ditugaskan ke collector %s (%s) untuk periode %s - %s. Tidak boleh ada 2 collector di area yang sama pada waktu yang sama.',
                $areaRwConflict['area'],
                $rwText,
                $this->translateDay($areaRwConflict['day']),
                $areaRwConflict['collector_name'],
                $areaRwConflict['collector_email'],
                $areaRwConflict['existing_start'],
                $areaRwConflict['existing_end']
            );
            
            return redirect()->back()
                ->withInput()
                ->withErrors(['schedule_id' => $errorMessage]);
        }

        $collectorAssignment->update($data);

        return redirect()->route('admin.collector-assignments.index')
            ->with('success', 'Penugasan collector berhasil diperbarui.');
    }

    public function destroy(CollectorAssignment $collectorAssignment): RedirectResponse
    {
        $collectorAssignment->delete();

        return redirect()->route('admin.collector-assignments.index')
            ->with('success', 'Penugasan collector berhasil dihapus.');
    }

    public function getKelurahans(Request $request)
    {
        $kecamatanId = $request->input('kecamatan_id');

        if (!$kecamatanId) {
            return response()->json([]);
        }

        // Only get kelurahans that have schedules
        $kelurahans = Area::where('parent_id', $kecamatanId)
            ->where('level', 'Kelurahan')
            ->whereHas('schedules')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($kelurahans);
    }

    public function getSchedules(Request $request)
    {
        $areaId = $request->input('area_id');

        if (!$areaId) {
            return response()->json([]);
        }

        $schedules = Schedule::where('area_id', $areaId)
            ->orderBy('day_of_week')
            ->orderBy('pickup_time')
            ->get(['id', 'day_of_week', 'pickup_time']);

        $dayLabels = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        $schedules = $schedules->map(function($schedule) use ($dayLabels) {
            return [
                'id' => $schedule->id,
                'day' => $dayLabels[$schedule->day_of_week] ?? $schedule->day_of_week,
                'time' => \Carbon\Carbon::parse($schedule->pickup_time)->format('H:i'),
                'label' => ($dayLabels[$schedule->day_of_week] ?? $schedule->day_of_week) . ' - ' . \Carbon\Carbon::parse($schedule->pickup_time)->format('H:i'),
            ];
        });

        return response()->json($schedules);
    }

    public function getRws(Request $request)
    {
        $kelurahanId = $request->input('kelurahan_id');

        if (!$kelurahanId) {
            return response()->json([]);
        }

        $rws = \App\Models\Rw::where('kelurahan_id', $kelurahanId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($rws);
    }

    private function dayOptions(): array
    {
        return [
            ['value' => 'Monday', 'label' => 'Senin'],
            ['value' => 'Tuesday', 'label' => 'Selasa'],
            ['value' => 'Wednesday', 'label' => 'Rabu'],
            ['value' => 'Thursday', 'label' => 'Kamis'],
            ['value' => 'Friday', 'label' => 'Jumat'],
            ['value' => 'Saturday', 'label' => 'Sabtu'],
            ['value' => 'Sunday', 'label' => 'Minggu'],
        ];
    }

    private function translateDay(string $day): string
    {
        $translations = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        return $translations[$day] ?? $day;
    }
}
