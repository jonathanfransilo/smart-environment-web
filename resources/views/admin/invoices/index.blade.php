@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Invoices',
    'endpoint' => 'invoices',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'invoice_number', 'label' => 'Nomor'],
      ['key' => 'service_account_id', 'label' => 'Akun'],
      ['key' => 'status', 'label' => 'Status'],
      ['key' => 'total_amount', 'label' => 'Total'],
      ['key' => 'issued_at', 'label' => 'Diterbitkan'],
      ['key' => 'paid_at', 'label' => 'Dibayar'],
    ],
    'filters' => [
      'status' => ['label' => 'Status', 'value' => ''],
      'invoice_number' => ['label' => 'Nomor', 'value' => ''],
    ],
    'createFields' => [
      'waste_delivery_id' => ['label' => 'Delivery (ID)', 'value' => ''],
      'service_account_id' => ['label' => 'Akun (ID)', 'value' => ''],
      'invoice_number' => ['label' => 'Nomor', 'value' => ''],
      'va_number' => ['label' => 'VA', 'value' => ''],
      'va_expiry_at' => ['label' => 'VA Expiry (YYYY-MM-DD HH:MM:SS)', 'value' => ''],
      'total_amount' => ['label' => 'Total', 'value' => '0'],
      'status' => ['label' => 'Status (not_paid/paid/cancelled)', 'value' => 'not_paid'],
      'issued_at' => ['label' => 'Diterbitkan (YYYY-MM-DD HH:MM:SS)', 'value' => ''],
      'paid_at' => ['label' => 'Dibayar (YYYY-MM-DD HH:MM:SS)', 'value' => ''],
    ],
  ])
@endsection
