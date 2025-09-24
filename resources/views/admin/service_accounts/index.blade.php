@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Akun Layanan',
    'endpoint' => 'service-accounts',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'user_id', 'label' => 'User'],
      ['key' => 'area_id', 'label' => 'Area'],
      ['key' => 'name', 'label' => 'Nama'],
      ['key' => 'status', 'label' => 'Status'],
    ],
    'filters' => [
      'name' => ['label' => 'Cari Nama', 'value' => ''],
      'status' => ['label' => 'Status', 'value' => ''],
    ],
    'createFields' => [
      'user_id' => ['label' => 'User ID', 'value' => ''],
      'area_id' => ['label' => 'Area ID', 'value' => ''],
      'name' => ['label' => 'Nama', 'value' => ''],
      'address' => ['label' => 'Alamat', 'value' => ''],
      'latitude' => ['label' => 'Latitude', 'value' => ''],
      'longitude' => ['label' => 'Longitude', 'value' => ''],
      'note' => ['label' => 'Catatan', 'value' => ''],
      'status' => ['label' => 'Status (active/inactive)', 'value' => 'active'],
    ],
  ])
@endsection
