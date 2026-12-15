@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    {{-- Header Dashboard --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Halo, Admin!</h1>
            <p class="text-sm sm:text-base text-slate-500 mt-1.5">Pantau operasional, transaksi, dan performa ARTIV hari ini.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="inline-flex items-center">
                <label class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition cursor-pointer">
                    <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="17" rx="2" />
                        <path stroke-linecap="round" d="M8 2v4M16 2v4M3 9h18" />
                    </svg>
                    <input type="date"
                           name="tanggal"
                           value="{{ ($selectedDate ?? now())->format('Y-m-d') }}"
                           onchange="this.form.submit()"
                           aria-label="Pilih tanggal dashboard"
                           class="border-0 bg-transparent p-0 text-sm font-medium text-slate-700 focus:ring-0 cursor-pointer">
                </label>
            </form>
            <a href="{{ route('admin.laporan') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-[#6D28D9] bg-white text-sm font-semibold text-[#6D28D9] hover:bg-[#6D28D9] hover:text-white transition">
                Lihat Laporan
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                </svg>
            </a>
        </div>
    </div>

    <div x-data="{ exportModal: false, exportFormat: 'xlsx' }">

        {{-- 6 Card Statistik Top Bar (Clickable & Redirect ke Monitoring) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">

            {{-- Card 1: Butuh Verifikasi → tab verifikasi pembayaran --}}
            <a href="{{ route('admin.monitoring', ['tab' => 'pembayaran']) }}"
                class="group block bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:shadow-lg hover:border-red-200 hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400/40">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-medium text-slate-500">Butuh Verifikasi</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-red-50 text-red-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </span>
                </div>
                <h3 class="text-3xl font-extrabold text-slate-900 mt-3">{{ number_format($stats['pending_payments'] ?? 0) }}
                </h3>
                <p class="text-[11px] text-slate-400 font-medium mt-1">Bukti transfer baru</p>
                <div class="mt-3">
                    <span
                        class="inline-flex w-full items-center justify-center gap-1 px-2 py-1.5 rounded-lg bg-red-50 text-red-700 text-[10px] font-bold group-hover:bg-red-100 transition">
                        Verifikasi
                        <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none"
                            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </span>
                </div>
            </a>

            {{-- Card 2: Sudah Dibayar → tab verifikasi pembayaran, subtab berhasil --}}
            <a href="{{ route('admin.monitoring', ['tab' => 'pembayaran', 'subtab' => 'berhasil']) }}"
                class="group block bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:shadow-lg hover:border-emerald-200 hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400/40">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-medium text-slate-500">Sudah Dibayar</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <h3 class="text-3xl font-extrabold text-slate-900 mt-3">
                    {{ number_format($stats['paid_orders_monthly'] ?? 0) }}</h3>
                <p class="text-[11px] text-slate-400 font-medium mt-1">Lunas bulan ini</p>
                <div class="mt-3">
                    <span
                        class="inline-flex w-full items-center justify-center gap-1 px-2 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-bold group-hover:bg-emerald-100 transition">
                        Lihat
                        <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none"
                            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </span>
                </div>
            </a>

            {{-- Card 3: Menunggu Bayar → tab pekerjaan, status pending (terbaru) --}}
            <a href="{{ route('admin.monitoring', ['tab' => 'pekerjaan', 'status_order' => 'pending_unpaid', 'sort' => 'terbaru']) }}"
                class="group block bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:shadow-lg hover:border-amber-200 hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400/40">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-medium text-slate-500">Menunggu Bayar</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <h3 class="text-3xl font-extrabold text-slate-900 mt-3">{{ number_format($stats['unpaid_active'] ?? 0) }}
                </h3>
                <p class="text-[11px] text-slate-400 font-medium mt-1">&lt; 24 jam</p>
                <div class="mt-3">
                    <span
                        class="inline-flex w-full items-center justify-center gap-1 px-2 py-1.5 rounded-lg bg-amber-50 text-amber-700 text-[10px] font-bold group-hover:bg-amber-100 transition">
                        Lihat
                        <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none"
                            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </span>
                </div>
            </a>

            {{-- Card 4: Pesanan Selesai → tab pekerjaan, status completed --}}
            <a href="{{ route('admin.monitoring', ['tab' => 'pekerjaan', 'status_order' => 'completed']) }}"
                class="group block bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:shadow-lg hover:border-emerald-200 hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400/40">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-medium text-slate-500">Pesanan Selesai</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <h3 class="text-3xl font-extrabold text-slate-900 mt-3">
                    {{ number_format($stats['completed_orders_monthly'] ?? 0) }}</h3>
                <p class="text-[11px] text-slate-400 font-medium mt-1">Bulan ini</p>
                <div class="mt-3">
                    <span
                        class="inline-flex w-full items-center justify-center gap-1 px-2 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-bold group-hover:bg-emerald-100 transition">
                        Lihat
                        <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none"
                            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </span>
                </div>
            </a>
            
            {{-- Card 5: Cari Desainer → tab pekerjaan, status waiting_designer --}}
            <a href="{{ route('admin.monitoring', ['tab' => 'pekerjaan', 'status_order' => 'waiting_designer']) }}"
                class="group block bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:shadow-lg hover:border-violet-200 hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-400/40">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-medium text-slate-500">Cari Desainer</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-violet-50 text-violet-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                </div>
                <h3 class="text-3xl font-extrabold text-slate-900 mt-3">
                    {{ number_format($stats['waiting_designer_orders'] ?? 0) }}</h3>
                <p class="text-[11px] text-slate-400 font-medium mt-1">Menunggu designer</p>
                <div class="mt-3">
                    <span
                        class="inline-flex w-full items-center justify-center gap-1 px-2 py-1.5 rounded-lg bg-violet-50 text-violet-700 text-[10px] font-bold group-hover:bg-violet-100 transition">
                        Lihat
                        <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none"
                            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </span>
                </div>
            </a>

            {{-- Card 6: Sedang Dikerjakan → tab pekerjaan, status in_progress --}}
            <a href="{{ route('admin.monitoring', ['tab' => 'pekerjaan', 'status_order' => 'in_progress']) }}"
                class="group block bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:shadow-lg hover:border-blue-200 hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400/40">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-medium text-slate-500">Sedang Dikerjakan</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-blue-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </span>
                </div>
                <h3 class="text-3xl font-extrabold text-slate-900 mt-3">
                    {{ number_format($stats['in_progress_orders'] ?? 0) }}</h3>
                <p class="text-[11px] text-slate-400 font-medium mt-1">Proses/Revisi</p>
                <div class="mt-3">
                    <span
                        class="inline-flex w-full items-center justify-center gap-1 px-2 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-[10px] font-bold group-hover:bg-blue-100 transition">
                        Pantau
                        <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none"
                            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </span>
                </div>
            </a>

        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <div
                class="lg:col-span-2 bg-white p-4 sm:p-5 rounded-2xl border border-slate-100 shadow-sm flex flex-col justify-between h-full min-w-0">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 mb-2">Statistik Pendapatan Harian</h2>
                </div>
                <div id="chart-statistik" class="w-full flex-1 flex flex-col justify-end min-w-0"></div>
            </div>

            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-100 shadow-sm flex flex-col justify-between min-w-0">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                        <h3 class="text-sm font-bold text-slate-900">{{ now()->translatedFormat('F Y') }}</h3>
                        <a href="{{ route('admin.laporan') }}"
                            class="text-xs font-semibold text-purple-600 hover:text-purple-700 flex items-center gap-1 transition">
                            Lihat Semua
                        </a>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <p class="text-[11px] font-medium text-slate-500 mb-1">Total omset</p>
                            <h4 class="text-xl sm:text-2xl font-extrabold text-slate-900 break-words">Rp
                                {{ number_format($stats['monthly_revenue'] ?? 0, 0, ',', '.') }}</h4>
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <p class="text-[11px] font-medium text-slate-500 mb-1">Order Selesai</p>
                            <div class="flex items-baseline gap-1.5">
                                <h4 class="text-2xl font-extrabold text-slate-900">
                                    {{ number_format($stats['completed_orders_monthly'] ?? 0) }}</h4>
                                <span class="text-xs font-semibold text-slate-500">Pesanan</span>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <p class="text-[11px] font-medium text-slate-500">Rata-rata ulasan</p>
                            <div class="flex items-center gap-1 mt-1">
                                <h4 class="text-2xl font-extrabold text-slate-900">
                                    {{ $stats['designer_avg_rating'] ?? '0.0' }}</h4>
                                <svg class="w-5 h-5 text-amber-400 fill-current shrink-0 mb-0.5" viewBox="0 0 20 20"
                                    fill="currentColor">
                                    <path
                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-4 relative" x-data="{ dropdownOpen: false }">
                            <button type="button" @click="dropdownOpen = !dropdownOpen"
                                class="w-full py-2.5 px-4 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl transition shadow-sm flex items-center justify-between">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    Ekspor Laporan
                                </span>
                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                                    :class="dropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="dropdownOpen" x-cloak @click.away="dropdownOpen = false"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="transform opacity-0 scale-95"
                                x-transition:enter-end="transform opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="transform opacity-100 scale-100"
                                x-transition:leave-end="transform opacity-0 scale-95"
                                class="absolute right-0 left-0 top-full mt-2 z-30 bg-white rounded-2xl border border-slate-100 shadow-xl p-1.5 space-y-1">
                                <button type="button"
                                    @click="exportFormat = 'xlsx'; exportModal = true; dropdownOpen = false"
                                    class="w-full text-left px-3 py-2 text-xs font-medium text-slate-700 hover:bg-purple-50 hover:text-purple-700 rounded-xl transition flex items-center gap-2.5">
                                    <div class="font-bold text-slate-900">Excel (.xlsx)</div>
                                </button>
                                <button type="button"
                                    @click="exportFormat = 'pdf'; exportModal = true; dropdownOpen = false"
                                    class="w-full text-left px-3 py-2 text-xs font-medium text-slate-700 hover:bg-purple-50 hover:text-purple-700 rounded-xl transition flex items-center gap-2.5">
                                    <div class="font-bold text-slate-900">PDF (.pdf)</div>
                                </button>
                                <button type="button"
                                    @click="exportFormat = 'csv'; exportModal = true; dropdownOpen = false"
                                    class="w-full text-left px-3 py-2 text-xs font-medium text-slate-700 hover:bg-purple-50 hover:text-purple-700 rounded-xl transition flex items-center gap-2.5">
                                    <div class="font-bold text-slate-900">CSV (.csv)</div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="w-full bg-white p-4 sm:p-5 rounded-2xl border border-slate-100 shadow-sm mb-6 min-w-0">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Jumlah Order Terjual per Kategori Jasa</h2>
                </div>
            </div>
            <div id="chart-kategori" class="w-full min-h-[280px]"></div>
        </div>

        <div
            class="w-full bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col justify-between">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between gap-2 flex-wrap">
                <h2 class="text-sm font-bold text-slate-900">Ringkasan Order & Transaksi Terbaru</h2>
                <a href="{{ route('admin.monitoring') }}"
                    class="text-xs font-semibold text-purple-600 hover:text-purple-700">Lihat Semua</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm text-slate-600 border-separate border-spacing-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="sticky left-0 z-20 bg-slate-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-slate-200 px-4 sm:px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-[135px] max-w-[135px] sm:w-auto sm:max-w-none">
                                Kode Order</th>
                            <th class="border-b border-slate-200 px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                Customer & Layanan</th>
                            <th class="border-b border-slate-200 px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                Nominal</th>
                            <th
                                class="border-b border-slate-200 px-5 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                Status</th>
                            <th
                                class="border-b border-slate-200 px-5 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr class="group hover:bg-slate-50 transition">
                                <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-slate-100 px-4 sm:px-5 py-4 font-bold text-slate-900 w-[135px] max-w-[135px] sm:w-auto sm:max-w-none break-words">#{{ $order->order_code }}</td>
                                <td class="border-b border-slate-100 px-5 py-4">
                                    <div class="font-medium text-slate-900">{{ $order->product->name ?? 'Jasa Kreatif' }}
                                    </div>
                                    <div class="text-xs text-slate-400">{{ $order->customer->full_name ?? '-' }}</div>
                                </td>
                                <td class="border-b border-slate-100 px-5 py-4 font-bold text-slate-900">Rp
                                    {{ number_format($order->total_price, 0, ',', '.') }}</td>
                                <td class="border-b border-slate-100 px-5 py-4 text-center">
                                    @php
                                        $statusColor = match ($order->status) {
                                            'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            'waiting_designer' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'in_progress',
                                            'revision_needed'
                                                => 'bg-violet-50 text-violet-700 border-violet-200',
                                            'deliverable_sent' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'cancelled', 'refunded' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            default => 'bg-slate-50 text-slate-700 border-slate-200',
                                        };
                                    @endphp
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border {{ $statusColor }} capitalize">
                                        {{ str_replace('_', ' ', $order->status) }}
                                    </span>
                                </td>
                                <td class="border-b border-slate-100 px-5 py-4 text-center">
                                    <a href="{{ route('admin.monitoring') }}"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-[#6D28D9] hover:text-[#6D28D9] hover:shadow-sm">
                                        Lihat Detail
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M5 12h14M13 6l6 6-6 6" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-8 text-sm text-slate-400">Belum ada transaksi
                                    terbaru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 bg-slate-50/50 border-t border-slate-100 text-right">
                <span class="text-[11px] text-slate-400">Menampilkan 5 transaksi terakhir</span>
            </div>
        </div>

        <div x-show="exportModal" x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-3xl max-w-md w-full p-4 sm:p-6 shadow-2xl relative max-h-[90dvh] overflow-y-auto" @click.away="exportModal = false">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 mb-4">
                    <h3 class="text-base font-bold text-gray-900">Ekspor Laporan Transaksi</h3>
                    <button @click="exportModal = false" class="w-10 h-10 sm:w-auto sm:h-auto flex items-center justify-center rounded-full text-gray-400 hover:text-gray-600">&times;</button>
                </div>

                <form action="{{ route('admin.laporan.export') }}" method="POST"
                    @submit.prevent="
                        exportModal = false;
                        $dispatch('toast', { message: 'Menyiapkan file', type: 'info' });
                        try {
                            const response = await fetch($el.action, { method: 'POST', body: new FormData($el) });
                            if (!response.ok) throw new Error();
                            const blob = await response.blob();
                            const url = window.URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.href = url;
                            a.download = `laporan-transaksi.${exportFormat}`;
                            document.body.appendChild(a);
                            a.click();
                            a.remove();
                            window.URL.revokeObjectURL(url);
                            $dispatch('toast', { message: 'Laporan berhasil diunduh', type: 'success' });
                        } catch (err) {
                            $dispatch('toast', { message: 'Gagal mengunduh laporan.', type: 'error' });
                        }
                    ">
                    @csrf
                    <input type="hidden" name="format" :value="exportFormat">

                    <p class="text-xs text-gray-500 mb-4">
                        Format dipilih: <span class="font-bold text-purple-600 uppercase" x-text="exportFormat"></span>.
                        Tentukan rentang tanggal laporan yang akan diunduh.
                    </p>

                    <div class="space-y-3 mb-6">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Dari Tanggal</label>
                            <input type="date" name="start_date" required
                                class="w-full text-xs rounded-xl border border-gray-200 py-2 px-3 focus:ring-purple-500/20 focus:border-purple-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Sampai Tanggal</label>
                            <input type="date" name="end_date" required
                                class="w-full text-xs rounded-xl border border-gray-200 py-2 px-3 focus:ring-purple-500/20 focus:border-purple-600">
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                        <button type="button" @click="exportModal = false"
                            class="w-full sm:w-auto min-h-[40px] px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</button>
                        <button type="submit"
                            class="w-full sm:w-auto min-h-[40px] px-4 py-2 text-xs font-semibold text-white bg-[#745BB8] hover:bg-[#5C469C] rounded-xl transition shadow-sm">Mulai
                            Ekspor</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            function renderAdminDashboardCharts() {
                const statEl = document.querySelector("#chart-statistik");
                const katEl = document.querySelector("#chart-kategori");
                if (!statEl || !katEl || typeof ApexCharts === "undefined") return;

                if (Array.isArray(window.__adminDashboardCharts)) {
                    window.__adminDashboardCharts.forEach(c => { try { c.destroy(); } catch (e) {} });
                }
                window.__adminDashboardCharts = [];
                statEl.innerHTML = "";
                katEl.innerHTML = "";

                // 1. Chart Pendapatan Harian (Area Chart)
                var optionsPendapatan = {
                    series: [{
                        name: 'Pendapatan Harian',
                        data: @json($chartRevenues ?? [])
                    }],
                    chart: {
                        type: 'area',
                        height: 300,
                        toolbar: { show: false },
                        zoom: { enabled: false }
                    },
                    colors: ['#745BB8'],
                    stroke: { curve: 'smooth', width: 3 },
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.35,
                            opacityTo: 0.05,
                            stops: [0, 95, 100]
                        }
                    },
                    dataLabels: { enabled: false },
                    xaxis: {
                        categories: @json($chartDates ?? []),
                        labels: {
                            rotate: -45,
                            style: { fontSize: '10px' }
                        }
                    },
                    yaxis: {
                        labels: {
                            formatter: function(val) {
                                return "Rp " + new Intl.NumberFormat('id-ID').format(val);
                            }
                        }
                    },
                    grid: { strokeDashArray: 4 }
                };
                var chartPendapatan = new ApexCharts(statEl, optionsPendapatan);
                chartPendapatan.render();
                window.__adminDashboardCharts.push(chartPendapatan);

                // 2. Chart Distribusi Kategori
                var optionsKategori = {
                    series: [{
                        name: 'Total Order',
                        data: @json($categoryCounts ?? [])
                    }],
                    chart: {
                        type: 'bar',
                        height: 280,
                        toolbar: { show: false }
                    },
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '40%',
                            borderRadius: 6,
                            dataLabels: { position: 'top' }
                        }
                    },
                    colors: ['#745BB8'],
                    dataLabels: {
                        enabled: true,
                        formatter: function(val) { return val + " Order"; },
                        offsetY: -20,
                        style: { fontSize: '11px', colors: ['#4B5563'] }
                    },
                    xaxis: {
                        categories: @json($categoryNames ?? []),
                        labels: {
                            style: { fontSize: '11px' },
                            formatter: function(val) {
                                if (typeof val === 'string' && val.length > 15) return val.substring(0, 15) + '...';
                                return val;
                            }
                        }
                    },
                    yaxis: {
                        labels: {
                            formatter: function(val) { return Math.floor(val); }
                        }
                    },
                    tooltip: {
                        x: {
                            formatter: function(val, opts) {
                                return opts.w.globals.labels[opts.dataPointIndex] || val;
                            }
                        },
                        y: {
                            formatter: function(val) { return val + " Order"; }
                        }
                    },
                    grid: { strokeDashArray: 4 }
                };
                var chartKategori = new ApexCharts(katEl, optionsKategori);
                chartKategori.render();
                window.__adminDashboardCharts.push(chartKategori);
            }

            function ensureApexAndRender() {
                if (typeof ApexCharts !== "undefined") {
                    renderAdminDashboardCharts();
                    return;
                }
                let script = document.querySelector('script[data-apexcharts-cdn]');
                if (!script) {
                    script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/apexcharts';
                    script.dataset.apexchartsCdn = '1';
                    script.onload = renderAdminDashboardCharts;
                    document.head.appendChild(script);
                } else {
                    script.addEventListener('load', renderAdminDashboardCharts, { once: true });
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', ensureApexAndRender, { once: true });
            } else {
                ensureApexAndRender();
            }

            if (!window.__adminDashboardNavBound) {
                window.__adminDashboardNavBound = true;
                document.addEventListener('livewire:navigated', () => {
                    if (document.querySelector('#chart-statistik')) {
                        ensureApexAndRender();
                    }
                });
            }
        })();
    </script>
@endpush
