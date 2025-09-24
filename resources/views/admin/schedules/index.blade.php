@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Jadwal Pengangkutan',
    'endpoint' => 'schedules',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'area_id', 'label' => 'Area'],
      ['key' => 'day_of_week', 'label' => 'Hari'],
      ['key' => 'pickup_time', 'label' => 'Waktu'],
    ],
    'filters' => [
      'area_id' => ['label' => 'Area ID', 'value' => ''],
      'day_of_week' => ['label' => 'Hari', 'value' => ''],
    ],
    'createFields' => [
      'area_id' => ['label' => 'Area ID', 'value' => ''],
      'day_of_week' => ['label' => 'Hari (Monday..Sunday)', 'value' => 'Monday'],
      'pickup_time' => ['label' => 'Waktu', 'value' => '07:00:00'],
    ],
  ])
@endsection
