@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Komplain',
    'endpoint' => 'complaints',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'user_id', 'label' => 'Pelapor'],
      ['key' => 'service_account_id', 'label' => 'Akun Layanan'],
      ['key' => 'assignee_id', 'label' => 'Petugas'],
      ['key' => 'type', 'label' => 'Tipe'],
      ['key' => 'status', 'label' => 'Status'],
      ['key' => 'created_at', 'label' => 'Dibuat'],
    ],
    'filters' => [
      'status' => ['label' => 'Status', 'value' => ''],
      'type' => ['label' => 'Tipe', 'value' => ''],
    ],
    'createFields' => [
      'user_id' => ['label' => 'Pelapor (User ID)', 'value' => ''],
      'service_account_id' => ['label' => 'Akun Layanan (ID)', 'value' => ''],
      'assignee_id' => ['label' => 'Petugas (User ID)', 'value' => ''],
      'type' => ['label' => 'Tipe', 'value' => ''],
      'description' => ['label' => 'Deskripsi', 'value' => ''],
      'evidence_photo_url' => ['label' => 'Foto', 'value' => ''],
      'status' => ['label' => 'Status (open/in_progress/resolved/rejected)', 'value' => 'open'],
    ],
  ])
@endsection
