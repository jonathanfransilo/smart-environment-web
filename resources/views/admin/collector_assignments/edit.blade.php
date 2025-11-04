@extends('layouts.master')

@section('title','Edit Penugasan Collector')

@section('content')
<div class="grid grid-cols-12 gap-4 md:gap-6">
  <div class="col-span-12 lg:col-span-8">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="mb-6">
        <h2 class="text-2xl font-bold text-black dark:text-white">Edit Penugasan Collector</h2>
        <p class="text-sm text-gray-500 mt-1">Ubah informasi penugasan collector ke area.</p>
      </div>

      @include('partials.flash')

      <form method="POST" action="{{ route('admin.collector-assignments.update', $collectorAssignment) }}" x-data="assignmentForm()">
        @csrf
        @method('PUT')
        
        <!-- Hidden inputs to persist values on validation error -->
        <input type="hidden" name="kecamatan_id" x-model="kecamatanId">
        <input type="hidden" name="area_id" x-model="areaId">

        <div class="space-y-5">
          <!-- Collector -->
          <div>
            <x-form.select
              name="user_id"
              label="Collector"
              :options="$collectors->map(fn($c) => ['value' => $c->id, 'label' => $c->name . ' (' . $c->email . ')'])->toArray()"
              placeholder="Pilih Collector"
              :value="old('user_id', $collectorAssignment->user_id)"
              required
            />
            @error('user_id')
              <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
          </div>

          <!-- Kecamatan -->
          <div>
            <x-form.select
              name="kecamatan_id_select"
              label="Kecamatan"
              :options="$kecamatans->map(fn($k) => ['value' => $k->id, 'label' => $k->name])->toArray()"
              placeholder="Pilih Kecamatan"
              :value="old('kecamatan_id', $selectedKecamatanId)"
              x-model="kecamatanId"
              @change="loadKelurahans()"
            />
          </div>

          <!-- Kelurahan -->
          <div>
            <label for="area_id" class="mb-1.5 block text-sm font-medium text-black dark:text-white">
              Kelurahan <span class="text-red-500">*</span>
            </label>
            <select
              id="area_id"
              name="area_id_select"
              class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 pr-10 text-sm text-gray-800 focus:border-primary focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
              x-model="areaId"
              @change="loadRws(); loadSchedules();"
              :disabled="!kecamatanId || kelurahans.length === 0"
            >
              <option value="">Pilih Kelurahan</option>
              <template x-for="kelurahan in kelurahans" :key="kelurahan.id">
                <option :value="kelurahan.id" x-text="kelurahan.name"></option>
              </template>
            </select>
          </div>

          <!-- RW (Optional) -->
          <div>
            <label for="rw_id" class="mb-1.5 block text-sm font-medium text-black dark:text-white">
              RW (Rukun Warga) <span class="text-gray-400 text-xs font-normal">- Opsional</span>
            </label>
            <select
              id="rw_id"
              name="rw_id"
              class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 pr-10 text-sm text-gray-800 focus:border-primary focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
              x-model="rwId"
              :disabled="!areaId || rws.length === 0"
            >
              <option value="">Semua RW (tidak spesifik)</option>
              <template x-for="rw in rws" :key="rw.id">
                <option :value="rw.id" x-text="rw.name"></option>
              </template>
            </select>
            @error('rw_id')
              <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
            <p class="mt-1.5 text-xs text-gray-500" x-show="!areaId">
              Pilih kelurahan terlebih dahulu untuk melihat RW
            </p>
            <p class="mt-1.5 text-xs text-gray-500" x-show="areaId && rws.length === 0">
              Memuat data RW...
            </p>
            <p class="mt-1.5 text-xs text-gray-500" x-show="areaId && rws.length > 0">
              Kosongkan jika collector menangani semua RW dalam kelurahan ini
            </p>
          </div>

          <!-- Jadwal -->
          <div>
            <label for="schedule_id" class="mb-1.5 block text-sm font-medium text-black dark:text-white">
              Pilih Jadwal Pengangkutan <span class="text-red-500">*</span>
            </label>
            <select
              id="schedule_id"
              name="schedule_id"
              class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 pr-10 text-sm text-gray-800 focus:border-primary focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
              x-model="scheduleId"
              :disabled="!areaId || schedules.length === 0"
              required
            >
              <option value="" x-text="!areaId ? 'Pilih kelurahan terlebih dahulu' : (areaId && schedules.length === 0 ? 'Memuat jadwal...' : 'Pilih Jadwal')"></option>
              <template x-for="schedule in schedules" :key="schedule.id">
                <option :value="schedule.id" x-text="schedule.label"></option>
              </template>
            </select>
            @error('schedule_id')
              <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
            <p class="mt-1.5 text-xs text-gray-500" x-show="!areaId">
              Pilih kelurahan terlebih dahulu untuk melihat jadwal yang tersedia
            </p>
            <p class="mt-1.5 text-xs text-gray-500" x-show="areaId && schedules.length === 0">
              Belum ada jadwal untuk kelurahan ini. Buat jadwal terlebih dahulu.
            </p>
            <p class="mt-1.5 text-xs text-gray-500" x-show="areaId && schedules.length > 0">
              Pilih jadwal pengangkutan spesifik yang akan ditugaskan ke collector
            </p>
          </div>

          <!-- Periode Tugas -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <x-form.input
                type="date"
                name="start_date"
                label="Tanggal Mulai"
                :value="old('start_date', $collectorAssignment->start_date->format('Y-m-d'))"
                required
              />
              @error('start_date')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
              @enderror
            </div>
            <div>
              <x-form.input
                type="date"
                name="end_date"
                label="Tanggal Selesai"
                :value="old('end_date', $collectorAssignment->end_date?->format('Y-m-d'))"
                placeholder="Kosongkan jika tidak ada batas"
              />
              @error('end_date')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
              @enderror
              <p class="mt-1 text-xs text-gray-500">Kosongkan jika penugasan tidak memiliki batas waktu</p>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
            <x-button type="submit" variant="primary">Update Penugasan</x-button>
            <x-button as="a" href="{{ route('admin.collector-assignments.index') }}" variant="secondary">Batal</x-button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Info Card -->
  <div class="col-span-12 lg:col-span-4">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <h3 class="text-lg font-semibold text-black dark:text-white mb-4">Informasi</h3>
      <div class="space-y-3 text-sm text-gray-600 dark:text-gray-400">
        <p>
          <strong class="text-gray-900 dark:text-white">Penugasan Collector</strong> digunakan untuk menentukan collector mana yang bertanggung jawab mengangkut sampah di area tertentu.
        </p>
        <p>
          Setiap area memiliki jadwal pengangkutan yang sudah ditentukan. Collector yang ditugaskan akan mengikuti jadwal tersebut.
        </p>
        <p>
          Anda dapat menentukan periode penugasan dengan mengisi tanggal mulai dan tanggal selesai. Jika tidak ada batas waktu, kosongkan tanggal selesai.
        </p>
      </div>
    </div>
  </div>
