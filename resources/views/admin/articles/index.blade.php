@extends('layouts.master')

@section('title','Artikel')

@section('content')
@php
    $statusBadges = [
        'draft' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        'published' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
        'archived' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
    ];
@endphp
<div class="grid grid-cols-12 gap-4 md:gap-6">
  <div class="col-span-12">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold text-black dark:text-white">Manajemen Artikel</h2>
          <p class="text-sm text-gray-500 mt-1">Buat, kelola, dan arsipkan artikel informasi.</p>
        </div>
        <x-button as="a" href="{{ route('admin.articles.create') }}" variant="primary" size="md">Tambah Artikel</x-button>
      </div>

      @include('partials.flash')

      <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="w-full md:w-[260px]">
          <x-form.input name="search" label="Cari Judul">{{ request('search') }}</x-form.input>
        </div>
        <div class="w-full md:w-[220px]">
          <x-form.select name="status" label="Status" :options="$statusOptions" placeholder="Semua Status" :value="request('status')" />
        </div>
        <div class="flex gap-2">
          <x-button type="submit" variant="secondary">Terapkan</x-button>
          <x-button as="a" href="{{ route('admin.articles.index') }}" variant="link">Reset</x-button>
        </div>
      </form>

      <x-table :headers="[
          ['label' => 'Judul & Ringkasan','class'=>'min-w-[240px]'],
          ['label' => 'Status','class'=>'min-w-[120px]'],
          ['label' => 'Diperbarui','class'=>'min-w-[150px]'],
          ['label' => 'Penulis','class'=>'min-w-[140px]'],
          ['label' => 'Actions','class'=>'w-[140px] text-right']
      ]" empty="Belum ada artikel.">
        @foreach($articles as $article)
          <x-table.row>
            <x-table.cell class="align-top">
              <span class="block text-base font-semibold text-gray-900 dark:text-white">{{ $article->title }}</span>
              @if($article->summary)
                <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($article->summary, 120) }}</span>
              @endif
              <span class="mt-1 block text-xs text-gray-400">Slug: {{ $article->slug }}</span>
            </x-table.cell>
            <x-table.cell muted>
              <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusBadges[$article->status] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                {{ ucfirst($article->status) }}
              </span>
            </x-table.cell>
            <x-table.cell muted>
              {{ optional($article->updated_at)->translatedFormat('d M Y H:i') ?? '—' }}
              @if($article->published_at)
                <span class="block text-xs text-gray-400">Publikasi: {{ $article->published_at->translatedFormat('d M Y H:i') }}</span>
              @endif
            </x-table.cell>
            <x-table.cell muted>{{ $article->author->name ?? '—' }}</x-table.cell>
            <x-table.cell class="text-right" muted>
              <div class="flex justify-end gap-2">
                <x-button as="a" href="{{ route('admin.articles.edit', $article) }}" variant="secondary" size="sm">Edit</x-button>
                <form action="{{ route('admin.articles.destroy', $article) }}" method="POST" onsubmit="return confirm('Hapus artikel ini?')">
                  @csrf
                  @method('DELETE')
                  <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                </form>
              </div>
            </x-table.cell>
          </x-table.row>
        @endforeach
      </x-table>

      <div class="mt-4">{{ $articles->links() }}</div>
    </div>
  </div>
</div>
@endsection
