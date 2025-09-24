@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'TPS/TPA',
    'endpoint' => 'garbage-dumps',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'name', 'label' => 'Nama'],
      ['key' => 'address', 'label' => 'Alamat'],
      ['key' => 'capacity', 'label' => 'Kapasitas'],
    ],
    'filters' => [
      'name' => ['label' => 'Cari Nama', 'value' => ''],
    ],
    'createFields' => [
      'name' => ['label' => 'Nama', 'value' => ''],
      'address' => ['label' => 'Alamat', 'value' => ''],
      'capacity' => ['label' => 'Kapasitas', 'value' => ''],
    ],
  ])
@endsection
