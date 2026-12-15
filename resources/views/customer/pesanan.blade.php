@extends('layouts.customer')

@section('title', 'Pesanan Saya')

@section('content')
<div class="max-w-7xl mx-auto py-4 lg:py-8">

    {{-- Header --}}
    <div class="text-center mb-6 lg:mb-8">
        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 mb-2 sm:mb-3">Pesanan Saya</h1>
        <p class="text-sm sm:text-base text-slate-500 max-w-2xl mx-auto">
            Pantau perkembangan pengerjaan proyek desain aktif dan riwayat transaksi kreatif Anda.
        </p>
    </div>

    <div class="flex flex-col">

    <form method="GET" action="{{ route('customer.pesanan') }}" class="order-1 lg:order-none mb-4 lg:mb-6">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm max-w-3xl mx-auto">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 shrink-0 text-slate-400">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari nomor pesanan, nama jasa, atau desainer..."
                   class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
            <button type="submit"
                    class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                <span class="sm:hidden">Cari</span>
                <span class="hidden sm:inline">Cari Pesanan →</span>
            </button>
        </div>
    </form>

    <div class="order-3 lg:order-none flex gap-4 sm:gap-6 border-b border-slate-200 mb-5 overflow-x-auto no-scrollbar">
        @foreach (['aktif' => ['Pesanan Aktif', $countAktif], 'riwayat' => ['Riwayat Selesai', $countRiwayat]] as $key => [$label, $count])
            <a href="{{ route('customer.pesanan', ['tab' => $key]) }}"
               class="pb-3 text-sm font-semibold flex items-center gap-2 whitespace-nowrap shrink-0 transition
                      {{ $tab === $key ? 'text-[#6D28D9] border-b-2 border-[#6D28D9]' : 'text-slate-500 hover:text-[#6D28D9]' }}">
                {{ $label }}
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-[#6D28D9] font-bold bg-white">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="order-2 lg:order-none grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] gap-1.5 sm:gap-2 lg:flex lg:flex-wrap lg:items-center lg:gap-3 mb-5 lg:mb-6">

        <div x-data="{ open: false }" class="relative min-w-0 lg:w-auto">
            <button type="button" @click="open = !open" aria-label="Filter Status"
                    class="flex items-center gap-1 sm:gap-2 w-full lg:w-auto h-11 bg-white border border-slate-200 rounded-full pl-3 sm:pl-5 pr-2.5 sm:pr-4 text-xs sm:text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition min-w-0 lg:min-w-[220px] justify-between">
                <span class="truncate">
                    @php
                        $currentStatus = request('status');
                        $statusVal = $currentStatus && isset($statusOptions[$currentStatus])
                            ? $statusOptions[$currentStatus]
                            : 'Semua Status';
                    @endphp
                    <span class="hidden sm:inline">Status: </span>{{ $statusVal }}
                </span>
                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div x-show="open" @click.outside="open = false"
                 class="absolute z-30 mt-2 left-0 w-full min-w-[12rem] bg-white border border-slate-200 rounded-2xl shadow-lg py-2 max-h-72 overflow-y-auto"
                 style="display: none;">
                <a href="{{ route('customer.pesanan', array_merge(request()->except('status', 'page'), ['tab' => $tab])) }}"
                   class="block w-full text-left px-5 py-2 text-sm transition
                          {{ !request('status') ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                    Semua Status
                </a>
                @foreach ($statusOptions as $value => $label)
                    <a href="{{ route('customer.pesanan', array_merge(request()->except('page'), ['tab' => $tab, 'status' => $value])) }}"
                       class="block w-full text-left px-5 py-2 text-sm transition
                              {{ request('status') === $value ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Filter Kategori --}}
        <div x-data="{ open: false }" class="relative min-w-0 lg:w-auto">
            <button type="button" @click="open = !open" aria-label="Filter Kategori"
                    class="flex items-center gap-1 sm:gap-2 w-full lg:w-auto h-11 bg-white border border-slate-200 rounded-full pl-3 sm:pl-5 pr-2.5 sm:pr-4 text-xs sm:text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition min-w-0 lg:min-w-[220px] justify-between">
                <span class="truncate"><span class="hidden sm:inline">Kategori: </span>{{ request('kategori') ?: 'Semua Kategori' }}</span>
                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div x-show="open" @click.outside="open = false"
                 class="absolute z-30 mt-2 left-1/2 -translate-x-1/2 sm:left-0 sm:translate-x-0 w-full min-w-[12rem] bg-white border border-slate-200 rounded-2xl shadow-lg py-2 max-h-72 overflow-y-auto"
                 style="display: none;">
                <a href="{{ route('customer.pesanan', array_merge(request()->except('kategori', 'page'), ['tab' => $tab])) }}"
                   class="block w-full text-left px-5 py-2 text-sm transition
                          {{ !request('kategori') ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                    Semua Kategori
                </a>
                @foreach ($categories as $cat)
                    <a href="{{ route('customer.pesanan', array_merge(request()->except('page'), ['tab' => $tab, 'kategori' => $cat])) }}"
                       class="block w-full text-left px-5 py-2 text-sm transition
                              {{ request('kategori') === $cat ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Sort --}}
        <div x-data="{ open: false }" class="relative min-w-0 lg:flex-none lg:ml-auto">
            <button type="button" @click="open = !open" aria-label="Urutkan"
                    class="flex items-center gap-1 sm:gap-2 w-full lg:w-auto h-11 bg-white border border-slate-200 rounded-full pl-3 sm:pl-5 pr-2.5 sm:pr-4 text-xs sm:text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition min-w-0 lg:min-w-[220px] justify-between">
                <span class="truncate">
                    @php
                        $sortLabels = [
                            'deadline' => 'Deadline Terdekat',
                            'terbaru'  => 'Terbaru',
                            'terlama'  => 'Terlama',
                        ];
                    @endphp
                    <span class="hidden sm:inline">Urutkan: </span>{{ $sortLabels[request('urut', 'deadline')] ?? 'Deadline Terdekat' }}
                </span>
                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div x-show="open" @click.outside="open = false"
                 class="absolute z-30 mt-2 right-0 w-full min-w-[12rem] bg-white border border-slate-200 rounded-2xl shadow-lg py-2 max-h-72 overflow-y-auto"
                 style="display: none;">
                @foreach (['deadline' => 'Deadline Terdekat', 'terbaru' => 'Terbaru', 'terlama' => 'Terlama'] as $value => $label)
                    <a href="{{ route('customer.pesanan', array_merge(request()->except('page'), ['tab' => $tab, 'urut' => $value])) }}"
                       class="block w-full text-left px-5 py-2 text-sm transition
                              {{ request('urut', 'deadline') === $value ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Reset Filter --}}
        <a href="{{ route('customer.pesanan', ['tab' => $tab]) }}" title="Reset filter"
           class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 hover:text-[#6D28D9] hover:border-[#6D28D9] transition">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
            </svg>
        </a>

    </div>

    </div>

    {{-- Info Hasil --}}
    @if (request()->hasAny(['q', 'status', 'kategori', 'urut']))
        <div class="mb-4 text-sm text-slate-500">
            Menampilkan <strong>{{ $orders->total() }}</strong> pesanan
            @if (request('q')) untuk pencarian "<strong>{{ request('q') }}</strong>"@endif
            .
            <a href="{{ route('customer.pesanan', ['tab' => $tab]) }}"
               class="text-[#6D28D9] font-semibold hover:underline ml-2">
                Reset filter
            </a>
        </div>
    @endif

    {{-- Daftar pesanan --}}
    @forelse ($orders as $order)
        @php
            $p = $order->progress;
            $thumbUrl = \App\Helpers\R2Helper::url($order->product?->thumbnail_url);
            $needsPayment = $order->isPending() && !$order->hasUploadedPayment();
            $isRejectedPayment = $order->hasRejectedPayment();
            $canPayNow = $needsPayment && $order->paymentDeadline()->isFuture();
        @endphp

        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-sm mb-4 border border-slate-100 hover:border-[#6D28D9] hover:shadow-md transition">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">
                <div class="w-full h-44 sm:w-[144px] sm:h-[192px] shrink-0 rounded-xl bg-slate-100 overflow-hidden flex items-center justify-center">
                    @if ($thumbUrl)
                        <img src="{{ $thumbUrl }}"
                            alt="{{ $order->product?->name ?? 'Preview Jasa' }}"
                            class="w-full h-full object-cover object-center">
                    @else
                        <span class="text-xs font-semibold text-slate-400 uppercase">Preview Jasa</span>
                    @endif
                </div>

                <div class="w-full flex-1 min-w-0">
                    {{-- Badge status --}}
                    @php
                        $badgeClass = $isRejectedPayment
                            ? 'bg-rose-600 text-white'
                            : ($needsPayment ? 'bg-amber-500 text-white' : 'bg-[#6D28D9] text-white');
                    @endphp
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $badgeClass }}">
                            @if ($tab === 'aktif' && $p['step'] > 0)
                                Tahap {{ $p['step'] }}: {{ $p['label'] }}
                            @else
                                {{ $p['label'] }}
                            @endif
                        </span>
                        @if ($canPayNow)
                            <span class="text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-full px-2.5 py-0.5">
                                Batas bayar: {{ $order->paymentDeadline()->translatedFormat('d M Y, H:i') }} WIB
                            </span>
                        @endif
                    </div>

                    <h2 class="text-lg font-bold text-slate-900 mt-3 mb-2 truncate">{{ $order->product?->name ?? 'Layanan tidak tersedia' }}</h2>

                    <div class="flex flex-wrap items-center gap-x-4 text-sm text-slate-500 mb-2">
                        <span>Designer: <b class="text-slate-900">{{ $order->designer->full_name ?? 'Belum ditentukan' }}</b>
                            @if ($order->designer?->rating)
                                <span class="text-amber-500">★ {{ number_format($order->designer->rating, 1) }}</span>
                            @endif
                        </span>
                        <span>Estimasi:
                            <b class="text-slate-900">
                                {{ $order->isCompleted() ? 'Selesai' : ($order->deadline?->translatedFormat('d M Y') ?? '-') }}
                            </b>
                        </span>
                    </div>

                    <p class="text-sm text-slate-400 flex flex-wrap items-center gap-x-2">
                        <span>{{ $order->productTier->name ?? '-' }} • {{ $order->order_code }}</span>
                        <span>•</span>
                        <span class="font-bold text-[#6D28D9]">Rp {{ number_format($order->total_price, 0, ',', '.') }}</span>
                    </p>

                    {{-- Progress bar --}}
                    @if ($tab === 'aktif' && $p['step'] > 0)
                        <div class="mt-4">
                            <div class="flex flex-wrap justify-between gap-1 text-xs sm:text-sm mb-2">
                                <span class="font-semibold text-slate-900">
                                    Progres Pengerjaan: Tahap {{ $p['step'] }} dari {{ $p['total'] }}
                                </span>
                                <span class="font-semibold text-[#6D28D9]">{{ $p['percent'] }}% Selesai</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#6D28D9] to-[#D5FC55]"
                                     style="width: {{ $p['percent'] }}%"></div>
                            </div>

                            <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 text-xs mt-2">
                                @foreach (\App\Models\Order::STEP_LABELS as $n => $text)
                                    <span class="{{ $p['step'] > $n ? 'text-[#6D28D9]' : ($p['step'] === $n ? 'font-semibold text-slate-900' : 'text-slate-400') }}">
                                        {{ $p['step'] > $n ? '✓ ' : '' }}{{ $n }}. {{ $text }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="shrink-0 w-full sm:w-auto flex flex-col gap-2">
                    @if ($tab === 'aktif' && $canPayNow)
                        <a href="{{ route('customer.pemesanan.pembayaran', $order->id) }}"
                           class="rounded-full bg-[#D5FC55] hover:bg-[#c5ec45] px-5 py-2.5 text-sm font-bold text-neutral-900 transition inline-flex items-center justify-center gap-2 whitespace-nowrap shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                            </svg>
                            {{ $isRejectedPayment ? 'Upload Ulang Bukti' : 'Bayar Sekarang' }}
                        </a>
                    @endif

                    @if ($tab === 'riwayat' && $order->canBeReviewed())
                        <a href="{{ route('customer.review.create', $order->id) }}"
                        class="w-full sm:w-auto rounded-full border-2 border-[#D5FC55] bg-white 
                                px-5 py-2.5 text-sm font-semibold text-neutral-900 
                                hover:bg-[#D5FC55] transition inline-flex items-center justify-center gap-2 whitespace-nowrap">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                            </svg>
                            Beri Review
                        </a>
                    @elseif ($tab === 'riwayat' && $order->hasReview())
                        {{-- Klik untuk melihat ulasan yang sudah diberikan --}}
                        <a href="{{ route('customer.review.sukses', $order->id) }}"
                           title="Lihat ulasan yang kamu berikan"
                           class="w-full sm:w-auto rounded-full bg-[#D5FC55] bg-opacity-50 border-2 border-[#D5FC55]
                                  px-4 py-2 text-sm font-semibold text-neutral-900
                                  hover:bg-opacity-100 transition
                                  inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            Sudah Direview
                        </a>
                    @endif

                    <a href="{{ route('customer.pesanan.show', $order->id) }}"
                    class="w-full sm:w-auto rounded-full bg-[#6D28D9] px-5 py-2.5 text-sm font-semibold 
                            text-white hover:bg-[#5B21B6] transition inline-flex items-center justify-center gap-2 whitespace-nowrap">
                        Lihat Pesanan
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="border-t border-slate-200 pt-6">
            <div class="rounded-2xl border-2 border-dashed border-violet-200 bg-white/50 px-6 py-16 text-center">

                {{-- Ikon --}}
                <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl border border-violet-100 bg-violet-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-[#6D28D9]" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                    </svg>
                </div>

                <h2 class="text-xl font-bold text-slate-900">
                    {{ $tab === 'riwayat' ? 'Belum Ada Riwayat Pesanan' : 'Belum Ada Pesanan Aktif' }}
                </h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                    @if ($tab === 'riwayat')
                        Pesanan yang sudah selesai atau dibatalkan akan muncul di sini.
                    @else
                        Anda belum memiliki pesanan desain yang sedang berjalan. Temukan kreator terbaik dan mulai proyek impian Anda sekarang!
                    @endif
                </p>

                @if ($tab === 'aktif')
                    <a href="{{ route('customer.katalog') }}"
                       class="mt-6 inline-flex items-center gap-2 rounded-xl bg-[#D5FC55] px-6 py-3 text-sm font-bold text-neutral-900
                              shadow-md transition hover:bg-[#c5ec45]">
                        Jelajahi Katalog Jasa Sekarang
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </a>
                @endif
            </div>
        </div>
    @endforelse

    {{-- Pagination --}}
    <div class="mt-10">{{ $orders->links('vendor.pagination.artiv') }}</div>
</div>
@endsection

@push('scripts')
{{-- Alpine.js via CDN (khusus halaman ini) --}}
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush