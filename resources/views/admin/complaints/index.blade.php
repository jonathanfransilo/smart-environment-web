@extends('layouts.master')

@section('title','Pengaduan')

@push('styles')
<style>
  [x-cloak] { display: none !important; }
  
  /* Override table overflow to allow dropdowns to show */
  .overflow-x-auto {
    overflow-x: auto;
    overflow-y: visible !important;
  }
  
  /* Ensure table rows allow overflow */
  table tbody tr {
    position: relative;
  }
</style>
@endpush

@section('content')
@php
    $statusBadges = [
        'open' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300',
        'in_progress' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
        'resolved' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
        'rejected' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300',
    ];
    
    $statusLabels = [
        'open' => 'Terbuka',
        'in_progress' => 'Dalam Proses',
        'resolved' => 'Selesai',
        'rejected' => 'Ditolak',
    ];
@endphp
<div class="grid grid-cols-12 gap-4 md:gap-6">
  <div class="col-span-12">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold text-black dark:text-white">Manajemen Pengaduan</h2>
          <p class="text-sm text-gray-500 mt-1">Kelola pengaduan dari warga</p>
        </div>
        <!-- <x-button as="a" href="{{ route('admin.complaints.create') }}" variant="primary" size="md">Tambah Pengaduan</x-button> -->
      </div>

      @include('partials.flash')

      <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="w-full md:w-[260px]">
          <x-form.input name="search" label="Cari">{{ request('search') }}</x-form.input>
        </div>
        <div class="w-full md:w-[200px]">
          <x-form.select name="status" label="Status" :options="$statusOptions" placeholder="Semua Status" :value="request('status')" />
        </div>
        <div class="w-full md:w-[200px]">
          <x-form.select name="type" label="Kategori" :options="$typeOptions" placeholder="Semua Kategori" :value="request('type')" />
        </div>
        <div class="flex gap-2">
          <x-button type="submit" variant="secondary">Terapkan</x-button>
          <x-button as="a" href="{{ route('admin.complaints.index') }}" variant="link">Reset</x-button>
        </div>
      </form>

      <x-table :headers="[
          ['label' => 'ID','class'=>'w-[80px]'],
          ['label' => 'Pelapor','class'=>'min-w-[200px]'],
          ['label' => 'Kategori','class'=>'min-w-[120px]'],
          ['label' => 'Status','class'=>'min-w-[150px]'],
          ['label' => 'Kolektor','class'=>'min-w-[200px]'],
          ['label' => 'Tanggal','class'=>'min-w-[150px]'],
          ['label' => 'Aksi','class'=>'w-[180px] text-right']
      ]" empty="Belum ada pengaduan.">
        @foreach($complaints as $complaint)
          <x-table.row>
            <x-table.cell class="font-mono text-sm">#{{ $complaint->id }}</x-table.cell>
            <x-table.cell>
              <div class="flex items-center gap-3">
                @if($complaint->photos->count() > 0)
                  <img src="{{ asset('storage/' . $complaint->photos->first()->photo_url) }}" 
                       alt="Photo" 
                       class="w-10 h-10 object-cover rounded-lg flex-shrink-0">
                @else
                  <div class="w-10 h-10 bg-gray-200 dark:bg-gray-700 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                  </div>
                @endif
                <div class="flex-1 min-w-0">
                  <span class="block font-semibold text-gray-900 dark:text-white">{{ $complaint->user->name }}</span>
                  @if($complaint->serviceAccount)
                    <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $complaint->serviceAccount->account_number }}</span>
                  @endif
                </div>
              </div>
            </x-table.cell>
            <x-table.cell muted>
              <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                {{ ucfirst($complaint->type) }}
              </span>
            </x-table.cell>
            <x-table.cell muted>
              <div x-data="{ open: false }">
                <button @click="open = true" type="button" class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusBadges[$complaint->status] ?? 'bg-gray-100 text-gray-700' }} hover:opacity-80 transition-opacity">
                  {{ $statusLabels[$complaint->status] ?? ucfirst($complaint->status) }}
                  <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4 4 4-4"></path>
                  </svg>
                </button>
                
                <!-- Modal Popup -->
                <div x-show="open" 
                     x-cloak
                     @click.self="open = false"
                     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
                     style="margin: 0;">
                  <div @click.away="open = false" class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-md mx-4">
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                      <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Ubah Status Pengaduan #{{ $complaint->id }}</h3>
                    </div>
                    <div class="p-6 space-y-2">
                      @foreach($statusOptions as $option)
                        <form action="{{ route('admin.complaints.update-status', $complaint) }}" method="POST">
                          @csrf
                          <input type="hidden" name="status" value="{{ $option['value'] }}">
                          <button type="submit" class="w-full text-left px-4 py-3 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors {{ $complaint->status === $option['value'] ? 'bg-gray-100 dark:bg-gray-700 font-semibold' : '' }}">
                            <div class="flex items-center justify-between">
                              <span>{{ $option['label'] }}</span>
                              @if($complaint->status === $option['value'])
                                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                              @endif
                            </div>
                          </button>
                        </form>
                      @endforeach
                    </div>
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-end">
                      <button @click="open = false" type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                        Batal
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </x-table.cell>
            <x-table.cell muted>
              <div x-data="{ open: false }">
                @if($complaint->assignee)
                  <button @click="open = true" type="button" class="inline-flex items-center gap-1 text-sm hover:underline text-blue-600 dark:text-blue-400">
                    {{ $complaint->assignee->name }}
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4 4 4-4"></path>
                    </svg>
                  </button>
                @else
                  <button @click="open = true" type="button" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Tugaskan
                  </button>
                @endif
                
                <!-- Modal Popup -->
                <div x-show="open" 
                     x-cloak
                     @click.self="open = false"
                     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
                     style="margin: 0;">
                  <div @click.away="open = false" class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-md mx-4 max-h-[80vh] flex flex-col">
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                      <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Tugaskan Collector - Pengaduan #{{ $complaint->id }}</h3>
                    </div>
                    <div class="p-6 space-y-2 overflow-y-auto">
                      @if($collectors->count() > 0)
                        @foreach($collectors as $collector)
                          <form action="{{ route('admin.complaints.assign-collector', $complaint) }}" method="POST">
                            @csrf
                            <input type="hidden" name="assignee_id" value="{{ $collector->id }}">
                            <button type="submit" class="w-full text-left px-4 py-3 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors {{ $complaint->assignee_id === $collector->id ? 'bg-gray-100 dark:bg-gray-700 font-semibold' : '' }}">
                              <div class="flex items-center justify-between">
                                <div>
                                  <div class="font-medium text-gray-900 dark:text-white">{{ $collector->name }}</div>
                                  <div class="text-xs text-gray-500 dark:text-gray-400">{{ $collector->email }}</div>
                                </div>
                                @if($complaint->assignee_id === $collector->id)
                                  <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                  </svg>
                                @endif
                              </div>
                            </button>
                          </form>
                        @endforeach
                      @else
                        <div class="text-center py-8 text-gray-500">
                          <svg class="w-12 h-12 mx-auto mb-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                          </svg>
                          <p>Tidak ada collector tersedia</p>
                        </div>
                      @endif
                    </div>
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-end">
                      <button @click="open = false" type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                        Batal
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </x-table.cell>
            <x-table.cell muted>{{ $complaint->created_at->translatedFormat('d M Y H:i') }}</x-table.cell>
            <x-table.cell class="text-right" muted>
              <div class="flex justify-end gap-2">
                <x-button as="a" href="{{ route('admin.complaints.show', $complaint) }}" variant="secondary" size="sm" title="Lihat">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                  </svg>
                </x-button>
                <!-- <x-button as="a" href="{{ route('admin.complaints.edit', $complaint) }}" variant="secondary" size="sm">Edit</x-button> -->
                <form action="{{ route('admin.complaints.destroy', $complaint) }}" method="POST" onsubmit="return confirm('Hapus pengaduan ini?')">
                  @csrf
                  @method('DELETE')
                  <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                </form>
              </div>
            </x-table.cell>
          </x-table.row>
        @endforeach
      </x-table>

      <div class="mt-4">{{ $complaints->links() }}</div>
    </div>
  </div>
</div>
@endsection
