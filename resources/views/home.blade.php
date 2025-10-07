@extends('layouts.master')

@section('content')
    @if (Auth::user()->hasRole('admin'))
        <div class="grid grid-cols-12 gap-4 md:gap-6">
            <div class="col-span-12">
                <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-gradient-to-br from-white via-blue-50/30 to-purple-50/30 p-6 shadow-xl dark:border-gray-800 dark:from-gray-900 dark:via-blue-900/10 dark:to-purple-900/10">
                    <!-- Background Pattern -->
                    <div class="absolute inset-0 pointer-events-none bg-grid-gray-100/25 dark:bg-grid-gray-800/25" style="background-image: radial-gradient(circle at 1px 1px, rgba(156, 163, 175, 0.15) 1px, transparent 0); background-size: 20px 20px;"></div>

                    <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
                        <div class="animate-fadeInUp">
                            <div class="mb-2 flex items-center space-x-2">
                                {{-- <div class="rounded-lg bg-gradient-to-r from-blue-500 to-purple-600 p-2">
                                    <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z"/>
                                    </svg>
                                </div> --}}
                                {{-- <span class="text-sm font-medium text-blue-600 dark:text-blue-400">Smart Environment</span> --}}
                            </div>
                            <h2 class="text-3xl font-bold bg-gradient-to-r from-gray-900 via-blue-800 to-purple-800 bg-clip-text text-transparent dark:from-white dark:via-blue-200 dark:to-purple-200">Dashboard Admin</h2>
                            <p class="mt-1 text-gray-600 dark:text-gray-400">Selamat datang, {{ Auth::user()->name }}! Kelola sistem dengan mudah dan efisien.</p>
                        </div>
                        <div class="flex gap-3 animate-fadeInUp" style="animation-delay: 0.2s;">
                            <a href="{{ route('manage-user.index') }}" class="group inline-flex items-center space-x-2 rounded-xl bg-gradient-to-r from-blue-500 to-blue-600 px-5 py-3 text-white shadow-lg transition-all duration-300 hover:from-blue-600 hover:to-blue-700 hover:scale-105 hover:shadow-xl">
                                <svg class="h-5 w-5 transition-transform group-hover:scale-110" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M8 9a3 3 0 100-6 3 3 0 000 6zM8 11a6 6 0 016 6H2a6 6 0 016-6z"/>
                                </svg>
                                <span class="font-medium">Kelola Pengguna</span>
                            </a>
                            <a href="{{ route('manage-role.index') }}" class="group inline-flex items-center space-x-2 rounded-xl border border-gray-300 bg-white/80 px-5 py-3 text-gray-700 shadow-lg backdrop-blur-sm transition-all duration-300 hover:bg-white hover:scale-105 hover:shadow-xl dark:border-gray-600 dark:bg-gray-800/80 dark:text-gray-300 dark:hover:bg-gray-800">
                                <svg class="h-5 w-5 transition-transform group-hover:scale-110" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"/>
                                </svg>
                                <span class="font-medium">Kelola Role</span>
                            </a>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <!-- Total Users Card -->
                        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-500 via-blue-600 to-blue-700 p-6 shadow-xl transition-all duration-300 hover:scale-105 hover:shadow-2xl">
                            <div class="absolute -right-4 -top-4 h-20 w-20 rounded-full bg-white/10 pointer-events-none"></div>
                            <div class="absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/5 pointer-events-none"></div>
                            <div class="relative flex items-center justify-between">
                                <div>
                                    <span class="text-sm text-blue-100">Total Users</span>
                                    <h4 class="mt-2 text-3xl font-bold text-white" x-data="{ count: 0, target: {{ $stats['users'] ?? 0 }} }"
                                        x-init="$nextTick(() => { let start = 0; const increment = target / 50; const timer = setInterval(() => { start += increment; if (start >= target) { count = target; clearInterval(timer); } else { count = Math.floor(start); } }, 20); })">
                                        <span x-text="count"></span>
                                    </h4>
                                </div>
                                <div class="rounded-full bg-white/20 p-3">
                                    <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Total Roles Card -->
                        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-500 via-emerald-600 to-emerald-700 p-6 shadow-xl transition-all duration-300 hover:scale-105 hover:shadow-2xl">
                            <div class="absolute -right-4 -top-4 h-20 w-20 rounded-full bg-white/10 pointer-events-none"></div>
                            <div class="absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/5 pointer-events-none"></div>
                            <div class="relative flex items-center justify-between">
                                <div>
                                    <span class="text-sm text-emerald-100">Total Roles</span>
                                    <h4 class="mt-2 text-3xl font-bold text-white" x-data="{ count: 0, target: {{ $stats['roles'] ?? 0 }} }"
                                        x-init="$nextTick(() => { let start = 0; const increment = target / 50; const timer = setInterval(() => { start += increment; if (start >= target) { count = target; clearInterval(timer); } else { count = Math.floor(start); } }, 20); })">
                                        <span x-text="count"></span>
                                    </h4>
                                </div>
                                <div class="rounded-full bg-white/20 p-3">
                                    <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Total Menus Card -->
                        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-purple-500 via-purple-600 to-purple-700 p-6 shadow-xl transition-all duration-300 hover:scale-105 hover:shadow-2xl">
                            <div class="absolute -right-4 -top-4 h-20 w-20 rounded-full bg-white/10 pointer-events-none"></div>
                            <div class="absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/5 pointer-events-none"></div>
                            <div class="relative flex items-center justify-between">
                                <div>
                                    <span class="text-sm text-purple-100">Total Menus</span>
                                    <h4 class="mt-2 text-3xl font-bold text-white" x-data="{ count: 0, target: {{ $stats['menus'] ?? 0 }} }"
                                        x-init="$nextTick(() => { let start = 0; const increment = target / 50; const timer = setInterval(() => { start += increment; if (start >= target) { count = target; clearInterval(timer); } else { count = Math.floor(start); } }, 20); })">
                                        <span x-text="count"></span>
                                    </h4>
                                </div>
                                <div class="rounded-full bg-white/20 p-3">
                                    <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M4 6h16v2H4zm0 5h16v2H4zm0 5h16v2H4z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Total Permissions Card -->
                        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 via-amber-600 to-amber-700 p-6 shadow-xl transition-all duration-300 hover:scale-105 hover:shadow-2xl">
                            <div class="absolute -right-4 -top-4 h-20 w-20 rounded-full bg-white/10 pointer-events-none"></div>
                            <div class="absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/5 pointer-events-none"></div>
                            <div class="relative flex items-center justify-between">
                                <div>
                                    <span class="text-sm text-amber-100">Total Permissions</span>
                                    <h4 class="mt-2 text-3xl font-bold text-white" x-data="{ count: 0, target: {{ $stats['permissions'] ?? 0 }} }"
                                        x-init="$nextTick(() => { let start = 0; const increment = target / 50; const timer = setInterval(() => { start += increment; if (start >= target) { count = target; clearInterval(timer); } else { count = Math.floor(start); } }, 20); })">
                                        <span x-text="count"></span>
                                    </h4>
                                </div>
                                <div class="rounded-full bg-white/20 p-3">
                                    <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Chart Section -->
                    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <!-- Role Distribution Chart -->
                        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-lg dark:border-gray-800 dark:bg-white/[0.03]">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">Distribusi Role</h3>
                            <div class="relative h-48" x-data="roleChart(@js($recentRoles->pluck('name')->toArray()))" x-init="init()">
                                <canvas x-ref="canvas" class="h-full w-full"></canvas>
                                <div x-show="!roles.length" class="absolute inset-0 flex items-center justify-center">
                                    <p class="text-sm text-gray-500">Tidak ada data role</p>
                                </div>
                            </div>
                        </div>

                        <!-- System Activity -->
                        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-lg dark:border-gray-800 dark:bg-white/[0.03]">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">Aktivitas Sistem</h3>
                            <div class="space-y-4">
                                <div class="flex items-center justify-between rounded-lg bg-blue-50 p-3 dark:bg-blue-900/20">
                                    <div class="flex items-center space-x-3">
                                        <div class="rounded-full bg-blue-500 p-2">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M8 9a3 3 0 100-6 3 3 0 000 6zM8 11a6 6 0 016 6H2a6 6 0 016-6z"/>
                                            </svg>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Pengguna Aktif</span>
                                    </div>
                                    <span class="text-lg font-bold text-blue-600 dark:text-blue-400">{{ $stats['users'] ?? 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between rounded-lg bg-green-50 p-3 dark:bg-green-900/20">
                                    <div class="flex items-center space-x-3">
                                        <div class="rounded-full bg-green-500 p-2">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                            </svg>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Menu Tersedia</span>
                                    </div>
                                    <span class="text-lg font-bold text-green-600 dark:text-green-400">{{ $stats['menus'] ?? 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between rounded-lg bg-purple-50 p-3 dark:bg-purple-900/20">
                                    <div class="flex items-center space-x-3">
                                        <div class="rounded-full bg-purple-500 p-2">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2z"/>
                                            </svg>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Total Perizinan</span>
                                    </div>
                                    <span class="text-lg font-bold text-purple-600 dark:text-purple-400">{{ $stats['permissions'] ?? 0 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Data Tables Section -->
                    <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-3">
                    <div class="xl:col-span-2 relative z-10 rounded-2xl border border-gray-200 bg-white p-6 shadow-lg dark:border-gray-800 dark:bg-white/[0.03]"
                             x-data="userTable(@js($recentUsers->map(fn($u)=>['name'=>$u->name,'email'=>$u->email,'role'=>$u->getRoleNames()->implode(', ') ?: '-'])))" x-cloak>
                            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pengguna Terbaru</h3>
                                <div class="flex w-full items-center gap-2 sm:w-auto">
                                    <div class="relative flex-1 sm:w-64">
                                        <input type="text" x-model.debounce.200ms="q" placeholder="Cari nama/email/role..."
                                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                                        <svg class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.9 14.32a8 8 0 1 1 1.414-1.414l3.387 3.387-1.414 1.414-3.387-3.387ZM14 8a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" clip-rule="evenodd"/></svg>
                                    </div>
                                    <select x-model.number="perPage" class="rounded-lg border border-gray-200 bg-white px-2 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                    </select>
                                    <a href="{{ route('manage-user.index') }}" class="hidden text-sm text-primary hover:text-primary/80 transition-colors sm:inline">Lihat Semua</a>
                                </div>
                            </div>

                            <div class="w-full overflow-x-auto">
                                <table class="min-w-full">
                                    <thead>
                                        <tr class="border-y border-gray-100 bg-gray-50/50 dark:border-gray-800 dark:bg-gray-800/50">
                                            <th class="py-4 px-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400 cursor-pointer select-none" @click="setSort('name')">
                                                <div class="inline-flex items-center gap-2 hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                                                    Pengguna
                                                    <svg x-show="sortKey==='name' && sortAsc" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path d="M10 6l-5 6h10l-5-6z"/></svg>
                                                    <svg x-show="sortKey==='name' && !sortAsc" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path d="M10 14l5-6H5l5 6z"/></svg>
                                                </div>
                                            </th>
                                            <th class="py-4 px-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400 cursor-pointer select-none" @click="setSort('role')">
                                                <div class="inline-flex items-center gap-2 hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                                                    Role
                                                    <svg x-show="sortKey==='role' && sortAsc" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path d="M10 6l-5 6h10l-5-6z"/></svg>
                                                    <svg x-show="sortKey==='role' && !sortAsc" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path d="M10 14l5-6H5l5 6z"/></svg>
                                                </div>
                                            </th>
                                            <th class="py-4 px-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                                Status
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        <template x-for="u in paged" :key="u.email">
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors duration-150">
                                                <td class="py-4 px-2">
                                                    <div class="flex items-center space-x-3">
                                                        <div class="h-10 w-10 flex-shrink-0">
                                                            <div class="h-10 w-10 rounded-full bg-gradient-to-br from-blue-400 to-purple-500 flex items-center justify-center text-white font-semibold text-sm" x-text="u.name.charAt(0).toUpperCase()"></div>
                                                        </div>
                                                        <div class="min-w-0 flex-1">
                                                            <p class="text-sm font-medium text-gray-900 dark:text-white" x-text="u.name"></p>
                                                            <p class="text-sm text-gray-500 dark:text-gray-400 truncate" x-text="u.email"></p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-4 px-2">
                                                    <span x-show="u.role" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                                          :class="{
                                                              'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300': u.role === 'admin',
                                                              'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300': u.role === 'user',
                                                              'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300': u.role === 'manager',
                                                              'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300': !['admin', 'user', 'manager'].includes(u.role)
                                                          }"
                                                          x-text="u.role">
                                                    </span>
                                                    <span x-show="!u.role" class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                                        Tidak ada role
                                                    </span>
                                                </td>
                                                <td class="py-4 px-2">
                                                    <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300">
                                                        <svg class="mr-1.5 h-2 w-2 fill-current" viewBox="0 0 8 8">
                                                            <circle cx="4" cy="4" r="3"/>
                                                        </svg>
                                                        Aktif
                                                    </span>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="paged.length === 0">
                                            <td colspan="3" class="py-12 text-center">
                                                <div class="flex flex-col items-center">
                                                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                        <path d="M34 40h10v-4a6 6 0 00-10.712-3.714M34 40H14m20 0v-4a9.971 9.971 0 00-.712-3.714M14 40H4v-4a6 6 0 0110.713-3.714M14 40v-4c0-1.313.253-2.566.713-3.714m0 0A10.003 10.003 0 0124 26c4.21 0 7.813 2.602 9.288 6.286" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Tidak ada pengguna ditemukan</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-4 flex flex-col items-center justify-between gap-3 sm:flex-row">
                                <div class="text-xs text-gray-500">Menampilkan <span x-text="start + 1"></span>–<span x-text="end"></span> dari <span x-text="total"></span> pengguna</div>
                                <div class="flex items-center gap-2">
                                    <button class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-gray-700 disabled:opacity-50 dark:border-gray-700 dark:text-gray-300" @click="prev()" :disabled="page===1">Sebelumnya</button>
                                    <span class="text-sm text-gray-600 dark:text-gray-400">Hal. <span x-text="page"></span>/<span x-text="totalPages"></span></span>
                                    <button class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-gray-700 disabled:opacity-50 dark:border-gray-700 dark:text-gray-300" @click="next()" :disabled="page===totalPages">Berikutnya</button>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-6 relative z-10">
                            <!-- Quick Actions -->
                            <div class="rounded-2xl relative z-10 border border-gray-200 bg-white p-6 shadow-lg dark:border-gray-800 dark:bg-white/[0.03]">
                                <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">Quick Actions</h3>
                                <div class="space-y-3">
                                    @can('create_user')
                                    <a href="{{ route('manage-user.create') }}" class="flex items-center rounded-lg border border-dashed border-blue-300 bg-blue-50 p-3 transition-all hover:border-blue-400 hover:bg-blue-100 dark:border-blue-800 dark:bg-blue-900/20 dark:hover:bg-blue-900/30">
                                        <div class="rounded-full bg-blue-500 p-2 mr-3">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M8 9a3 3 0 100-6 3 3 0 000 6zM8 11a6 6 0 016 6H2a6 6 0 016-6z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-blue-800 dark:text-blue-300">Tambah Pengguna</p>
                                            <p class="text-xs text-blue-600 dark:text-blue-400">Buat akun pengguna baru</p>
                                        </div>
                                    </a>
                                    @endcan

                                    @can('create_role')
                                    <a href="{{ route('manage-role.create') }}" class="flex items-center rounded-lg border border-dashed border-green-300 bg-green-50 p-3 transition-all hover:border-green-400 hover:bg-green-100 dark:border-green-800 dark:bg-green-900/20 dark:hover:bg-green-900/30">
                                        <div class="rounded-full bg-green-500 p-2 mr-3">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-green-800 dark:text-green-300">Buat Role</p>
                                            <p class="text-xs text-green-600 dark:text-green-400">Definisikan role baru</p>
                                        </div>
                                    </a>
                                    @endcan

                                    @can('create_menu')
                                    <a href="{{ route('manage-menu.create') }}" class="flex items-center rounded-lg border border-dashed border-purple-300 bg-purple-50 p-3 transition-all hover:border-purple-400 hover:bg-purple-100 dark:border-purple-800 dark:bg-purple-900/20 dark:hover:bg-purple-900/30">
                                        <div class="rounded-full bg-purple-500 p-2 mr-3">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-purple-800 dark:text-purple-300">Tambah Menu</p>
                                            <p class="text-xs text-purple-600 dark:text-purple-400">Buat menu navigasi</p>
                                        </div>
                                    </a>
                                    @endcan

                                    {{-- Show view actions if user doesn't have create permissions --}}
                                    @cannot('create_user')
                                    @can('read_user')
                                    <a href="{{ route('manage-user.index') }}" class="flex items-center rounded-lg border border-dashed border-blue-300 bg-blue-50 p-3 transition-all hover:border-blue-400 hover:bg-blue-100 dark:border-blue-800 dark:bg-blue-900/20 dark:hover:bg-blue-900/30">
                                        <div class="rounded-full bg-blue-500 p-2 mr-3">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M8 9a3 3 0 100-6 3 3 0 000 6zM8 11a6 6 0 016 6H2a6 6 0 016-6z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-blue-800 dark:text-blue-300">Lihat Pengguna</p>
                                            <p class="text-xs text-blue-600 dark:text-blue-400">Kelola data pengguna</p>
                                        </div>
                                    </a>
                                    @endcan
                                    @endcannot

                                    @cannot('create_role')
                                    @can('read_role')
                                    <a href="{{ route('manage-role.index') }}" class="flex items-center rounded-lg border border-dashed border-green-300 bg-green-50 p-3 transition-all hover:border-green-400 hover:bg-green-100 dark:border-green-800 dark:bg-green-900/20 dark:hover:bg-green-900/30">
                                        <div class="rounded-full bg-green-500 p-2 mr-3">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-green-800 dark:text-green-300">Lihat Role</p>
                                            <p class="text-xs text-green-600 dark:text-green-400">Kelola hak akses role</p>
                                        </div>
                                    </a>
                                    @endcan
                                    @endcannot

                                    @cannot('create_menu')
                                    @can('read_menu')
                                    <a href="{{ route('manage-menu.index') }}" class="flex items-center rounded-lg border border-dashed border-purple-300 bg-purple-50 p-3 transition-all hover:border-purple-400 hover:bg-purple-100 dark:border-purple-800 dark:bg-purple-900/20 dark:hover:bg-purple-900/30">
                                        <div class="rounded-full bg-purple-500 p-2 mr-3">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-purple-800 dark:text-purple-300">Lihat Menu</p>
                                            <p class="text-xs text-purple-600 dark:text-purple-400">Kelola menu navigasi</p>
                                        </div>
                                    </a>
                                    @endcan
                                    @endcannot
                                </div>
                            </div>

                            <!-- Recent Roles -->
                            <div class="rounded-2xl relative z-10 border border-gray-200 bg-white p-6 shadow-lg dark:border-gray-800 dark:bg-white/[0.03]">
                                <div class="mb-4 flex items-center justify-between">
                                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Role Terbaru</h3>
                                    <a href="{{ route('manage-role.index') }}" class="text-sm text-primary hover:text-primary/80 transition-colors">Lihat Semua</a>
                                </div>
                                <div class="space-y-3">
                                    @forelse($recentRoles as $r)
                                    <div class="flex items-center justify-between rounded-lg bg-gray-50 p-3 dark:bg-gray-800/50">
                                        <div class="flex items-center space-x-3">
                                            <div class="rounded-full bg-gradient-to-r from-indigo-400 to-purple-500 p-2">
                                                <svg class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </div>
                                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $r->name }}</span>
                                        </div>
                                        <span class="text-xs text-gray-500">Role</span>
                                    </div>
                                    @empty
                                    <div class="rounded-lg bg-gray-50 p-4 text-center dark:bg-gray-800/50">
                                        <svg class="mx-auto h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                        </svg>
                                        <p class="mt-1 text-sm text-gray-500">Belum ada role</p>
                                    </div>
                                    @endforelse
                                </div>
                            </div>

                            <!-- Recent Menus -->
                            <div class="rounded-2xl relative z-10 border border-gray-200 bg-white p-6 shadow-lg dark:border-gray-800 dark:bg-white/[0.03]">
                                <div class="mb-4 flex items-center justify-between">
                                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Menu Terbaru</h3>
                                    <a href="{{ route('manage-menu.index') }}" class="text-sm text-primary hover:text-primary/80 transition-colors">Lihat Semua</a>
                                </div>
                                <div class="space-y-3">
                                    @forelse($recentMenus as $m)
                                    <div class="flex items-center justify-between rounded-lg bg-gray-50 p-3 dark:bg-gray-800/50">
                                        <div class="flex items-center space-x-3">
                                            <div class="rounded-full bg-gradient-to-r from-green-400 to-blue-500 p-2">
                                                <svg class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z"/>
                                                </svg>
                                            </div>
                                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $m->nama_menu ?? ('Menu #' . $m->id) }}</span>
                                        </div>
                                        <span class="rounded-full bg-gray-200 px-2 py-1 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                            {{ $m->parent?->nama_menu ? 'Submenu' : 'Menu' }}
                                        </span>
                                    </div>
                                    @empty
                                    <div class="rounded-lg bg-gray-50 p-4 text-center dark:bg-gray-800/50">
                                        <svg class="mx-auto h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                                        </svg>
                                        <p class="mt-1 text-sm text-gray-500">Belum ada menu</p>
                                    </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('body:end')
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // User Table Alpine Component
    window.userTable = function(rows = []) {
        return {
            rows,
            q: '',
            sortKey: 'name',
            sortAsc: true,
            page: 1,
            perPage: 5,
            get filtered() {
                const q = this.q.toLowerCase().trim();
                if (!q) return this.rows;
                return this.rows.filter(u => [u.name, u.email, u.role].some(v => (v || '').toLowerCase().includes(q)));
            },
            get sorted() {
                return [...this.filtered].sort((a, b) => {
                    const ka = (a[this.sortKey] || '').toString().toLowerCase();
                    const kb = (b[this.sortKey] || '').toString().toLowerCase();
                    if (ka < kb) return this.sortAsc ? -1 : 1;
                    if (ka > kb) return this.sortAsc ? 1 : -1;
                    return 0;
                });
            },
            get total() { return this.sorted.length; },
            get totalPages() { return Math.max(1, Math.ceil(this.total / this.perPage)); },
            get start() { return (this.page - 1) * this.perPage; },
            get end() { return Math.min(this.start + this.perPage, this.total); },
            get paged() { return this.sorted.slice(this.start, this.start + this.perPage); },
            setSort(key) {
                if (this.sortKey === key) {
                    this.sortAsc = !this.sortAsc;
                } else {
                    this.sortKey = key; this.sortAsc = true;
                }
                this.page = 1;
            },
            prev() { if (this.page > 1) this.page--; },
            next() { if (this.page < this.totalPages) this.page++; },
            reset() { this.q = ''; this.perPage = 5; this.page = 1; this.sortKey = 'name'; this.sortAsc = true; }
        }
    }

    // Role Chart Alpine Component
    window.roleChart = function(roles = []) {
        return {
            roles,
            chart: null,
            init() {
                this.$nextTick(() => {
                    if (this.roles.length > 0) {
                        this.createChart();
                    }
                });
            },
            createChart() {
                // Destroy existing chart if it exists
                if (this.chart) {
                    this.chart.destroy();
                    this.chart = null;
                }

                // Check if canvas exists
                if (!this.$refs.canvas) {
                    console.error('Canvas element not found');
                    return;
                }

                const ctx = this.$refs.canvas.getContext('2d');

                // Count role occurrences
                const roleCounts = this.roles.reduce((acc, role) => {
                    acc[role] = (acc[role] || 0) + 1;
                    return acc;
                }, {});

                const labels = Object.keys(roleCounts);
                const data = Object.values(roleCounts);

                // Generate colors
                const colors = [
                    'rgba(99, 102, 241, 0.8)',   // Indigo
                    'rgba(16, 185, 129, 0.8)',   // Emerald
                    'rgba(245, 158, 11, 0.8)',   // Amber
                    'rgba(239, 68, 68, 0.8)',    // Red
                    'rgba(139, 92, 246, 0.8)',   // Violet
                    'rgba(6, 182, 212, 0.8)',    // Cyan
                ];

                this.chart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: data,
                            backgroundColor: colors.slice(0, labels.length),
                            borderColor: colors.slice(0, labels.length).map(color => color.replace('0.8', '1')),
                            borderWidth: 2,
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    font: {
                                        size: 12
                                    },
                                    color: document.documentElement.classList.contains('dark') ? '#e5e7eb' : '#374151'
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleColor: '#ffffff',
                                bodyColor: '#ffffff',
                                borderColor: 'rgba(255, 255, 255, 0.1)',
                                borderWidth: 1,
                                cornerRadius: 8,
                                callbacks: {
                                    label: function(context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = Math.round((context.parsed / total) * 100);
                                        return `${context.label}: ${context.parsed} (${percentage}%)`;
                                    }
                                }
                            }
                        },
                        animation: {
                            animateRotate: true,
                            animateScale: true,
                            duration: 1000,
                            easing: 'easeInOutQuart'
                        }
                    }
                });
            },
            destroy() {
                // Clean up chart when Alpine component is destroyed
                if (this.chart) {
                    this.chart.destroy();
                    this.chart = null;
                }
            }
        }
    }

    // Add smooth scrolling and page transition effects
    document.addEventListener('DOMContentLoaded', function() {
        // Add loading animation to cards
        const cards = document.querySelectorAll('.group');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setTimeout(() => {
                card.style.transition = 'all 0.6s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // Add hover effect to interactive elements
        const interactiveElements = document.querySelectorAll('a, button');
        interactiveElements.forEach(element => {
            element.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-1px)';
            });
            element.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    });

    // Add smooth transitions for dark mode
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                const isDark = document.documentElement.classList.contains('dark');
                // Update chart colors if chart exists
                if (window.roleChart && window.roleChart.chart) {
                    const textColor = isDark ? '#e5e7eb' : '#374151';
                    window.roleChart.chart.options.plugins.legend.labels.color = textColor;
                    window.roleChart.chart.update();
                }
            }
        });
    });

    observer.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class']
    });
</script>

<style>
    /* Custom animations */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: .7;
        }
    }

    .animate-fadeInUp {
        animation: fadeInUp 0.6s ease-out;
    }

    .animate-pulse-slow {
        animation: pulse 3s ease-in-out infinite;
    }

    /* Smooth transitions for all elements */
    * {
        transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        transition-duration: 150ms;
    }

    /* Custom scrollbar */
    ::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }

    ::-webkit-scrollbar-track {
        background: transparent;
    }

    ::-webkit-scrollbar-thumb {
        background: rgba(156, 163, 175, 0.5);
        border-radius: 3px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: rgba(156, 163, 175, 0.8);
    }

    .dark ::-webkit-scrollbar-thumb {
        background: rgba(75, 85, 99, 0.5);
    }

    .dark ::-webkit-scrollbar-thumb:hover {
        background: rgba(75, 85, 99, 0.8);
    }
</style>
@endpush
