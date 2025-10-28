@extends('layouts.master')

@section('title','Detail Pengaduan')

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
  <div class="col-span-12 lg:col-span-8">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Detail Pengaduan #{{ $complaint->id }}</h2>
          <div class="flex items-center gap-3 mt-2">
            <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium {{ $statusBadges[$complaint->status] ?? 'bg-gray-100 text-gray-700' }}">
              {{ $statusLabels[$complaint->status] ?? ucfirst($complaint->status) }}
            </span>
            <span class="text-sm text-gray-500">{{ $complaint->created_at->translatedFormat('d F Y, H:i') }}</span>
          </div>
        </div>
        <div class="flex gap-2">
          <x-button as="a" href="{{ route('admin.complaints.edit', $complaint) }}" variant="secondary" size="sm">Edit</x-button>
          <x-button as="a" href="{{ route('admin.complaints.index') }}" variant="secondary" size="sm">Kembali</x-button>
        </div>
      </div>

      @include('partials.flash')

      <div class="space-y-6">
        <!-- Deskripsi -->
        <div>
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">Deskripsi Pengaduan</h3>
          <div class="bg-gray-50 dark:bg-gray-900/50 rounded-lg p-4">
            <p class="text-gray-700 dark:text-gray-300 whitespace-pre-wrap">{{ $complaint->description }}</p>
          </div>
        </div>

        <!-- Foto Bukti -->
        @if($complaint->photos->count() > 0)
          <div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">Foto Bukti</h3>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
              @foreach($complaint->photos as $photo)
                <a href="{{ asset('storage/' . $photo->photo_url) }}" target="_blank" class="block group">
                  <img src="{{ asset('storage/' . $photo->photo_url) }}" 
                       alt="Photo {{ $photo->order }}" 
                       class="w-full h-48 object-cover rounded-lg shadow-md group-hover:shadow-xl transition-shadow">
                  <span class="block mt-2 text-sm text-gray-500 text-center">Foto {{ $photo->order }}</span>
                </a>
              @endforeach
            </div>
          </div>
        @endif
      </div>
    </div>
  </div>

  <!-- Sidebar Info -->
  <div class="col-span-12 lg:col-span-4">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Informasi Pengaduan</h3>
      
      <div class="space-y-4">
        <!-- Pelapor -->
        <div>
          <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Pelapor</label>
          <div class="mt-1 flex items-center gap-2">
            <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900 flex items-center justify-center">
              <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
              </svg>
            </div>
            <div>
              <p class="font-medium text-gray-900 dark:text-white">{{ $complaint->user->name }}</p>
              <p class="text-sm text-gray-500">{{ $complaint->user->email }}</p>
            </div>
          </div>
        </div>

        <hr class="border-gray-200 dark:border-gray-700">

        <!-- Tipe -->
        <div>
          <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Tipe Pengaduan</label>
          <p class="mt-1 font-medium text-gray-900 dark:text-white capitalize">{{ $complaint->type }}</p>
        </div>

        <!-- Akun Layanan -->
        @if($complaint->serviceAccount)
          <div>
            <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Akun Layanan</label>
            <div class="mt-1">
              <p class="font-medium text-gray-900 dark:text-white">{{ $complaint->serviceAccount->account_number }}</p>
              @if($complaint->serviceAccount->area)
                <p class="text-sm text-gray-500">{{ $complaint->serviceAccount->area->name }}</p>
              @endif
            </div>
          </div>
        @endif

        <!-- Kolektor -->
        @if($complaint->assignee)
          <div>
            <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Kolektor yang Menangani</label>
            <div class="mt-1 flex items-center gap-2">
              <div class="w-8 h-8 rounded-full bg-green-100 dark:bg-green-900 flex items-center justify-center">
                <svg class="w-4 h-4 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
              <div>
                <p class="font-medium text-gray-900 dark:text-white">{{ $complaint->assignee->name }}</p>
                <p class="text-sm text-gray-500">{{ $complaint->assignee->email }}</p>
              </div>
            </div>
          </div>
        @else
          <div>
            <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Kolektor yang Menangani</label>
            <p class="mt-1 text-sm text-gray-500 italic">Belum ditugaskan</p>
          </div>
        @endif

        <hr class="border-gray-200 dark:border-gray-700">

        <!-- Timeline -->
        <div>
          <label class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2 block">Timeline</label>
          <div class="space-y-2 text-sm">
            <div class="flex items-start gap-2">
              <svg class="w-4 h-4 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
              </svg>
              <div>
                <p class="text-gray-700 dark:text-gray-300">Dibuat</p>
                <p class="text-gray-500">{{ $complaint->created_at->translatedFormat('d M Y, H:i') }}</p>
              </div>
            </div>
            <div class="flex items-start gap-2">
              <svg class="w-4 h-4 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
              </svg>
              <div>
                <p class="text-gray-700 dark:text-gray-300">Terakhir Update</p>
                <p class="text-gray-500">{{ $complaint->updated_at->translatedFormat('d M Y, H:i') }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700 space-y-2">
        <x-button as="a" href="{{ route('admin.complaints.edit', $complaint) }}" variant="primary" size="md" class="w-full justify-center">
          <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
          </svg>
          Edit Pengaduan
        </x-button>
        
        <form action="{{ route('admin.complaints.destroy', $complaint) }}" method="POST" onsubmit="return confirm('Hapus pengaduan ini?')">
          @csrf
          @method('DELETE')
          <x-button type="submit" variant="danger" size="md" class="w-full justify-center">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
            </svg>
            Hapus Pengaduan
          </x-button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
