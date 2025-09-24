@extends('layouts.master')

@section('title','Pengaturan Aplikasi')

@section('content')
<div class="grid grid-cols-12 gap-4 md:gap-6">
  <div class="col-span-12">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <h2 class="text-2xl font-bold text-black dark:text-white mb-6">Pengaturan Aplikasi</h2>

      @include('partials.flash')

      <form action="{{ route('admin.settings.store') }}" method="POST" class="space-y-4"
            x-data="{
                selectedProvince: '{{ old('province_id', $settings->province_id ?? '') }}',
                selectedCity: '{{ old('configured_city_id', $settings->configured_city_id ?? '') }}',
                cities: [],
                loadingCities: false,
                loadCities() {
                    console.log('loadCities called with province:', this.selectedProvince);

                    if (!this.selectedProvince) {
                        this.cities = [];
                        this.selectedCity = '';
                        return;
                    }

                    this.loadingCities = true;

                    fetch(`https://www.emsifa.com/api-wilayah-indonesia/api/regencies/${this.selectedProvince}.json`)
                        .then(response => {
                            console.log('API response status:', response.status);
                            if (!response.ok) {
                                throw new Error(`HTTP error! status: ${response.status}`);
                            }
                            return response.json();
                        })
                        .then(data => {
                            console.log('Cities data received:', data);
                            this.cities = data || [];
                            this.loadingCities = false;

                            setTimeout(() => {
                                const savedCity = '{{ old('configured_city_id', $settings->configured_city_id ?? '') }}';
                                if (savedCity) {
                                    this.selectedCity = savedCity;
                                }
                            }, 100);
                        })
                        .catch(error => {
                            console.error('Error fetching cities:', error);
                            this.cities = [];
                            this.loadingCities = false;
                            alert('Gagal memuat data kota. Silakan coba lagi.');
                        });
                }
            }"
            x-init="if (selectedProvince) loadCities()">
        @csrf
        <x-form.input name="app_name" label="Nama Aplikasi" :value="old('app_name', $settings->app_name)" required />
        <x-form.input type="url" name="app_logo_url" label="URL Logo Aplikasi" :value="old('app_logo_url', $settings->app_logo_url)" />
        <x-form.input type="url" name="app_banner_url" label="URL Banner Aplikasi" :value="old('app_banner_url', $settings->app_banner_url)" />

        <div>
            <label for="province_id" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">Provinsi</label>
            <select name="province_id" id="province_id" x-model="selectedProvince" @change="loadCities" class="form-select w-full">
                <option value="">Pilih Provinsi</option>
                @foreach($provinces as $province)
                    <option value="{{ $province['id'] }}">{{ $province['name'] }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="configured_city_id" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">Kota/Kabupaten</label>
            <select name="configured_city_id" id="configured_city_id" x-model="selectedCity" class="form-select w-full" :disabled="loadingCities || !selectedProvince">
                <option value="">Pilih Kota/Kabupaten</option>
                <template x-for="city in cities" :key="city.id">
                    <option :value="city.id" x-text="city.name"></option>
                </template>
            </select>
            <div x-show="loadingCities" class="text-sm text-blue-600 mt-1">Memuat kota...</div>
            <div x-show="cities.length === 0 && !loadingCities && selectedProvince" class="text-sm text-red-600 mt-1">Tidak ada data kota ditemukan</div>

            @if($areasStats['total'] > 0)
            <div class="mt-2 p-3 bg-green-50 border border-green-200 rounded-lg dark:bg-green-900/20 dark:border-green-800">
                <p class="text-sm text-green-700 dark:text-green-300">
                    <span class="font-medium">📍 Data Area Tersedia:</span><br>
                    • <strong>{{ number_format($areasStats['kecamatan']) }}</strong> Kecamatan<br>
                    • <strong>{{ number_format($areasStats['kelurahan']) }}</strong> Kelurahan<br>
                    • <strong>{{ number_format($areasStats['total']) }}</strong> Total Area
                </p>
                <p class="text-xs text-green-600 dark:text-green-400 mt-1">
                    <a href="{{ route('admin.areas.index') }}" class="underline hover:no-underline">Lihat semua data area →</a>
                </p>
            </div>
            @else
            <div class="mt-2 p-3 bg-blue-50 border border-blue-200 rounded-lg dark:bg-blue-900/20 dark:border-blue-800">
                <p class="text-sm text-blue-700 dark:text-blue-300">
                    <span class="font-medium">ℹ️ Belum ada data area.</span><br>
                    Pilih kota/kabupaten dan simpan pengaturan untuk mengisi data kecamatan dan kelurahan secara otomatis.
                </p>
            </div>
            @endif
        </div>

        <div class="flex justify-end">
          <x-button type="submit" variant="primary">Simpan Pengaturan</x-button>
        </div>
      </form>
    </div>
  </div>
</div>

@endsection
