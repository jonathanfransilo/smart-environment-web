@extends('layouts.master')

@section('title','Edit Pembayaran')

@section('content')
<div class="grid grid-cols-12 gap-4 md:gap-6">
  <div class="col-span-12">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="mb-6">
        <div class="flex items-center gap-3 mb-2">
          <x-button as="a" href="{{ route('admin.payments.index') }}" variant="secondary" size="sm">
            ← Kembali
          </x-button>
        </div>
        <h2 class="text-2xl font-bold text-black dark:text-white">Edit Pembayaran</h2>
        <p class="text-sm text-gray-500 mt-1">Update informasi pembayaran.</p>
      </div>

      @include('partials.flash')

      <form action="{{ route('admin.payments.update', $payment->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Invoice -->
          <div class="md:col-span-2">
            <label for="invoice_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              Tagihan <span class="text-red-500">*</span>
            </label>
            <select name="invoice_id" id="invoice_id" required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-800 dark:border-gray-700 dark:text-white @error('invoice_id') border-red-500 @enderror">
              <option value="">Pilih Tagihan</option>
              @foreach($invoices as $inv)
                <option value="{{ $inv->id }}" {{ (old('invoice_id') ?? $payment->invoice_id) == $inv->id ? 'selected' : '' }}>
                  {{ $inv->invoice_number }} - {{ $inv->serviceAccount?->user?->name ?? $inv->serviceAccount?->name }} - Rp {{ number_format($inv->total_amount, 0, ',', '.') }}
                </option>
              @endforeach
            </select>
            @error('invoice_id')
              <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
          </div>

          <!-- Amount -->
          <div>
            <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              Jumlah (Rp) <span class="text-red-500">*</span>
            </label>
            <input type="number" name="amount" id="amount" value="{{ old('amount', $payment->amount) }}" required min="0" step="1"
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-800 dark:border-gray-700 dark:text-white @error('amount') border-red-500 @enderror"
                   placeholder="50000">
            @error('amount')
              <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
          </div>

          <!-- Payment Method -->
          <div>
            <label for="payment_method" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              Metode Pembayaran <span class="text-red-500">*</span>
            </label>
            <select name="payment_method" id="payment_method" required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-800 dark:border-gray-700 dark:text-white @error('payment_method') border-red-500 @enderror">
              <option value="">Pilih Metode</option>
              <option value="bank_transfer" {{ old('payment_method') ?? $payment->payment_method == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
              <option value="echannel" {{ old('payment_method') ?? $payment->payment_method == 'echannel' ? 'selected' : '' }}>E-Channel (Mandiri)</option>
              <option value="qris" {{ old('payment_method') ?? $payment->payment_method == 'qris' ? 'selected' : '' }}>QRIS</option>
              <option value="gopay" {{ old('payment_method') ?? $payment->payment_method == 'gopay' ? 'selected' : '' }}>GoPay</option>
              <option value="shopeepay" {{ old('payment_method') ?? $payment->payment_method == 'shopeepay' ? 'selected' : '' }}>ShopeePay</option>
              <option value="cash" {{ old('payment_method') ?? $payment->payment_method == 'cash' ? 'selected' : '' }}>Cash</option>
            </select>
            @error('payment_method')
              <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
          </div>

          <!-- Payment Type -->
          <div>
            <label for="payment_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              Tipe Pembayaran
            </label>
            <select name="payment_type" id="payment_type"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-800 dark:border-gray-700 dark:text-white @error('payment_type') border-red-500 @enderror">
              <option value="">Pilih Tipe</option>
              <option value="virtual_account" {{ old('payment_type') ?? $payment->payment_type == 'virtual_account' ? 'selected' : '' }}>Virtual Account</option>
              <option value="qris" {{ old('payment_type') ?? $payment->payment_type == 'qris' ? 'selected' : '' }}>QRIS</option>
              <option value="ewallet" {{ old('payment_type') ?? $payment->payment_type == 'ewallet' ? 'selected' : '' }}>E-Wallet</option>
            </select>
            @error('payment_type')
              <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
          </div>

          <!-- Payment Channel -->
          <div>
            <label for="payment_channel" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              Channel
            </label>
            <input type="text" name="payment_channel" id="payment_channel" value="{{ old('payment_channel', $payment->payment_channel) }}"
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-800 dark:border-gray-700 dark:text-white @error('payment_channel') border-red-500 @enderror"
                   placeholder="BCA, BNI, Mandiri, dll">
            @error('payment_channel')
              <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
          </div>

          <!-- Provider Transaction ID -->
          <div>
            <label for="provider_transaction_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              Provider Transaction ID
            </label>
            <input type="text" name="provider_transaction_id" id="provider_transaction_id" value="{{ old('provider_transaction_id', $payment->provider_transaction_id) }}"
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-800 dark:border-gray-700 dark:text-white @error('provider_transaction_id') border-red-500 @enderror"
                   placeholder="TRX-ABC123">
            @error('provider_transaction_id')
              <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
          </div>

          <!-- Midtrans Transaction ID -->
          <div>
            <label for="midtrans_transaction_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              Midtrans Transaction ID
            </label>
            <input type="text" name="midtrans_transaction_id" id="midtrans_transaction_id" value="{{ old('midtrans_transaction_id', $payment->midtrans_transaction_id) }}"
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-800 dark:border-gray-700 dark:text-white @error('midtrans_transaction_id') border-red-500 @enderror"
                   placeholder="ORDER-123456">
            @error('midtrans_transaction_id')
              <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
          </div>

          <!-- Status -->
          <div>
            <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              Status <span class="text-red-500">*</span>
            </label>
            <select name="status" id="status" required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-800 dark:border-gray-700 dark:text-white @error('status') border-red-500 @enderror">
              <option value="pending" {{ old('status') ?? $payment->status == 'pending' ? 'selected' : '' }}>Pending</option>
              <option value="settlement" {{ old('status') ?? $payment->status == 'settlement' ? 'selected' : '' }}>Settlement</option>
              <option value="success" {{ old('status') ?? $payment->status == 'success' ? 'selected' : '' }}>Success</option>
              <option value="failed" {{ old('status') ?? $payment->status == 'failed' ? 'selected' : '' }}>Failed</option>
              <option value="cancelled" {{ old('status') ?? $payment->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
              <option value="expired" {{ old('status') ?? $payment->status == 'expired' ? 'selected' : '' }}>Expired</option>
            </select>
            @error('status')
              <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
          </div>

          <!-- Metadata (JSON) -->
          <div class="md:col-span-2">
            <label for="metadata" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
              Metadata (JSON Format - Opsional)
            </label>
            <textarea name="metadata" id="metadata" rows="3"
                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-800 dark:border-gray-700 dark:text-white @error('metadata') border-red-500 @enderror"
                      placeholder='{"key": "value"}'>{{ old('metadata', json_encode($payment->metadata, JSON_PRETTY_PRINT)) }}</textarea>
            @error('metadata')
              <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
            <p class="mt-1 text-xs text-gray-500">Contoh: {"notes": "Pembayaran manual", "verified_by": "Admin"}</p>
          </div>
        </div>

        <div class="flex justify-end gap-3 pt-6 border-t border-gray-200 dark:border-gray-700">
          <x-button as="a" href="{{ route('admin.payments.index') }}" variant="secondary" size="md">Batal</x-button>
          <x-button type="submit" variant="primary" size="md">Update Pembayaran</x-button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
