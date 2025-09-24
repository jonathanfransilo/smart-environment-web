@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Artikel',
    'endpoint' => 'articles',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'title', 'label' => 'Judul'],
      ['key' => 'slug', 'label' => 'Slug'],
      ['key' => 'status', 'label' => 'Status'],
    ],
    'filters' => [
      'title' => ['label' => 'Cari Judul', 'value' => ''],
      'status' => ['label' => 'Status', 'value' => ''],
    ],
    'createFields' => [
      'title' => ['label' => 'Judul', 'value' => ''],
      'slug' => ['label' => 'Slug', 'value' => ''],
      'content' => ['label' => 'Konten', 'value' => ''],
      'status' => ['label' => 'Status (draft/published/archived)', 'value' => 'draft'],
    ],
  ])
@endsection
