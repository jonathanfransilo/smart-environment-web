@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Verifikasi Koleksi',
    'endpoint' => 'waste-collections',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'waste_delivery_id', 'label' => 'Delivery'],
      ['key' => 'collector_id', 'label' => 'Collector'],
      ['key' => 'status', 'label' => 'Status'],
      ['key' => 'collected_at', 'label' => 'Waktu'],
      ['key' => 'total_weight', 'label' => 'Berat'],
    ],
    'filters' => [
      'status' => ['label' => 'Status', 'value' => ''],
    ],
    'createFields' => [
      'waste_delivery_id' => ['label' => 'Delivery (ID)', 'value' => ''],
      'collector_id' => ['label' => 'Collector (User ID)', 'value' => ''],
      'waste_carry_id' => ['label' => 'Carry (ID)', 'value' => ''],
      'collected_at' => ['label' => 'Waktu (YYYY-MM-DD HH:MM:SS)', 'value' => ''],
      'status' => ['label' => 'Status (pending/verified/rejected)', 'value' => 'pending'],
      'total_weight' => ['label' => 'Berat', 'value' => ''],
      'evidence_photo_url' => ['label' => 'Foto', 'value' => ''],
      'note' => ['label' => 'Catatan', 'value' => ''],
    ],
  ])
@endsection
