@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Penugasan Collector',
    'endpoint' => 'collector-assignments',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'user_id', 'label' => 'Collector'],
      ['key' => 'area_id', 'label' => 'Area'],
      ['key' => 'start_date', 'label' => 'Mulai'],
      ['key' => 'end_date', 'label' => 'Selesai'],
    ],
    'filters' => [
      'user_id' => ['label' => 'Collector ID', 'value' => ''],
      'area_id' => ['label' => 'Area ID', 'value' => ''],
    ],
    'createFields' => [
      'user_id' => ['label' => 'Collector (User ID)', 'value' => ''],
      'area_id' => ['label' => 'Area (ID)', 'value' => ''],
      'start_date' => ['label' => 'Mulai (YYYY-MM-DD)', 'value' => ''],
      'end_date' => ['label' => 'Selesai (YYYY-MM-DD)', 'value' => ''],
    ],
  ])
@endsection
