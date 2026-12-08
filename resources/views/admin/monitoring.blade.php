@extends('layouts.admin')

@section('title', 'Monitoring Pesanan & Pembayaran')

@section('content')
    <div x-data="{
        tab: '{{ request('tab', 'pekerjaan') }}',
        subtab: '{{ request('subtab', 'pending') }}',
        openModal: false,
        activeImage: '',
        activeOrderCode: '',
        formApproveUrl: '',
        formRejectUrl: '',
        confirmModalOpen: false,
        confirmUrl: '',
        confirmAction: '',
        confirmOrderCode: '',
    
        // Modal Detail Monitoring
        detailModalOpen: false,
        detailLoading: false,
        detailData: null,
    
        async fetchDetail(url) {
            this.detailModalOpen = true;
            this.detailLoading = true;
            this.detailData = null;
    
            try {
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' }
                });
                if (response.ok) {
                    this.detailData = await response.json();
                } else {
                    alert('Gagal mengambil data detail pengerjaan.');
                    this.detailModalOpen = false;
                }
            } catch (e) {
                alert('Terjadi kesalahan koneksi.');
                this.detailModalOpen = false;
            } finally {
                this.detailLoading = false;
            }
        }
    }" class="space-y-6">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-2">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Monitoring Pesanan</h1>
                <p class="text-sm sm:text-base text-slate-500 mt-1.5">Pantau progress pekerjaan desainer dan verifikasi bukti pembayaran customer.
                </p>
            </div>
        </div>

        {{-- Flash Message Alert --}}
        @if (session('success'))
            <div
                class="px-4 py-3 text-sm font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()"
                    class="text-emerald-500 hover:text-emerald-700">&times;</button>
            </div>
        @endif

        @if (session('error'))
            <div
                class="px-4 py-3 text-sm font-medium text-red-700 bg-red-50 border border-red-200 rounded-xl flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-700">&times;</button>
            </div>
        @endif

        @if (session('warning'))
            <div
                class="px-4 py-3 text-sm font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-xl flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ session('warning') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-amber-500 hover:text-amber-700">&times;</button>
            </div>
        @endif

        {{-- Card Statistik Ringkas --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-2">
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500">Butuh Verifikasi</p>
                    <h3 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $stats['pending_payments'] ?? 0 }}</h3>
                    <p class="text-sm text-amber-600 font-medium">Bukti transfer baru</p>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-[#6D28D9] flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500">Pesanan Berjalan</p>
                    <h3 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $stats['active_orders'] ?? 0 }}</h3>
                    <p class="text-sm text-[#6D28D9] font-medium">Sedang diproses</p>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500">Pesanan Selesai</p>
                    <h3 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $stats['completed_orders'] ?? 0 }}</h3>
                    <p class="text-sm text-emerald-600 font-medium">Selesai di-approve</p>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500">Lewat Deadline</p>
                    <h3 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $stats['late_orders'] ?? 0 }}</h3>
                    <p class="text-sm text-rose-600 font-medium">Perlu perhatian</p>
                </div>
            </div>
        </div>

        <div class="border-b border-slate-200 mb-6 flex items-center gap-5 sm:gap-8 overflow-x-auto no-scrollbar">
            <button type="button" @click="tab = 'pekerjaan'"
                :class="tab === 'pekerjaan' ? 'border-[#6D28D9] text-[#6D28D9]' :
                    'border-transparent text-slate-500 hover:text-slate-700'"
                class="pb-3 text-sm font-semibold border-b-2 transition flex items-center gap-2 whitespace-nowrap shrink-0">
                Progress Pekerjaan
            </button>

            <button type="button" @click="tab = 'pembayaran'"
                :class="tab === 'pembayaran' ? 'border-[#6D28D9] text-[#6D28D9]' :
                    'border-transparent text-slate-500 hover:text-slate-700'"
                class="pb-3 text-sm font-semibold border-b-2 transition flex items-center gap-2 relative whitespace-nowrap shrink-0">
                Verifikasi Pembayaran
                @if (($stats['pending_payments'] ?? 0) > 0)
                    <span class="bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                        {{ $stats['pending_payments'] }}
                    </span>
                @endif
            </button>
            @php
                $refunds = \App\Models\OrderRefund::with(['order.customer', 'order.designer'])
                    ->where('status', \App\Models\OrderRefund::STATUS_PENDING)
                    ->latest()
                    ->get();
            @endphp

            <button type="button" @click="tab = 'refund'"
                :class="tab === 'refund' ? 'border-purple-600 text-purple-600' :
                    'border-transparent text-gray-500 hover:text-gray-700'"
                class="pb-3 text-sm font-semibold border-b-2 transition flex items-center gap-2 relative whitespace-nowrap shrink-0">
                Refund
                @if ($refunds->count() > 0)
                    <span class="bg-rose-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                        {{ $refunds->count() }}
                    </span>
                @endif
            </button>
        </div>

        {{-- ==================== TAB 1: PROGRESS PEKERJAAN ==================== --}}
        <div x-show="tab === 'pekerjaan'" x-cloak>
            <form action="{{ route('admin.monitoring') }}" method="GET"
                class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center lg:justify-end gap-3 mb-6 w-full">
                <input type="hidden" name="tab" value="pekerjaan">

                <div
                    class="flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm w-full lg:flex-1 min-w-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="h-5 w-5 shrink-0 text-slate-400">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input type="text" name="q" value="{{ request('q') }}"
                        placeholder="Cari order, customer..."
                        class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                    <button type="submit"
                        class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                        Cari
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2 w-full lg:w-auto lg:flex lg:items-center lg:gap-3">
                {{-- Filter Status Order --}}
                <div x-data="{ open: false }" class="relative min-w-0 lg:w-auto">
                    <button type="button" @click="open = !open" aria-label="Filter Status Order"
                        class="flex items-center gap-1.5 sm:gap-2 w-full lg:w-auto h-11 bg-white border border-slate-200 rounded-full pl-3.5 sm:pl-4 pr-3 text-xs sm:text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition min-w-0 lg:min-w-[190px] justify-between">
                        <span class="truncate">
                            @php
                                $statusLabels = [
                                    '' => 'Semua Status',
                                    'pending_unpaid' => 'Menunggu Pembayaran',
                                    'pending_paid' => 'Menunggu Verifikasi',
                                    'waiting_designer' => 'Mencari Kreator',
                                    'in_progress' => 'Sedang Dikerjakan',
                                    'revision_needed' => 'Revisi Diperlukan',
                                    'deliverable_sent' => 'Hasil Dikirim',
                                    'waiting_customer_decision' => 'Menunggu Keputusan',
                                    'refund_requested' => 'Pengajuan Refund',
                                    'refunded' => 'Dana Dikembalikan',
                                    'completed' => 'Selesai',
                                    'cancelled' => 'Dibatalkan',
                                ];
                            @endphp
                            {{ $statusLabels[request('status_order')] ?? 'Semua Status' }}
                        </span>
                        <svg class="w-4 h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open" @click.outside="open = false"
                        class="absolute z-30 mt-2 left-0 lg:left-auto lg:right-0 w-full min-w-[12rem] bg-white border border-slate-200 rounded-2xl shadow-lg py-2"
                        style="display: none;">
                        @foreach ($statusLabels as $val => $label)
                            <a href="{{ route('admin.monitoring', array_merge(request()->except('status_order', 'page'), ['tab' => 'pekerjaan', 'status_order' => $val])) }}"
                                class="block w-full text-left px-5 py-2 text-sm transition {{ request('status_order') === $val ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Urutkan --}}
                <div x-data="{ open: false }" class="relative min-w-0 lg:w-auto">
                    <button type="button" @click="open = !open" aria-label="Urutkan"
                        class="flex items-center gap-1.5 sm:gap-2 w-full lg:w-auto h-11 bg-white border border-slate-200 rounded-full pl-3.5 sm:pl-4 pr-3 text-xs sm:text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition min-w-0 lg:min-w-[190px] justify-between">
                        <span class="truncate">
                            @php
                                $sortLabels = [
                                    'terbaru' => 'Terbaru',
                                    'terlama' => 'Terlama',
                                    'deadline' => 'Mendekati Deadline',
                                ];
                            @endphp
                            <span class="hidden sm:inline">Urutkan: </span>{{ $sortLabels[request('sort')] ?? 'Terbaru' }}
                        </span>
                        <svg class="w-4 h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open" @click.outside="open = false"
                        class="absolute z-30 mt-2 right-0 w-full min-w-[12rem] bg-white border border-slate-200 rounded-2xl shadow-lg py-2"
                        style="display: none;">
                        @foreach ($sortLabels as $val => $label)
                            <a href="{{ route('admin.monitoring', array_merge(request()->except('sort', 'page'), ['tab' => 'pekerjaan', 'sort' => $val])) }}"
                                class="block w-full text-left px-5 py-2 text-sm transition {{ (request('sort') ?? 'terbaru') === $val ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>
                </div>
            </form>

            {{-- Tabel Pekerjaan --}}
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-sm text-slate-600 border-separate border-spacing-0">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="sticky left-0 z-20 bg-slate-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-slate-100 px-3 sm:px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider w-[155px] max-w-[155px] sm:w-auto sm:max-w-none">Kode &
                                    Produk</th>
                                <th class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                    Customer</th>
                                <th class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                    Desainer</th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Total Harga</th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Tenggat Waktu</th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Status Pengerjaan</th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                                <tr class="group hover:bg-slate-50 transition">
                                    <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-slate-100 px-3 sm:px-4 py-3 w-[155px] max-w-[155px] sm:w-auto sm:max-w-none">
                                        <div class="font-bold text-slate-900 text-sm break-words">{{ $order->order_code }}</div>
                                        <div class="text-slate-500 mt-0.5 text-xs break-words">
                                            {{ $order->product->name ?? 'Produk' }}
                                            @if ($order->productTier)
                                                <span
                                                    class="text-[10px] text-[#6D28D9] bg-purple-50 px-2 py-0.5 rounded font-medium">
                                                    {{ $order->productTier->name }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3">
                                        <div class="font-medium text-slate-900 text-sm">
                                            {{ $order->customer->full_name ?? '-' }}</div>
                                        <div class="text-slate-400 text-xs">{{ $order->customer->email ?? '' }}</div>
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3">
                                        @if ($order->designer)
                                            <div class="font-medium text-slate-900 text-sm">
                                                {{ $order->designer->full_name }}</div>
                                            <div class="text-xs text-emerald-600">Telah ditugaskan</div>
                                        @else
                                            <span
                                                class="inline-flex items-center text-amber-600 bg-amber-50 px-2 py-1 rounded-full text-xs font-medium">
                                                Belum Ada Desainer
                                            </span>
                                        @endif
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 font-semibold text-slate-900 text-sm text-center">
                                        Rp {{ number_format($order->total_price, 0, ',', '.') }}
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 text-sm text-center">
                                        @if ($order->deadline)
                                            <div
                                                class="{{ $order->isDeadlineMissed() ? 'text-rose-600 font-bold' : 'text-slate-700' }}">
                                                {{ $order->deadline->translatedFormat('d M Y') }}<br>
                                                <span class="text-xs">{{ $order->deadline->format('H:i') }}</span>
                                            </div>
                                            @if ($order->isDeadlineMissed())
                                                <span class="text-[10px] text-rose-500 font-semibold">(Lewat)</span>
                                            @endif
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 text-center">
                                        @php
                                            $statusClass = match ($order->status) {
                                                'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200',
                                                'revision_needed' => 'bg-purple-50 text-purple-700 border-purple-200',
                                                'deliverable_sent' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                                'cancelled', 'refunded' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                                            };
                                        @endphp
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusClass }}">
                                            {{ $order->display_status_label }}
                                        </span>
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 text-center">
                                        <button type="button"
                                            @click="fetchDetail('{{ route('admin.monitoring.detail', $order->id) }}')"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-[#6D28D9] bg-purple-50 hover:bg-purple-100 rounded-full transition shadow-sm">
                                            Detail
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-10 text-slate-400">
                                        Tidak ada data pesanan/pekerjaan yang ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 pt-5 border-t border-slate-200 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between p-4">
                    <p class="text-sm text-slate-500 text-center sm:text-left">
                        Menampilkan {{ $orders->firstItem() ?? 0 }} - {{ $orders->lastItem() ?? 0 }} dari
                        {{ $orders->total() }} data
                    </p>

                    @if ($orders->hasPages())
                        @php
                            $cur = $orders->currentPage();
                            $last = $orders->lastPage();
                            $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                                ->filter(fn ($p) => $p >= 1 && $p <= $last)
                                ->unique()->sort()->values();
                        @endphp
                        <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                            <a href="{{ $orders->previousPageUrl() ?? '#' }}" aria-label="Sebelumnya"
                                class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $orders->onFirstPage() ? 'text-slate-300 pointer-events-none' : 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }} transition">
                                <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                <span class="hidden sm:inline">&lt; Sebelumnya</span>
                            </a>
                            @php $prevP = null; @endphp
                            @foreach ($winPages as $i)
                                @if ($prevP !== null && $i - $prevP > 1)
                                    <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                                @endif
                                <a href="{{ $orders->url($i) }}"
                                    class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full text-xs sm:text-sm font-semibold shrink-0 transition
                                        {{ $i === $cur
                                            ? 'bg-[#6D28D9] text-white shadow-sm'
                                            : 'border border-slate-200 bg-white text-slate-600 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                                    {{ $i }}
                                </a>
                                @php $prevP = $i; @endphp
                            @endforeach
                            <a href="{{ $orders->nextPageUrl() ?? '#' }}" aria-label="Selanjutnya"
                                class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $orders->hasMorePages() ? 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' : 'text-slate-300 pointer-events-none' }} transition">
                                <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                <span class="hidden sm:inline">Selanjutnya &gt;</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ==================== TAB 2: VERIFIKASI PEMBAYARAN ==================== --}}
        <div x-show="tab === 'pembayaran'" x-cloak>
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" @click="subtab = 'pending'"
                        :class="subtab === 'pending' ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' :
                            'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]'"
                        class="px-4 py-2 rounded-full text-sm font-semibold border transition">
                        Menunggu Verifikasi
                    </button>
                    <button type="button" @click="subtab = 'berhasil'"
                        :class="subtab === 'berhasil' ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' :
                            'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]'"
                        class="px-4 py-2 rounded-full text-sm font-semibold border transition">
                        Berhasil / ACC
                    </button>
                    <button type="button" @click="subtab = 'gagal'"
                        :class="subtab === 'gagal' ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' :
                            'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]'"
                        class="px-4 py-2 rounded-full text-sm font-semibold border transition">
                        Ditolak
                    </button>
                    <button type="button" @click="subtab = 'semua'"
                        :class="subtab === 'semua' ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' :
                            'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]'"
                        class="px-4 py-2 rounded-full text-sm font-semibold border transition">
                        Semua Riwayat
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm text-slate-600 border-separate border-spacing-0">
                        <thead class="bg-slate-50">
                            <tr>
                                <th
                                    class="sticky left-0 z-20 bg-slate-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-slate-100 px-3 sm:px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center w-[130px] max-w-[130px] sm:w-auto sm:max-w-none">
                                    Kode Order</th>
                                <th class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pembeli
                                </th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Tipe & Metode</th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Nominal</th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Bukti Transfer</th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Status</th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Aksi Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $payment)
                                <tr x-show="subtab === 'semua' || subtab === '{{ $payment->status }}'" x-cloak
                                    class="group hover:bg-slate-50 transition">
                                    <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-slate-100 px-3 sm:px-4 py-3 font-bold text-slate-900 text-center w-[130px] max-w-[130px] sm:w-auto sm:max-w-none break-words">
                                        {{ $payment->order->order_code ?? '-' }}
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3">
                                        <div class="font-medium text-slate-900 text-sm">
                                            {{ $payment->order->customer->full_name ?? 'Customer' }}</div>
                                        <div class="text-slate-400 text-xs">{{ $payment->order->customer->email ?? '' }}
                                        </div>
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 text-center">
                                        <span class="capitalize font-medium text-slate-800 text-sm">
                                            {{ str_replace('_', ' ', $payment->type) }}
                                        </span>
                                        <div class="text-slate-400 text-xs uppercase mt-0.5">{{ $payment->method }}</div>
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 font-bold text-slate-900 text-sm text-center">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 text-center">
                                        @if ($payment->proof_url_temp)
                                            <button type="button"
                                                @click="openModal = true; 
                                                        activeImage = '{{ $payment->proof_url_temp }}'; 
                                                        activeOrderCode = '{{ $payment->order->order_code ?? '' }}';
                                                        formApproveUrl = '{{ route('admin.monitoring.pembayaran.approve', $payment->id) }}';
                                                        formRejectUrl = '{{ route('admin.monitoring.pembayaran.reject', $payment->id) }}';"
                                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#6D28D9] bg-purple-50 hover:bg-purple-100 px-3 py-1.5 rounded-full transition">
                                                Lihat Foto
                                            </button>
                                        @else
                                            <span class="text-slate-400 italic text-xs">Tidak ada foto</span>
                                        @endif
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 text-center">
                                        @if ($payment->status === 'pending')
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                Menunggu Verifikasi
                                            </span>
                                        @elseif($payment->status === 'berhasil')
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Berhasil
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                Ditolak
                                            </span>
                                        @endif
                                    </td>
                                    <td class="border-b border-slate-100 px-4 py-3 text-center">
                                        @if ($payment->isPending())
                                            <div class="flex items-center justify-center gap-2">
                                                <button type="button"
                                                    @click="confirmModalOpen = true; 
                                                            confirmUrl = '{{ route('admin.monitoring.pembayaran.approve', $payment->id) }}'; 
                                                            confirmAction = 'ACC'; 
                                                            confirmOrderCode = '{{ $payment->order->order_code ?? '' }}';"
                                                    class="px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-full transition shadow-sm">
                                                    ACC
                                                </button>

                                                <button type="button"
                                                    @click="confirmModalOpen = true; 
                                                            confirmUrl = '{{ route('admin.monitoring.pembayaran.reject', $payment->id) }}'; 
                                                            confirmAction = 'Tolak'; 
                                                            confirmOrderCode = '{{ $payment->order->order_code ?? '' }}';"
                                                    class="px-3 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-full transition shadow-sm">
                                                    Tolak
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-slate-400 text-xs">Selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-10 text-slate-400">
                                        Tidak ada data pembayaran yang ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div x-show="tab === 'refund'" x-cloak>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto no-scrollbar">
                    <table class="w-full min-w-[680px] text-left text-sm text-slate-600 border-separate border-spacing-0">
                        <thead class="bg-slate-50">
                            <tr>
                                <th
                                    class="sticky left-0 z-20 bg-slate-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-slate-100 px-3 sm:px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center w-[130px] max-w-[130px] sm:w-auto sm:max-w-none">
                                    Kode Order</th>
                                <th class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                    Customer</th>
                                <th class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Bank
                                    Tujuan</th>
                                <th class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Nominal
                                </th>
                                <th class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status
                                </th>
                                <th
                                    class="border-b border-slate-100 px-4 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">
                                    Aksi Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($refunds as $refund)
                                <tr class="group hover:bg-gray-50 transition">
                                    <td class="sticky left-0 z-10 bg-white group-hover:bg-gray-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-gray-100 px-3 sm:px-6 py-4 font-bold text-slate-900 w-[130px] max-w-[130px] sm:w-auto sm:max-w-none break-words">
                                        {{ $refund->order->order_code ?? '-' }}
                                    </td>
                                    <td class="border-b border-gray-100 px-6 py-4">
                                        <div class="font-medium text-slate-900">
                                            {{ $refund->order->customer->full_name ?? '-' }}</div>
                                        <div class="text-slate-400 text-xs">{{ $refund->order->customer->email ?? '' }}
                                        </div>
                                    </td>
                                    <td class="border-b border-gray-100 px-6 py-4">
                                        <div class="font-medium text-slate-800">{{ $refund->bank_name }}</div>
                                        <div class="text-slate-500 text-xs">{{ $refund->bank_account_number }}</div>
                                        <div class="text-slate-400 text-xs">a.n. {{ $refund->bank_account_name }}</div>
                                    </td>
                                    <td class="border-b border-gray-100 px-6 py-4 font-bold text-slate-900">
                                        Rp {{ number_format($refund->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="border-b border-gray-100 px-6 py-4">
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                            {{ ucfirst($refund->status) }}
                                        </span>
                                    </td>
                                    <td class="border-b border-gray-100 px-6 py-4 text-center">
                                        @if (!$refund->isCompleted())
                                            <button type="button"
                                                onclick="document.getElementById('modal-refund-{{ $refund->id }}').classList.remove('hidden')"
                                                class="px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition shadow-sm">
                                                Selesaikan Refund
                                            </button>
                                        @else
                                            <div class="flex flex-col items-center gap-1">
                                                <span class="text-slate-400 text-xs">Selesai</span>
                                                @if ($refund->proof_url)
                                                    <button type="button"
                                                        onclick="previewRefundProof('{{ \App\Helpers\R2Helper::url($refund->proof_url) }}')"
                                                        class="text-xs font-semibold text-purple-600 hover:underline">
                                                        Lihat Bukti
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-10 text-slate-400">
                                        Tidak ada pengajuan refund.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    {{-- MODAL PREVIEW BUKTI TRANSFER PEMBAYARAN --}}
    <template x-teleport="body">
        <div x-show="openModal" 
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             @keydown.escape.window="openModal = false"
             class="fixed inset-0 z-[9999] bg-slate-900/70 backdrop-blur-md flex items-center justify-center p-3 sm:p-6"
             style="display: none;">

            <div class="bg-white rounded-3xl max-w-lg w-full flex flex-col overflow-hidden p-4 sm:p-6 shadow-2xl relative border border-slate-100" style="max-height:90vh; max-height:90dvh;" @click.away="openModal = false">
                <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-slate-100 shrink-0">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base sm:text-lg font-bold text-slate-900">Foto Bukti Transfer</h3>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5 truncate">Order Code: <span class="font-bold text-[#6D28D9]" x-text="activeOrderCode"></span></p>
                    </div>
                    <button @click="openModal = false" aria-label="Tutup preview" class="text-slate-400 hover:text-slate-600 p-2 rounded-full hover:bg-slate-100 transition shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="flex-1 min-h-0 flex bg-slate-50 rounded-2xl p-2 sm:p-3 border border-slate-100 overflow-auto my-4">
                    <img :src="activeImage" alt="Bukti Transfer" class="m-auto max-w-full w-auto h-auto rounded-xl object-contain shadow-sm border border-slate-200" style="max-height:calc(90vh - 13.5rem); max-height:calc(90dvh - 13.5rem);">
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 sm:gap-3 pt-4 border-t border-slate-100 shrink-0">
                    <button @click="openModal = false" type="button" class="px-4 sm:px-5 py-2.5 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-full transition">
                        Tutup
                    </button>

                        <template x-if="formRejectUrl">
                            <button type="button"
                                @click="openModal = false; confirmModalOpen = true; 
                                        confirmUrl = formRejectUrl; 
                                        confirmAction = 'Tolak'; 
                                        confirmOrderCode = activeOrderCode;"
                                class="px-4 sm:px-5 py-2.5 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-full transition shadow-sm">
                            Tolak
                        </button>
                    </template>

                        <template x-if="formApproveUrl">
                            <button type="button"
                                @click="openModal = false; confirmModalOpen = true; 
                                        confirmUrl = formApproveUrl; 
                                        confirmAction = 'ACC'; 
                                        confirmOrderCode = activeOrderCode;"
                                class="px-4 sm:px-5 py-2.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-full transition shadow-sm">
                            ACC Pembayaran
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </template>

        {{-- MODAL KONFIRMASI ACC/TOLAK PEMBAYARAN --}}
        <template x-teleport="body">
            <div x-show="confirmModalOpen" x-cloak x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4"
                style="display: none;">

                <div @click.away="confirmModalOpen = false"
                    class="bg-white rounded-3xl max-w-sm w-full p-5 sm:p-6 shadow-xl space-y-4 text-center max-h-[90dvh] overflow-y-auto">
                    <div class="w-14 h-14 rounded-full flex items-center justify-center mx-auto text-2xl font-bold"
                        :class="confirmAction === 'ACC' ? 'bg-emerald-50 text-emerald-500' : 'bg-red-50 text-red-500'">
                        <svg x-show="confirmAction === 'ACC'" class="w-7 h-7" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <svg x-show="confirmAction === 'Tolak'" class="w-7 h-7" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Konfirmasi <span x-text="confirmAction"></span></h3>
                        <p class="text-sm text-slate-500 mt-1">
                            Apakah Anda yakin ingin <span
                                x-text="confirmAction === 'ACC' ? 'menerima (ACC)' : 'menolak'"></span> pembayaran untuk
                            order <strong class="text-slate-800" x-text="confirmOrderCode"></strong>?
                        </p>
                    </div>

                    <form :action="confirmUrl" method="POST" class="flex items-center justify-center gap-2 pt-2">
                        @csrf
                        @method('PATCH')
                        <button type="button" @click="confirmModalOpen = false"
                            class="w-1/2 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-full transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="w-1/2 py-2.5 text-white text-sm font-semibold rounded-full transition shadow-sm"
                            :class="confirmAction === 'ACC' ? 'bg-emerald-600 hover:bg-emerald-700' :
                                'bg-red-600 hover:bg-red-700'">
                            Ya, Lanjutkan
                        </button>
                    </form>
                </div>
            </div>
        </template>

        {{-- MODAL DETAIL MONITORING PENGERJAAN --}}
        <template x-teleport="body">
            <div x-show="detailModalOpen" x-cloak x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6">

                <div @click.away="detailModalOpen = false"
                    class="bg-white rounded-3xl max-w-2xl w-full p-4 sm:p-6 shadow-2xl border border-slate-100 space-y-4 sm:space-y-6 max-h-[90dvh] flex flex-col overflow-hidden">

                    {{-- Modal Header --}}
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3 sm:pb-4 shrink-0">
                        <div class="min-w-0">
                            <h3 class="text-base sm:text-lg font-bold text-slate-900">Detail Monitoring Pengerjaan</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Informasi lengkap status dan rekam jejak progres
                                pesanan.</p>
                        </div>
                        <button @click="detailModalOpen = false"
                            class="w-10 h-10 sm:w-auto sm:h-auto flex items-center justify-center p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-full transition shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Loading Indicator --}}
                    <template x-if="detailLoading">
                        <div class="flex items-center justify-center gap-2 py-12 text-xs text-slate-400 font-medium">
                            <svg class="w-5 h-5 animate-spin text-purple-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            Memuat detail pesanan...
                        </div>
                    </template>

                    {{-- Modal Body Data --}}
                    <template x-if="!detailLoading && detailData">
                        <div class="space-y-4 sm:space-y-6 flex-1 min-h-0 max-h-[75dvh] overflow-y-auto pr-1 no-scrollbar">

                            {{-- Section 1: Informasi Pesanan --}}
                            <div class="p-4 sm:p-5 bg-slate-50/80 rounded-2xl border border-slate-100 space-y-4">
                                <h4
                                    class="text-xs font-bold text-slate-900 uppercase tracking-wider border-b border-slate-200/60 pb-2">
                                    Informasi Pesanan</h4>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                                    <div>
                                        <p class="text-[11px] font-semibold text-slate-400">Nama Jasa / Paket</p>
                                        <p class="font-bold text-slate-800 mt-0.5" x-text="detailData.product_name"></p>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-semibold text-slate-400">Nomor Pesanan</p>
                                        <p class="font-bold text-purple-600 mt-0.5" x-text="detailData.order_code"></p>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-semibold text-slate-400">Nama Customer (Klien)</p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <div class="w-6 h-6 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center font-bold text-[10px]"
                                                x-text="detailData.customer_name.charAt(0).toUpperCase()"></div>
                                            <span class="font-semibold text-slate-800"
                                                x-text="detailData.customer_name"></span>
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-semibold text-slate-400">Nama Designer (Kreator)</p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-[10px]"
                                                x-text="detailData.designer_name.charAt(0).toUpperCase()"></div>
                                            <span class="font-semibold text-slate-800"
                                                x-text="detailData.designer_name"></span>
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-semibold text-slate-400">Batas Waktu Pengerjaan
                                            (Deadline)</p>
                                        <p class="font-semibold mt-0.5"
                                            :class="detailData.is_late ? 'text-rose-600 font-bold' : 'text-slate-800'"
                                            x-text="detailData.deadline"></p>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-semibold text-slate-400">Terakhir Diperbarui</p>
                                        <p class="font-semibold text-slate-800 mt-0.5" x-text="detailData.updated_at"></p>
                                    </div>
                                </div>
                            </div>

                            {{-- Section 2: Timeline Progress --}}
                            <div class="p-4 sm:p-5 bg-white rounded-2xl border border-slate-100 space-y-4">
                                <div class="flex items-center justify-between gap-2 flex-wrap border-b border-slate-100 pb-2">
                                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Timeline Progress
                                    </h4>
                                    <span
                                        class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200"
                                        x-text="detailData.status_label"></span>
                                </div>

                                <div
                                    class="relative pl-6 space-y-6 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                                    <template x-for="(log, idx) in detailData.logs" :key="log.id || idx">
                                        <div class="relative flex flex-col sm:flex-row sm:items-start justify-between gap-1.5 sm:gap-4">

                                            {{-- Node Marker Icon --}}
                                            <span
                                                class="absolute -left-6 top-0.5 w-5 h-5 rounded-full flex items-center justify-center border-2"
                                                :class="idx === detailData.logs.length - 1 ?
                                                    'bg-purple-600 border-purple-600 text-white shadow-sm ring-4 ring-purple-100' :
                                                    'bg-slate-900 border-slate-900 text-white'">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                        d="M5 13l4 4L19 7" />
                                                </svg>
                                            </span>

                                            {{-- Content Info --}}
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    <p class="text-xs font-bold text-slate-900"
                                                        x-text="log.action.replace(/_/g, ' ').toUpperCase()"></p>
                                                    <template x-if="idx === detailData.logs.length - 1">
                                                        <span
                                                            class="px-2 py-0.5 rounded text-[9px] font-extrabold bg-purple-100 text-purple-700 uppercase">Tahap
                                                            Aktif</span>
                                                    </template>
                                                </div>
                                                <p class="text-xs text-slate-600 mt-1" x-text="log.note"></p>
                                                <p class="text-[10px] text-slate-400 mt-1">Oleh: <span
                                                        class="font-medium text-slate-500" x-text="log.actor_name"></span>
                                                </p>
                                            </div>

                                            {{-- Timestamp --}}
                                            <span
                                                class="text-[11px] font-semibold text-slate-400 shrink-0 whitespace-nowrap"
                                                x-text="log.time"></span>
                                        </div>
                                    </template>

                                    <template x-if="!detailData.logs || detailData.logs.length === 0">
                                        <p class="text-xs text-slate-400 italic">Belum ada catatan aktivitas untuk pesanan
                                            ini.</p>
                                    </template>
                                </div>
                            </div>

                        </div>
                    </template>

                </div>
            </div>
        </template>

    </div>

    {{-- MODAL REFUND (di luar root Alpine karena pakai vanilla JS) --}}
    @foreach ($refunds as $refund)
        @if (!$refund->isCompleted())
            <div id="modal-refund-{{ $refund->id }}"
                class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
                <div class="bg-white rounded-3xl max-w-md w-full p-4 sm:p-6 shadow-2xl relative max-h-[90dvh] overflow-y-auto">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <div class="min-w-0">
                            <h3 class="text-lg font-bold text-slate-900">Selesaikan Refund</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Order: <strong>{{ $refund->order->order_code }}</strong> ·
                                Rp {{ number_format($refund->amount, 0, ',', '.') }}
                            </p>
                        </div>
                        <button type="button"
                            onclick="document.getElementById('modal-refund-{{ $refund->id }}').classList.add('hidden')"
                            class="w-10 h-10 sm:w-auto sm:h-auto flex items-center justify-center text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="bg-slate-50 rounded-xl p-3 mb-4 text-xs">
                        <p class="text-slate-500 mb-1">Transfer ke:</p>
                        <p class="font-bold text-slate-900">{{ $refund->bank_name }} · {{ $refund->bank_account_number }}
                        </p>
                        <p class="text-slate-600">a.n. {{ $refund->bank_account_name }}</p>
                    </div>

                    <form action="{{ route('admin.monitoring.refund.selesai', $refund->id) }}" method="POST"
                        enctype="multipart/form-data" id="form-refund-{{ $refund->id }}">
                        @csrf
                        @method('PATCH')

                        <div class="mb-4">
                            <label class="block text-sm font-semibold text-slate-700 mb-2">
                                Bukti Transfer Refund <span class="text-rose-500">*</span>
                            </label>
                            <input type="file" name="proof" accept="image/png,image/jpeg,image/webp,application/pdf"
                                required
                                class="w-full min-w-0 max-w-full text-sm border border-slate-200 rounded-xl file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-violet-50 file:text-[#6D28D9] hover:file:bg-violet-100">
                            <p class="text-xs text-slate-400 mt-1.5">
                                Format: PNG, JPG, WEBP, PDF · Maks. 5 MB
                            </p>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row gap-2">
                            <button type="button"
                                onclick="document.getElementById('modal-refund-{{ $refund->id }}').classList.add('hidden')"
                                class="flex-1 min-h-[40px] px-4 py-2.5 text-sm font-semibold text-slate-600 border border-slate-200 rounded-xl hover:bg-slate-50">
                                Batal
                            </button>
                            <button type="submit"
                                class="flex-1 min-h-[40px] px-4 py-2.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-sm">
                                Selesaikan & Kirim
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach

<div id="modal-preview-refund" class="hidden fixed inset-0 z-[110] bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4" onclick="if(event.target === this) this.classList.add('hidden')">
    <div class="bg-white rounded-2xl max-w-3xl w-full flex flex-col overflow-hidden shadow-2xl" style="max-height:90vh; max-height:90dvh;">
        <div class="flex items-center justify-between gap-3 px-4 sm:px-5 py-3 border-b border-slate-100 shrink-0">
            <p class="font-bold text-slate-900 text-sm">Bukti Transfer Refund</p>
            <button type="button" onclick="document.getElementById('modal-preview-refund').classList.add('hidden')"
                    aria-label="Tutup bukti refund"
                    class="w-10 h-10 sm:w-8 sm:h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-600 transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="flex-1 min-h-0 overflow-auto p-3 sm:p-4 flex bg-slate-50">
            <img id="preview-refund-img" src="" alt="Bukti" class="m-auto max-w-full w-auto h-auto object-contain rounded-lg shadow" style="max-height:calc(90vh - 6rem); max-height:calc(90dvh - 6rem);">
        </div>
    </div>
</div>

<script>
function previewRefundProof(url) {
    document.getElementById('preview-refund-img').src = url;
    document.getElementById('modal-preview-refund').classList.remove('hidden');
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('modal-preview-refund');
        if (modal && !modal.classList.contains('hidden')) modal.classList.add('hidden');
    }
});
</script>
@endsection
