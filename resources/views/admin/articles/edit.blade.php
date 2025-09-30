@extends('layouts.master')

@section('title','Edit Artikel')

@section('content')
@php
    $publishedValue = $article->published_at ? $article->published_at->format('Y-m-d\TH:i') : null;
@endphp
<div class="grid grid-cols-12 gap-4 md:gap-6">
  <div class="col-span-12 lg:col-span-9 xl:col-span-8">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Artikel</h2>
          <p class="text-sm text-gray-500 mt-1">Perbarui konten artikel berikut dan atur status publikasinya.</p>
        </div>
        <x-button as="a" href="{{ route('admin.articles.index') }}" variant="secondary" size="sm">Kembali</x-button>
      </div>

      @include('partials.flash')

      <form action="{{ route('admin.articles.update', $article) }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')
        <x-form.input name="title" label="Judul" required>{{ old('title', $article->title) }}</x-form.input>
        <x-form.input name="slug" label="Slug (opsional)" help="Biarkan kosong untuk dibuat otomatis.">{{ old('slug', $article->slug) }}</x-form.input>
        <x-form.textarea name="summary" label="Ringkasan" rows="3" help="Opsional, maksimal beberapa kalimat.">{{ old('summary', $article->summary) }}</x-form.textarea>
        <x-form.textarea name="content" label="Konten" rows="10" required>{{ old('content', $article->content) }}</x-form.textarea>
        <div class="grid gap-4 md:grid-cols-2">
          <x-form.select name="status" label="Status" :options="$statusOptions" :value="old('status', $article->status)" />
          <x-form.input type="datetime-local" name="published_at" label="Tanggal Publikasi (opsional)">{{ old('published_at', $publishedValue) }}</x-form.input>
        </div>
        <div class="flex justify-end gap-2">
          <x-button as="a" href="{{ route('admin.articles.index') }}" variant="secondary" size="md">Batal</x-button>
          <x-button type="submit" variant="primary" size="md">Simpan Perubahan</x-button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
