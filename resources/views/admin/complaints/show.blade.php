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

<!-- Header -->
<div class="mb-6 flex items-start justify-between">
  <div>
    <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Pengaduan #{{ $complaint->id }}</h1>
    <div class="flex items-center gap-3">
      <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium {{ $statusBadges[$complaint->status] ?? 'bg-gray-100 text-gray-700' }}">
        {{ $statusLabels[$complaint->status] ?? ucfirst($complaint->status) }}
      </span>
      <span class="text-sm text-gray-500">{{ $complaint->created_at->translatedFormat('d F Y, H:i') }}</span>
    </div>
  </div>
  <div class="flex gap-2">
    <!-- <x-button as="a" href="{{ route('admin.complaints.edit', $complaint) }}" variant="secondary" size="sm">Edit</x-button> -->
    <x-button as="a" href="{{ route('admin.complaints.index') }}" variant="secondary" size="sm">Kembali</x-button>
  </div>
</div>

@include('partials.flash')

<!-- Main Content -->
<div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
  <!-- Informasi Pengaduan Section -->
  <div class="p-6 border-b border-gray-200 dark:border-gray-700">
    <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6">Informasi Pengaduan</h2>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <!-- Pelapor -->
      <div class="md:col-span-2">
        <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide block mb-3">Pelapor</label>
        <div class="flex items-center gap-3">
          <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
          </div>
          <div>
            <p class="font-semibold text-gray-900 dark:text-white text-lg">{{ $complaint->user->name }}</p>
            <p class="text-sm text-gray-500">{{ $complaint->user->email }}</p>
          </div>
        </div>
      </div>

      <!-- Tipe Pengaduan -->
      <div>
        <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide block mb-3">Kategori</label>
        <div class="px-4 py-3 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-gray-200 dark:border-gray-700">
          <p class="font-semibold text-gray-900 dark:text-white capitalize">{{ $complaint->type }}</p>
        </div>
      </div>

      <!-- Status -->
      <div>
        <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide block mb-3">Status</label>
        <div class="px-4 py-3 rounded-lg {{ $statusBadges[$complaint->status] ?? 'bg-gray-100 text-gray-700' }}">
          <p class="font-semibold">{{ $statusLabels[$complaint->status] ?? ucfirst($complaint->status) }}</p>
        </div>
      </div>

      <!-- Akun Layanan -->
      @if($complaint->serviceAccount)
        <div>
          <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide block mb-3">Akun Layanan</label>
          <div class="px-4 py-3 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-gray-200 dark:border-gray-700">
            <p class="font-semibold text-gray-900 dark:text-white">{{ $complaint->serviceAccount->account_number }}</p>
            @if($complaint->serviceAccount->area)
              <p class="text-xs text-gray-500 mt-1">{{ $complaint->serviceAccount->area->name }}</p>
            @endif
          </div>
        </div>
      @endif

      <!-- Kolektor -->
      <div>
        <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide block mb-3">Kolektor</label>
        @if($complaint->assignee)
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center flex-shrink-0">
              <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <div>
              <p class="font-semibold text-gray-900 dark:text-white text-sm">{{ $complaint->assignee->name }}</p>
              <p class="text-xs text-gray-500">{{ $complaint->assignee->email }}</p>
            </div>
          </div>
        @else
          <div class="px-4 py-3 bg-gray-50 dark:bg-gray-900/50 rounded-lg border border-gray-200 dark:border-gray-700 text-center">
            <p class="text-sm text-gray-500 italic">Belum ditugaskan</p>
          </div>
        @endif
      </div>

      <!-- Timeline -->
      <div class="lg:col-span-2">
        <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide block mb-3">Timeline</label>
        <div class="space-y-2">
          <div class="flex items-center gap-2 text-sm">
            <svg class="w-4 h-4 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
            </svg>
            <div>
              <p class="font-medium text-gray-900 dark:text-white">Dibuat {{ $complaint->created_at->translatedFormat('d M Y, H:i') }}</p>
            </div>
          </div>
          <div class="flex items-center gap-2 text-sm">
            <svg class="w-4 h-4 text-yellow-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
            </svg>
            <div>
              <p class="font-medium text-gray-900 dark:text-white">Update {{ $complaint->updated_at->translatedFormat('d M Y, H:i') }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Deskripsi Section -->
  <div class="p-6 border-b border-gray-200 dark:border-gray-700">
    <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Deskripsi Pengaduan</h2>
    <div class="bg-gray-50 dark:bg-gray-900/50 rounded-lg p-6 border border-gray-200 dark:border-gray-700">
      <p class="text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-wrap">{{ $complaint->description }}</p>
    </div>
  </div>

  <!-- Foto Bukti Section -->
  @if($complaint->photos->count() > 0)
    <div class="p-6 border-b border-gray-200 dark:border-gray-700">
      <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Foto Bukti</h2>
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
        @foreach($complaint->photos as $photo)
          <a href="{{ asset('storage/' . $photo->photo_url) }}" target="_blank" class="group relative overflow-hidden rounded-lg">
            <img src="{{ asset('storage/' . $photo->photo_url) }}" 
                 alt="Foto {{ $photo->order }}" 
                 class="w-full h-32 object-cover rounded-lg shadow-md group-hover:shadow-lg transition-all group-hover:scale-105">
            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-all rounded-lg flex items-center justify-center">
              <svg class="w-6 h-6 text-white opacity-0 group-hover:opacity-100 transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4m-4-6l-4 4m0 0l-4-4m4 4v12"></path>
              </svg>
            </div>
            <span class="block mt-2 text-xs text-gray-500 text-center font-medium">Foto {{ $photo->order }}</span>
          </a>
        @endforeach
      </div>
    </div>
  @endif

  <!-- Actions -->
  <div class="p-6 flex gap-3">
    <!-- <x-button as="a" href="{{ route('admin.complaints.edit', $complaint) }}" variant="primary" size="md" class="flex-1 justify-center">
      <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
      </svg>
      Edit Pengaduan
    </x-button> -->
    
    <form action="{{ route('admin.complaints.destroy', $complaint) }}" method="POST" onsubmit="return confirm('Hapus pengaduan ini?')" class="flex-1">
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

@endsection
