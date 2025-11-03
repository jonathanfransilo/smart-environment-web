<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Schedule::query()->with(['area', 'area.parent'])->orderBy('day_of_week')->orderBy('pickup_time');

        // Filter by kecamatan (parent area)
        if ($kecamatanId = $request->input('kecamatan_id')) {
            $query->whereHas('area', function($q) use ($kecamatanId) {
                $q->where('parent_id', $kecamatanId);
            });
        }

        // Filter by specific kelurahan (area)
        if ($areaId = $request->input('area_id')) {
            $query->where('area_id', $areaId);
        }

        // Filter by day
        if ($day = $request->input('day_of_week')) {
            if (in_array($day, ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'], true)) {
                $query->where('day_of_week', $day);
            }
        }

        $schedules = $query->paginate(10)->withQueryString();

        // Get all areas for reference (both Kecamatan and Kelurahan)
        $areas = Area::orderBy('name')->get();

        // Get only Kecamatan for district filter
        $kecamatans = Area::where('level', 'Kecamatan')->orderBy('name')->get();

        $dayOptions = $this->dayOptions();

        return view('admin.schedules.index', compact('schedules', 'areas', 'kecamatans', 'dayOptions'));
    }

    public function create(): View
    {
        $kecamatans = Area::where('level', 'Kecamatan')->orderBy('name')->get();
        $dayOptions = $this->dayOptions();

        return view('admin.schedules.create', compact('kecamatans', 'dayOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'area_id' => [
                'required', 
                'exists:areas,id',
                Rule::unique('schedules')->where(function ($query) use ($request) {
                    return $query->where('area_id', $request->area_id)
                                 ->where('day_of_week', $request->day_of_week);
                })
            ],
            'day_of_week' => ['required', Rule::in(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'])],
            'pickup_time' => ['required', 'date_format:H:i'],
        ], [
            'area_id.unique' => 'Jadwal untuk area dan hari ini sudah ada. Silakan pilih area atau hari yang berbeda.',
        ]);

        // Convert to H:i:s format for database
        $data['pickup_time'] = $data['pickup_time'] . ':00';

        Schedule::create($data);

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil dibuat.');
    }

    public function edit(Schedule $schedule): View
    {
        $kecamatans = Area::where('level', 'Kecamatan')->orderBy('name')->get();

        // Get kelurahans for the selected kecamatan
        $selectedKecamatanId = null;
        $kelurahans = collect();

        if ($schedule->area) {
            if ($schedule->area->level === 'Kelurahan') {
                $selectedKecamatanId = $schedule->area->parent_id;
                $kelurahans = Area::where('parent_id', $selectedKecamatanId)
                    ->where('level', 'Kelurahan')
                    ->orderBy('name')
                    ->get();
            }
        }

        $dayOptions = $this->dayOptions();

        return view('admin.schedules.edit', compact('schedule', 'kecamatans', 'kelurahans', 'selectedKecamatanId', 'dayOptions'));
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $data = $request->validate([
            'area_id' => [
                'sometimes', 
                'exists:areas,id',
                Rule::unique('schedules')->where(function ($query) use ($request) {
                    return $query->where('area_id', $request->area_id)
                                 ->where('day_of_week', $request->day_of_week);
                })->ignore($schedule->id)
            ],
            'day_of_week' => ['sometimes', Rule::in(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'])],
            'pickup_time' => ['sometimes', 'date_format:H:i'],
        ], [
            'area_id.unique' => 'Jadwal untuk area dan hari ini sudah ada. Silakan pilih area atau hari yang berbeda.',
        ]);

        // Convert to H:i:s format if pickup_time is provided
        if (isset($data['pickup_time'])) {
            $data['pickup_time'] = $data['pickup_time'] . ':00';
        }

        $schedule->update($data);

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil dihapus.');
    }

    public function getKelurahans(Request $request)
    {
        $kecamatanId = $request->input('kecamatan_id');

        if (!$kecamatanId) {
            return response()->json([]);
        }

        $kelurahans = Area::where('parent_id', $kecamatanId)
            ->where('level', 'Kelurahan')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($kelurahans);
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
}
