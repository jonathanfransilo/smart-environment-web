@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Audit Logs',
    'endpoint' => 'audit-logs',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'user_id', 'label' => 'User ID'],
      ['key' => 'action', 'label' => 'Aksi'],
      ['key' => 'object_type', 'label' => 'Objek'],
      ['key' => 'object_id', 'label' => 'Objek ID'],
      ['key' => 'ip_address', 'label' => 'IP'],
      ['key' => 'created_at', 'label' => 'Waktu'],
    ],
    'filters' => [
      'action' => ['label' => 'Cari Aksi', 'value' => ''],
      'object_type' => ['label' => 'Objek', 'value' => ''],
    ],
    'createFields' => [],
    'canCreate' => false,
    'canEdit' => false,
    'canDelete' => false,
  ])
@endsection
