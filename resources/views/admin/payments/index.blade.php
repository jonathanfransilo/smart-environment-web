@extends('layouts.master')

@section('content')
  @include('admin.partials.crud-index', [
    'title' => 'Payments',
    'endpoint' => 'payments',
    'columns' => [
      ['key' => 'id', 'label' => 'ID'],
      ['key' => 'invoice_id', 'label' => 'Invoice'],
      ['key' => 'amount', 'label' => 'Jumlah'],
      ['key' => 'payment_method', 'label' => 'Metode'],
      ['key' => 'provider_transaction_id', 'label' => 'Transaksi'],
    ],
    'filters' => [
      'payment_method' => ['label' => 'Metode', 'value' => ''],
    ],
    'createFields' => [
      'invoice_id' => ['label' => 'Invoice (ID)', 'value' => ''],
      'amount' => ['label' => 'Jumlah', 'value' => '0'],
      'payment_method' => ['label' => 'Metode', 'value' => ''],
      'provider_transaction_id' => ['label' => 'Transaksi', 'value' => ''],
    ],
  ])
@endsection