</div>

@push('body:end')
<script>
  function assignmentForm() {
    return {
      kecamatanId: '{{ old('kecamatan_id', $selectedKecamatanId ?? '') }}',
      areaId: '{{ old('area_id', $selectedAreaId ?? '') }}',
      rwId: '{{ old('rw_id', $collectorAssignment->rw_id ?? '') }}',
      scheduleId: '{{ old('schedule_id', $collectorAssignment->schedule_id) }}',
      kelurahans: @json($kelurahans ?? []),
      rws: [],
      schedules: @json($schedules ?? []),

      init() {
        // Load RWs if area is already selected
        if (this.areaId) {
          this.loadRws();
        }
      },

      async loadKelurahans() {
        this.kelurahans = [];

        if (!this.kecamatanId) {
          this.areaId = '';
          this.rws = [];
          this.rwId = '';
          this.schedules = [];
          this.scheduleId = '';
          return;
        }

        try {
          const response = await fetch(`{{ route('admin.collector-assignments.kelurahans') }}?kecamatan_id=${this.kecamatanId}`);
          this.kelurahans = await response.json();

          // Reset area selection if not in new list
          if (this.areaId) {
            const exists = this.kelurahans.find(k => k.id == this.areaId);
            if (!exists) {
              this.areaId = '';
              this.rws = [];
              this.rwId = '';
              this.schedules = [];
              this.scheduleId = '';
            }
          }
        } catch (error) {
          console.error('Error loading kelurahans:', error);
        }
      },

      async loadRws() {
        this.rws = [];
        this.rwId = '';

        if (!this.areaId) return;

        try {
          const response = await fetch(`{{ route('admin.collector-assignments.rws') }}?kelurahan_id=${this.areaId}`);
          this.rws = await response.json();
          
          // Restore selected RW if exists
          const selectedRw = '{{ old('rw_id', $collectorAssignment->rw_id ?? '') }}';
          if (selectedRw) {
            this.rwId = selectedRw;
          }
          
          console.log(`✅ Loaded ${this.rws.length} RWs for kelurahan ${this.areaId}`);
        } catch (error) {
          console.error('❌ Error loading RWs:', error);
          this.rws = [];
        }
      },

      async loadSchedules() {
        this.schedules = [];

        if (!this.areaId) {
          this.scheduleId = '';
          return;
        }

        try {
          const response = await fetch(`{{ route('admin.collector-assignments.schedules') }}?area_id=${this.areaId}`);
          this.schedules = await response.json();

          // Reset schedule selection if not in new list
          if (this.scheduleId) {
            const exists = this.schedules.find(s => s.id == this.scheduleId);
            if (!exists) {
              this.scheduleId = '';
            }
          }
        } catch (error) {
          console.error('Error loading schedules:', error);
        }
      },

      init() {
        // Already have schedules from server, no need to load again
      }
    }
  }

  // SweetAlert2 for flash messages
  document.addEventListener('DOMContentLoaded', function() {
    @if(session('success'))
      Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: '{{ session('success') }}',
        confirmButtonColor: '#10B981',
        timer: 3000,
        timerProgressBar: true
      });
    @endif

    @if(session('error'))
      Swal.fire({
        icon: 'error',
        title: 'Gagal!',
        text: '{{ session('error') }}',
        confirmButtonColor: '#EF4444'
      });
    @endif

    @if(session('warning'))
      Swal.fire({
        icon: 'warning',
        title: 'Perhatian!',
        text: '{{ session('warning') }}',
        confirmButtonColor: '#F59E0B'
      });
    @endif
  });
</script>
@endpush
@endsection
