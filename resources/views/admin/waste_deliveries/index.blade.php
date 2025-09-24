@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Deliveries',
    'endpoint' => 'waste-deliveries',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'service_account_id', 'label' => 'Akun Layanan'],
      ['key' => 'user_id', 'label' => 'Petugas'],
      ['key' => 'status', 'label' => 'Status'],
      ['key' => 'scheduled_at', 'label' => 'Jadwal'],
      ['key' => 'total_amount', 'label' => 'Total'],
    ],
    'filters' => [
      'status' => ['label' => 'Status', 'value' => ''],
      'service_account_id' => ['label' => 'Akun', 'value' => ''],
    ],
    'createFields' => [
      'service_account_id' => ['label' => 'Akun Layanan (ID)', 'value' => ''],
      'user_id' => ['label' => 'Petugas (ID)', 'value' => ''],
      'status' => ['label' => 'Status', 'value' => 'scheduled'],
      'scheduled_at' => ['label' => 'Jadwal (YYYY-MM-DD HH:MM:SS)', 'value' => ''],
      'note' => ['label' => 'Catatan', 'value' => ''],
      'total_amount' => ['label' => 'Total', 'value' => '0'],
    ],
  ])
@endsection
