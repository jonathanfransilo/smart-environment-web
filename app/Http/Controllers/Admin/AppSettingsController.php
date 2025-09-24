<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Area;
use App\Models\ServiceAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppSettingsController extends Controller
{
    public function index()
    {
        $settings = AppSetting::first() ?? new AppSetting;
        $provinces = Http::get('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json')->json();

        $cities = [];
        $provinceId = old('province_id', $settings->province_id);
        if ($provinceId) {
            $citiesResponse = Http::get("https://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$provinceId}.json");
            if ($citiesResponse->successful()) {
                $cities = $citiesResponse->json();
            }
        }

        // Get areas statistics
        $areasStats = [
            'total' => Area::count(),
            'kecamatan' => Area::where('level', 'Kecamatan')->count(),
            'kelurahan' => Area::where('level', 'Kelurahan')->count(),
        ];

        return view('admin.settings.index', compact('settings', 'provinces', 'cities', 'areasStats'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'app_name' => 'required|string|max:255',
            'app_logo_url' => 'nullable|url',
            'app_banner_url' => 'nullable|url',
            'province_id' => 'nullable|string',
            'configured_city_id' => 'nullable|string',
        ]);

        $settings = AppSetting::firstOrNew();
        $settings->fill($request->only(['app_name', 'app_logo_url', 'app_banner_url', 'province_id']));

        $oldCityId = $settings->configured_city_id;
        $newCityId = $request->configured_city_id;

        if ($newCityId && $newCityId !== $oldCityId) {
            $syncResult = $this->syncAreas($newCityId);
            $cityData = Http::get("https://www.emsifa.com/api-wilayah-indonesia/api/regency/{$newCityId}.json")->json();
            $settings->configured_city_name = $cityData['name'] ?? null;
            $settings->configured_city_id = $newCityId;

            $successMessage = 'Pengaturan aplikasi berhasil disimpan.';
            if ($syncResult['success']) {
                $successMessage .= " Data kecamatan dan kelurahan telah diperbarui: {$syncResult['districts']} kecamatan dan {$syncResult['villages']} kelurahan.";
            }
        } else {
            $successMessage = 'Pengaturan aplikasi berhasil disimpan.';
        }

        $settings->save();

        return redirect()->route('admin.settings.index')->with('success', $successMessage ?? 'Pengaturan aplikasi berhasil disimpan.');
    }

    private function syncAreas($cityId)
    {
        try {
            // Hapus data service_accounts terlebih dahulu untuk menghindari foreign key constraint
            ServiceAccount::truncate();

            // Hapus area lama jika kota berubah
            Area::truncate();

            $districts = Http::get("https://www.emsifa.com/api-wilayah-indonesia/api/districts/{$cityId}.json")->json();
            $villageCount = 0;

            foreach ($districts as $district) {
                // Buat data kecamatan terlebih dahulu
                $districtArea = Area::create([
                    'name' => $district['name'],
                    'level' => 'Kecamatan',
                    'parent_id' => null, // Kecamatan tidak memiliki parent
                ]);

                // Ambil data kelurahan untuk setiap kecamatan
                $villages = Http::get("https://www.emsifa.com/api-wilayah-indonesia/api/villages/{$district['id']}.json")->json();

                foreach ($villages as $village) {
                    // Buat data kelurahan dengan parent_id menuju kecamatan
                    Area::create([
                        'name' => $village['name'],
                        'level' => 'Kelurahan',
                        'parent_id' => $districtArea->id, // Kelurahan memiliki parent kecamatan
                    ]);
                    $villageCount++;
                }
            }

            Log::info("Successfully synced areas for city ID: {$cityId}. Added " . count($districts) . " districts and {$villageCount} villages.");

            return [
                'success' => true,
                'districts' => count($districts),
                'villages' => $villageCount
            ];

        } catch (\Exception $e) {
            // Jika terjadi error, log dan tidak crash aplikasi
            Log::warning('Failed to sync areas: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
