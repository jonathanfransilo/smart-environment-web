@extends('layouts.master')

@section('title', 'Monitor Pengambilan Sampah')

@section('content')
<div class="grid grid-cols-12 gap-4 md:gap-6">
    <div class="col-span-12">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <!-- Header -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-black dark:text-white">Monitor Pengambilan Sampah</h2>
                    <p class="text-sm text-gray-500 mt-1">Pantau status pengambilan sampah real-time</p>
                </div>
                <div class="flex gap-2">
                    <button id="btnAutoRefresh" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        <i class="fas fa-sync-alt mr-2"></i>Auto: <span id="autoRefreshStatus">OFF</span>
                    </button>
                    <button id="btnRefresh" class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-white hover:bg-primary/90">
                        <i class="fas fa-sync mr-2"></i>Refresh
                    </button>
                </div>
            </div>

            @include('partials.flash')

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mb-6" id="statisticsCards">
                <!-- Total Pickups -->
                <div class="rounded-xl border border-l-4 border-l-primary border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Total Hari Ini</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="statTotalPickups">-</p>
                        </div>
                        <div class="text-3xl text-gray-300">
                            <i class="fas fa-truck"></i>
                        </div>
                    </div>
                </div>

                <!-- Selesai -->
                <div class="rounded-xl border border-l-4 border-l-green-500 border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Selesai</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="statCollected">-</p>
                        </div>
                        <div class="text-3xl text-gray-300">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>

                <!-- Completion Rate -->
                <div class="rounded-xl border border-l-4 border-l-blue-500 border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div class="flex-1">
                            <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Completion Rate</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white mb-2" id="statCompletionRate">-</p>
                            <div class="w-full bg-gray-200 rounded-full h-2 dark:bg-gray-700">
                                <div class="bg-blue-500 h-2 rounded-full transition-all" id="progressCompletionRate" style="width: 0%"></div>
                            </div>
                        </div>
                        <div class="text-3xl text-gray-300 ml-3">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>

                <!-- Total Pendapatan -->
                <div class="rounded-xl border border-l-4 border-l-yellow-500 border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Total Pendapatan</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="statTotalAmount">-</p>
                        </div>
                        <div class="text-3xl text-gray-300">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <form method="GET" id="filterForm" class="mb-6 grid grid-cols-1 md:grid-cols-5 gap-3">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-black dark:text-white">Tanggal</label>
                    <input type="date" name="date" id="filterDate" value="{{ date('Y-m-d') }}"
                        class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 focus:border-primary focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-black dark:text-white">Area</label>
                    <select name="area_id" id="filterArea"
                        class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 focus:border-primary focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <option value="">Semua Area</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-black dark:text-white">Collector</label>
                    <select name="collector_id" id="filterCollector"
                        class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 focus:border-primary focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <option value="">Semua Collector</option>
                        @foreach($collectors as $collector)
                            <option value="{{ $collector->id }}">{{ $collector->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-black dark:text-white">Status</label>
                    <select name="status" id="filterStatus"
                        class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 focus:border-primary focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <option value="">Semua Status</option>
                        <option value="pending">Pending</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="skipped">Skipped</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-black dark:text-white">Cari</label>
                    <input type="text" name="search" id="filterSearch" placeholder="Cari nama user atau nomor akun..."
                        class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 focus:border-primary focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                </div>
            </form>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3">ID</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Area</th>
                            <th class="px-4 py-3">Collector</th>
                            <th class="px-4 py-3">Jadwal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Konfirmasi</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="pickupsTableBody" class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                                <p>Memuat data...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div id="paginationContainer" class="mt-6 flex items-center justify-between">
                <div class="text-sm text-gray-500" id="paginationInfo">-</div>
                <div id="paginationLinks"></div>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div id="detailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black bg-opacity-50">
    <div class="max-w-4xl w-full mx-4 bg-white rounded-2xl shadow-xl dark:bg-gray-800 max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 px-6 py-4 flex items-center justify-between">
            <h3 class="text-xl font-bold text-gray-800 dark:text-white">Detail Pengambilan</h3>
            <button id="closeModal" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="modalContent" class="p-6">
            <div class="text-center py-8">
                <i class="fas fa-spinner fa-spin text-3xl text-gray-400"></i>
            </div>
        </div>
    </div>
</div>

@push('body:end')
<script>
let autoRefreshInterval = null;
let autoRefreshEnabled = false;

document.addEventListener('DOMContentLoaded', function() {
    loadStatistics();
    loadPickups();

    // Filter changes
    ['filterDate', 'filterArea', 'filterCollector', 'filterStatus'].forEach(id => {
        document.getElementById(id).addEventListener('change', function() {
            loadStatistics();
            loadPickups();
        });
    });

    document.getElementById('filterSearch').addEventListener('keyup', debounce(function() {
        loadPickups();
    }, 500));

    // Manual refresh
    document.getElementById('btnRefresh').addEventListener('click', function() {
        loadStatistics();
        loadPickups();
    });

    // Auto refresh toggle
    document.getElementById('btnAutoRefresh').addEventListener('click', function() {
        const statusSpan = document.getElementById('autoRefreshStatus');
        autoRefreshEnabled = !autoRefreshEnabled;

        console.log('Auto refresh toggled:', autoRefreshEnabled);

        if (autoRefreshEnabled) {
            statusSpan.textContent = 'ON';
            statusSpan.classList.remove('text-gray-700');
            statusSpan.classList.add('text-green-600', 'font-bold');
            this.classList.remove('bg-white', 'border-gray-300', 'text-gray-700');
            this.classList.add('bg-green-50', 'border-green-500', 'text-green-700');

            console.log('Starting auto refresh every 30 seconds');
            autoRefreshInterval = setInterval(function() {
                console.log('Auto refresh triggered at', new Date().toLocaleTimeString());
                loadStatistics();
                loadPickups();
            }, 30000); // 30 seconds
        } else {
            statusSpan.textContent = 'OFF';
            statusSpan.classList.remove('text-green-600', 'font-bold');
            statusSpan.classList.add('text-gray-700');
            this.classList.remove('bg-green-50', 'border-green-500', 'text-green-700');
            this.classList.add('bg-white', 'border-gray-300', 'text-gray-700');

            if (autoRefreshInterval) {
                console.log('Stopping auto refresh');
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
            }
        }
    });

    // Close modal
    document.getElementById('closeModal').addEventListener('click', function() {
        const modal = document.getElementById('detailModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    });

    document.getElementById('detailModal').addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.add('hidden');
            this.classList.remove('flex');
        }
    });
});

function loadStatistics() {
    const params = new URLSearchParams(getFilterParams());

    fetch('{{ route('admin.pickups.statistics') }}?' + params.toString())
        .then(response => response.json())
        .then(response => {
            console.log('Statistics:', response);
            const data = response.data || {};
            document.getElementById('statTotalPickups').textContent = data.total_pickups || 0;
            document.getElementById('statCollected').textContent = data.by_status?.completed || 0;

            const rate = parseFloat(data.completion_rate || 0).toFixed(1);
            document.getElementById('statCompletionRate').textContent = rate + '%';
            document.getElementById('progressCompletionRate').style.width = rate + '%';

            const amount = parseFloat(data.total_amount || 0);
            document.getElementById('statTotalAmount').textContent = 'Rp ' + amount.toLocaleString('id-ID');
        })
        .catch(error => {
            console.error('Error loading statistics:', error);
        });
}

function loadPickups(page = 1) {
    const params = getFilterParams();
    params.page = page;
    const queryString = new URLSearchParams(params).toString();

    document.getElementById('pickupsTableBody').innerHTML = `
        <tr>
            <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                <p>Memuat data...</p>
            </td>
        </tr>
    `;

    fetch('{{ route('admin.pickups.monitor.data') }}?' + queryString)
        .then(response => response.json())
        .then(response => {
            console.log('Response:', response);
            renderTable(response.data);
            renderPagination(response.pagination);
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('pickupsTableBody').innerHTML = `
                <tr>
                    <td colspan="9" class="px-4 py-8 text-center text-red-500">
                        <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
                        <p>Gagal memuat data</p>
                    </td>
                </tr>
            `;
        });
}

function renderTable(pickups) {
    const tbody = document.getElementById('pickupsTableBody');
    if (!pickups || pickups.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                    <i class="fas fa-inbox text-2xl mb-2"></i>
                    <p>Tidak ada data</p>
                </td>
            </tr>
        `;
        return;
    }

    let html = '';
    pickups.forEach(pickup => {
        const statusBadge = getStatusBadge(pickup.status);
        const confirmBadge = getConfirmBadge(pickup.confirmation_status);
        const collector = pickup.collector?.name || '-';
        const userName = pickup.resident?.name || '-';
        const area = pickup.area?.name || '-';

        html += `
            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                <td class="px-4 py-3 font-medium">#${pickup.id}</td>
                <td class="px-4 py-3">${userName}</td>
                <td class="px-4 py-3">${area}</td>
                <td class="px-4 py-3">${collector}</td>
                <td class="px-4 py-3">${formatDate(pickup.pickup_date)}</td>
                <td class="px-4 py-3">${statusBadge}</td>
                <td class="px-4 py-3">${confirmBadge}</td>
                <td class="px-4 py-3 font-semibold">Rp ${parseFloat(pickup.total_amount || 0).toLocaleString('id-ID')}</td>
                <td class="px-4 py-3">
                    <button onclick="showDetail(${pickup.id})" class="text-primary hover:text-primary/80">
                        <i class="fas fa-eye"></i>
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

function renderPagination(response) {
    const { current_page, last_page, from, to, total } = response;

    document.getElementById('paginationInfo').textContent = `Menampilkan ${from || 0} - ${to || 0} dari ${total || 0} data`;

    if (last_page <= 1) {
        document.getElementById('paginationLinks').innerHTML = '';
        return;
    }

    let html = '<div class="flex gap-1">';

    // Previous
    if (current_page > 1) {
        html += `<button onclick="loadPickups(${current_page - 1})" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700">‹</button>`;
    }

    // Pages
    for (let i = 1; i <= last_page; i++) {
        if (i === current_page) {
            html += `<button class="px-3 py-1 rounded bg-primary text-white">${i}</button>`;
        } else if (i === 1 || i === last_page || (i >= current_page - 2 && i <= current_page + 2)) {
            html += `<button onclick="loadPickups(${i})" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700">${i}</button>`;
        } else if (i === current_page - 3 || i === current_page + 3) {
            html += `<span class="px-2">...</span>`;
        }
    }

    // Next
    if (current_page < last_page) {
        html += `<button onclick="loadPickups(${current_page + 1})" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700">›</button>`;
    }

    html += '</div>';
    document.getElementById('paginationLinks').innerHTML = html;
}

function showDetail(id) {
    const modal = document.getElementById('detailModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.getElementById('modalContent').innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-3xl text-gray-400"></i></div>';

    fetch(`/admin/pickups/${id}/detail`)
        .then(response => response.json())
        .then(response => {
            const pickup = response.data;
            let html = `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h4 class="font-semibold text-gray-800 dark:text-white mb-3">Informasi Umum</h4>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">ID Pickup:</dt>
                                <dd class="font-medium">#${pickup.id}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Status:</dt>
                                <dd>${getStatusBadge(pickup.status)}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Konfirmasi:</dt>
                                <dd>${getConfirmBadge(pickup.confirmation_status)}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Tanggal:</dt>
                                <dd class="font-medium">${formatDateTime(pickup.pickup_date)}</dd>
                            </div>
                        </dl>
                    </div>

                    <div>
                        <h4 class="font-semibold text-gray-800 dark:text-white mb-3">Informasi User</h4>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">#:</dt>
                                <dd class="font-medium">${pickup.resident?.account_number || '-'}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Nama:</dt>
                                <dd class="font-medium">${pickup.resident?.name || '-'}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Telepon:</dt>
                                <dd class="font-medium">${pickup.resident?.phone || '-'}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Alamat:</dt>
                                <dd class="font-medium">${pickup.resident?.address || '-'}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Area:</dt>
                                <dd class="font-medium">${pickup.area?.name || '-'}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            `;

            // Add collector info if available
            if (pickup.collector && pickup.collector.name !== '-') {
                html += `
                    <div class="mt-6">
                        <h4 class="font-semibold text-gray-800 dark:text-white mb-3">Informasi Collector</h4>
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Nama:</dt>
                                <dd class="font-medium">${pickup.collector.name}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Email:</dt>
                                <dd class="font-medium">${pickup.collector.email || '-'}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Telepon:</dt>
                                <dd class="font-medium">${pickup.collector.phone || '-'}</dd>
                            </div>
                        </dl>
                    </div>
                `;
            }

            if (pickup.photo_url) {
                html += `
                    <div class="mt-6">
                        <h4 class="font-semibold text-gray-800 dark:text-white mb-3">Foto Sampah</h4>
                        <div class="relative">
                            <img src="${pickup.photo_url}" 
                                 alt="Foto Sampah" 
                                 class="rounded-lg max-w-full h-auto shadow-md border border-gray-200 dark:border-gray-700"
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\\'text-center py-8 text-gray-500 bg-gray-50 dark:bg-gray-900 rounded-lg\\'>Foto tidak tersedia</div>';">
                        </div>
                    </div>
                `;
            }

            if (pickup.waste_items && pickup.waste_items.length > 0) {
                html += `
                    <div class="mt-6">
                        <h4 class="font-semibold text-gray-800 dark:text-white mb-3">Detail Sampah</h4>
                        <table class="w-full text-sm">
                            <thead class="border-b">
                                <tr>
                                    <th class="text-left py-2">Jenis</th>
                                    <th class="text-center py-2">Ukuran</th>
                                    <th class="text-center py-2">Jumlah</th>
                                    <th class="text-right py-2">Harga</th>
                                    <th class="text-right py-2">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                `;

                pickup.waste_items.forEach(item => {
                    html += `
                        <tr>
                            <td class="py-2">${item.waste_name || '-'}</td>
                            <td class="text-center py-2">${item.pocket_size || '-'}</td>
                            <td class="text-center py-2">${item.quantity}</td>
                            <td class="text-right py-2">Rp ${parseFloat(item.unit_price || 0).toLocaleString('id-ID')}</td>
                            <td class="text-right py-2 font-semibold">Rp ${parseFloat(item.total_price || 0).toLocaleString('id-ID')}</td>
                        </tr>
                    `;
                });

                html += `
                            </tbody>
                            <tfoot class="border-t-2">
                                <tr>
                                    <td colspan="4" class="text-right py-2 font-semibold">Total:</td>
                                    <td class="text-right py-2 font-bold text-lg">Rp ${parseFloat(pickup.total_amount || 0).toLocaleString('id-ID')}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                `;
            }

            if (pickup.invoice) {
                const invoiceStatusColor = pickup.invoice.status === 'paid' ? 'green' : 'yellow';
                html += `
                    <div class="mt-6 p-4 bg-${invoiceStatusColor}-50 dark:bg-${invoiceStatusColor}-900/20 rounded-lg border border-${invoiceStatusColor}-200 dark:border-${invoiceStatusColor}-800">
                        <h4 class="font-semibold text-gray-800 dark:text-white mb-3">Invoice</h4>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Invoice #:</dt>
                                <dd class="font-medium">${pickup.invoice.invoice_number || '-'}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Status:</dt>
                                <dd class="font-medium capitalize">${pickup.invoice.status || '-'}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Diterbitkan:</dt>
                                <dd class="font-medium">${pickup.invoice.issued_at || '-'}</dd>
                            </div>
                            ${pickup.invoice.paid_at ? `
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Dibayar:</dt>
                                <dd class="font-medium">${pickup.invoice.paid_at}</dd>
                            </div>
                            ` : ''}
                        </dl>
                    </div>
                `;
            }

            // Add notes if available
            if (pickup.resident_note || pickup.collector_notes) {
                html += `<div class="mt-6">`;
                
                if (pickup.resident_note) {
                    html += `
                        <div class="mb-4">
                            <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Catatan Resident</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/50 p-3 rounded-lg">${pickup.resident_note}</p>
                        </div>
                    `;
                }
                
                if (pickup.collector_notes) {
                    html += `
                        <div>
                            <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Catatan Collector</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/50 p-3 rounded-lg">${pickup.collector_notes}</p>
                        </div>
                    `;
                }
                
                html += `</div>`;
            }

            document.getElementById('modalContent').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('modalContent').innerHTML = '<div class="text-center py-8 text-red-500"><p>Gagal memuat detail</p></div>';
        });
}

function getFilterParams() {
    return {
        date: document.getElementById('filterDate').value,
        area_id: document.getElementById('filterArea').value,
        collector_id: document.getElementById('filterCollector').value,
        status: document.getElementById('filterStatus').value,
        search: document.getElementById('filterSearch').value
    };
}

function getStatusBadge(status) {
    const badges = {
        'pending': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-400">Pending</span>',
        'in_progress': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400">In Progress</span>',
        'completed': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400">Completed</span>',
        'skipped': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-400">Skipped</span>'
    };
    return badges[status] || status;
}

function getConfirmBadge(status) {
    const badges = {
        'pending': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-400">Pending</span>',
        'confirmed': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400">Confirmed</span>',
        'rejected': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400">Rejected</span>'
    };
    return badges[status] || status;
}

function formatDate(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}

function formatDateTime(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function debounce(func, wait) {
    let timeout;
    return function() {
        const context = this, args = arguments;
        clearTimeout(timeout);
        timeout = setTimeout(function() {
            func.apply(context, args);
        }, wait);
    };
}
</script>
@endpush
@endsection
