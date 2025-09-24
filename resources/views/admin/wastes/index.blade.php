@extends('layouts.master')

@section('title','Daftar Harga Sampah')

@section('content')
<div class="grid grid-cols-12 gap-4 md:gap-6">
  <div class="col-span-12">
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h2 class="text-2xl font-bold text-black dark:text-white">Daftar Harga Sampah</h2>
          <p class="text-sm text-gray-500 mt-1">Kelola harga sampah berdasarkan jenis dan ukurannya.</p>
        </div>
        <div>
          <a href="{{ route('admin.wastes.create') }}" class="btn btn-primary">Tambah Harga Sampah</a>
        </div>
      </div>

      @include('partials.flash')

      <div class="overflow-auto">
        <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Jenis Sampah</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Ukuran</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Harga</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Berlaku Dari</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            @forelse($wastePricings as $pricing)
              <tr>
                <td class="px-4 py-3 text-sm text-gray-800 capitalize">{{ $pricing->waste->category }} @if($pricing->waste->code) <span class="text-gray-400">({{ $pricing->waste->code }})</span> @endif</td>
                <td class="px-4 py-3 text-sm text-gray-800">{{ $pricing->size->name }}</td>
                <td class="px-4 py-3 text-sm text-gray-800">Rp {{ number_format($pricing->price, 2, ',', '.') }}</td>
                <td class="px-4 py-3 text-sm text-gray-800">{{ \Carbon\Carbon::parse($pricing->effective_from)->translatedFormat('d F Y') }}</td>
                <td class="px-4 py-3 text-sm">
                  <div class="flex items-center gap-2">
                    <a href="{{ route('admin.wastes.edit', $pricing->id) }}" class="text-blue-500 hover:text-blue-700">Edit</a>
                    <form action="{{ route('admin.wastes.destroy', $pricing->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus harga ini?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="text-red-500 hover:text-red-700">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data harga sampah.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="mt-4">
        {{ $wastePricings->links() }}
      </div>
    </div>
  </div>
</div>
@endsection
