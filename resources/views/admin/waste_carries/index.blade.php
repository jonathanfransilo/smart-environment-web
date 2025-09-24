@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Pengangkutan ke TPS/TPA',
    'endpoint' => 'waste-carries',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'operator_id', 'label' => 'Operator'],
      ['key' => 'vehicle_plate', 'label' => 'Kendaraan'],
      ['key' => 'carried_at', 'label' => 'Waktu'],
      ['key' => 'origin', 'label' => 'Asal'],
      ['key' => 'destination_id', 'label' => 'Tujuan'],
      ['key' => 'total_weight', 'label' => 'Berat'],
    ],
    'filters' => [
      'destination_id' => ['label' => 'Tujuan (ID)', 'value' => ''],
    ],
    'createFields' => [
      'operator_id' => ['label' => 'Operator (User ID)', 'value' => ''],
      'vehicle_plate' => ['label' => 'No. Polisi', 'value' => ''],
      'carried_at' => ['label' => 'Waktu (YYYY-MM-DD HH:MM:SS)', 'value' => ''],
      'origin' => ['label' => 'Asal', 'value' => ''],
      'destination_id' => ['label' => 'Tujuan (TPS/TPA ID)', 'value' => ''],
      'total_weight' => ['label' => 'Berat', 'value' => ''],
      'note' => ['label' => 'Catatan', 'value' => ''],
    ],
  ])
@endsection
