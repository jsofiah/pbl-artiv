@extends('layouts.designer')

@section('title', 'Riwayat Pekerjaan')

@section('content')
<div>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            {{-- [RESPONSIVE] skala heading mobile --}}
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink">Riwayat Pekerjaan</h1>
            <p class="mt-1 text-sm text-muted">Semua pekerjaan yang sudah kamu selesaikan beserta kompensasi dan rating dari customer.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('designer.riwayat.csv', $filters) }}"
               class="inline-flex items-center justify-center gap-2 rounded-full border border-line bg-white px-4 py-2 text-sm font-semibold text-ink hover:bg-artiv-bg min-h-[40px]">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>
                Ekspor CSV
            </a>
            <a href="{{ route('designer.riwayat.cetak', $filters) }}" target="_blank"
               class="inline-flex items-center justify-center gap-2 rounded-full border border-line bg-white px-4 py-2 text-sm font-semibold text-ink hover:bg-artiv-bg min-h-[40px]">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4a1 1 0 01-1-1v-6a1 1 0 011-1h16a1 1 0 011 1v6a1 1 0 01-1 1h-2M6 14h12v7H6z"/></svg>
                Cetak Laporan
            </a>
        </div>
    </div>

        {{-- Filter bar --}}
    <form method="GET" action="{{ route('designer.riwayat') }}" class="mt-6 mb-6">
        <input type="hidden" name="kategori" value="{{ $filters['kategori'] ?? '' }}">
        <input type="hidden" name="urut" value="{{ $filters['urut'] ?? 'terbaru' }}">
        <div class="flex flex-col lg:flex-row lg:flex-wrap items-stretch lg:items-center gap-3">

            {{-- Search Bar --}}
            {{-- [RESPONSIVE] search bar seragam h-12 & 2 dropdown + reset dalam 1 baris grid di mobile --}}
            <div class="w-full lg:flex-1 min-w-0 lg:min-w-[280px] flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm focus-within:border-[#6D28D9] transition-colors duration-200">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 shrink-0 text-slate-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}"
                    placeholder="Cari riwayat pekerjaan, tiket, atau customer..."
                    class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                <button type="submit" class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                    Cari
                </button>
            </div>

            @php $hasResetRiwayat = (filled($filters['q'] ?? null) || filled($filters['kategori'] ?? null) || (($filters['urut'] ?? 'terbaru') !== 'terbaru')); @endphp
            <div class="grid {{ $hasResetRiwayat ? 'grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]' : 'grid-cols-2' }} gap-2 w-full lg:w-auto lg:flex lg:items-center lg:gap-3">

            {{-- Filter Kategori --}}
            <div x-data="{ open: false }" class="relative min-w-0 lg:w-auto">
                <button type="button" @click="open = !open" aria-label="Filter Kategori"
                        class="flex items-center gap-1.5 sm:gap-2 bg-white border border-slate-200 rounded-full pl-3.5 sm:pl-5 pr-3 sm:pr-4 h-11 text-xs sm:text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition w-full lg:w-auto min-w-0 lg:min-w-[200px] justify-between">
                    <span class="truncate">
                        @php
                            $katSelected = $kategori->firstWhere('id', $filters['kategori'] ?? '');
                        @endphp
                        <span class="hidden sm:inline">Kategori: </span>{{ $katSelected ? $katSelected->name : 'Semua' }}
                    </span>
                    <svg class="w-4 h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="open" @click.outside="open = false" class="absolute z-30 mt-2 left-0 w-full min-w-[12rem] bg-white border border-slate-200 rounded-2xl shadow-lg py-2 max-h-72 overflow-y-auto" style="display: none;">
                    <a href="{{ route('designer.riwayat', array_merge(request()->except('kategori', 'page'), ['kategori' => ''])) }}" class="block w-full text-left px-5 py-2 text-sm transition {{ empty($filters['kategori']) ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">Semua</a>
                    @foreach ($kategori as $k)
                        <a href="{{ route('designer.riwayat', array_merge(request()->except('kategori', 'page'), ['kategori' => $k->id])) }}" class="block w-full text-left px-5 py-2 text-sm transition {{ ($filters['kategori'] ?? '') == $k->id ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">{{ $k->name }}</a>
                    @endforeach
                </div>
            </div>

            {{-- Filter Urutkan --}}
            <div x-data="{ open: false }" class="relative min-w-0 lg:w-auto">
                <button type="button" @click="open = !open" aria-label="Urutkan"
                        class="flex items-center gap-1.5 sm:gap-2 bg-white border border-slate-200 rounded-full pl-3.5 sm:pl-5 pr-3 sm:pr-4 h-11 text-xs sm:text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition w-full lg:w-auto min-w-0 lg:min-w-[200px] justify-between">
                    <span class="truncate">
                        @php
                            $sortLabels = [
                                'terbaru' => 'Terbaru',
                                'terlama' => 'Terlama',
                                'rating'  => 'Rating Tertinggi',
                            ];
                        @endphp
                        <span class="hidden sm:inline">Urutkan: </span>{{ $sortLabels[$filters['urut'] ?? 'terbaru'] ?? 'Terbaru' }}
                    </span>
                    <svg class="w-4 h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="open" @click.outside="open = false" class="absolute z-30 mt-2 right-0 lg:left-0 lg:right-auto w-full min-w-[12rem] bg-white border border-slate-200 rounded-2xl shadow-lg py-2 max-h-72 overflow-y-auto" style="display: none;">
                    @foreach (['terbaru' => 'Terbaru Selesai', 'terlama' => 'Terlama Selesai', 'rating' => 'Rating Tertinggi'] as $val => $label)
                        <a href="{{ route('designer.riwayat', array_merge(request()->except('urut', 'page'), ['urut' => $val])) }}" class="block w-full text-left px-5 py-2 text-sm transition {{ ($filters['urut'] ?? 'terbaru') === $val ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            {{-- Tombol Reset --}}
            @if ($hasResetRiwayat)
                <a href="{{ route('designer.riwayat') }}" title="Reset filter"
                class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 hover:text-[#6D28D9] hover:border-[#6D28D9] transition shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </a>
            @endif
            </div>
        </div>
    </form>

    {{-- Tabel --}}
    {{-- [RESPONSIVE] border-separate + kolom Informasi Pekerjaan sticky max 165px di mobile, reset di sm --}}
    <div class="mt-5 overflow-hidden rounded-xl border border-line bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-sm border-separate border-spacing-0">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="sticky left-0 z-20 bg-slate-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-slate-200 px-3 sm:px-6 py-4 text-left text-xs sm:text-sm font-semibold text-slate-500 uppercase tracking-wider w-[165px] max-w-[165px] sm:w-auto sm:max-w-none">Informasi Pekerjaan</th>
                        <th class="border-b border-slate-200 px-4 py-4 text-center text-sm font-semibold text-slate-500 uppercase tracking-wider w-[180px]">Tanggal Selesai</th>
                        <th class="border-b border-slate-200 px-4 py-4 text-center text-sm font-semibold text-slate-500 uppercase tracking-wider w-[150px]">Kompensasi</th>
                        <th class="border-b border-slate-200 px-4 py-4 text-center text-sm font-semibold text-slate-500 uppercase tracking-wider w-[120px]">Rating</th>
                        <th class="border-b border-slate-200 px-6 py-4 text-center text-sm font-semibold text-slate-500 uppercase tracking-wider w-[200px]">Tindakan</th>
                    </tr>
                </thead>

                <tbody>
                @forelse ($orders as $order)
                    @php $tgl = $order->completed_at ?? $order->updated_at; @endphp
                    <tr class="group hover:bg-slate-50 transition">
                        <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-line px-3 sm:px-6 py-4 sm:py-5 w-[165px] max-w-[165px] sm:w-auto sm:max-w-none align-top">
                            {{-- 1. Judul Utama: Layanan --}}
                            <h4 class="text-xs sm:text-sm font-bold text-slate-900 mb-1 break-words line-clamp-2 sm:line-clamp-none">
                                {{ $order->product->name ?? 'Layanan' }}
                                @if ($order->productTier)
                                    <span class="font-normal text-slate-400">· {{ $order->productTier->name }}</span>
                                @endif
                            </h4>

                            {{-- 2. Sub-info: Customer & Kode Order --}}
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-xs sm:text-sm text-slate-500 mb-1.5 sm:mb-2 break-words">
                                <span class="flex items-center gap-1 min-w-0 truncate">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    <span class="truncate">{{ $order->customer->full_name ?? '-' }}</span>
                                </span>
                                <span class="text-slate-300 hidden sm:inline">|</span>
                                <span class="text-slate-400">#{{ $order->order_code }}</span>
                            </div>

                            {{-- 3. Brief (Deskripsi dibuat miring & abu-abu agar tidak mendominasi) --}}
                            @if($order->brief_note)
                                <p class="text-xs sm:text-sm text-slate-500 italic line-clamp-2 leading-relaxed break-words">
                                    "{{ \App\Helpers\TextHelper::linkify($order->brief_note) }}"
                                </p>
                            @else
                                <p class="text-xs sm:text-sm text-slate-400 italic">Tidak ada brief tambahan.</p>
                            @endif
                        </td>

                        {{-- Kolom Tanggal --}}
                        <td class="border-b border-line whitespace-nowrap px-4 py-6 text-center">
                            <span class="inline-flex items-center gap-1.5 text-sm text-slate-600">
                                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                                {{ $tgl?->translatedFormat('d M Y') }}
                            </span>
                        </td>

                        {{-- Kolom Kompensasi --}}
                        <td class="border-b border-line whitespace-nowrap px-4 py-6 text-center">
                            <span class="text-sm font-bold text-slate-900">
                                Rp {{ number_format($order->split->designer_earning ?? 0, 0, ',', '.') }}
                            </span>
                        </td>

                        {{-- Kolom Rating --}}
                        <td class="border-b border-line px-4 py-6 text-center">
                            @if ($order->review)
                                <div class="inline-flex items-center gap-1.5 rounded-full bg-slate-50 border border-slate-200 px-3 py-1">
                                    <svg class="h-3.5 w-3.5 text-amber-400" viewBox="0 0 20 20" fill="currentColor"><path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.8 4.8 17.6l1-5.8L1.5 7.7l5.9-.9L10 1.5z"/></svg>
                                    <span class="text-sm font-bold text-slate-800">{{ number_format($order->review->rating, 1) }}</span>
                                </div>
                            @else
                                <span class="text-sm text-slate-400">Belum ada</span>
                            @endif
                        </td>

                        <td class="border-b border-line px-6 py-6 text-right">
                            <a href="{{ route('designer.riwayat.show', $order) }}"
                            class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-[#6D28D9] hover:text-[#6D28D9] hover:shadow-sm">
                                Lihat Review
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-16 text-center">
                            <p class="font-semibold text-ink">
                                {{ filled($filters['q'] ?? null) ? 'Tidak ada riwayat yang cocok' : 'Belum ada pekerjaan selesai' }}
                            </p>
                            <p class="mt-1 text-sm text-muted">
                                {{ filled($filters['q'] ?? null)
                                    ? 'Coba ubah kata kunci atau reset filter.'
                                    : 'Pekerjaan yang sudah selesai akan muncul di sini.' }}
                            </p>
                            <a href="{{ route('designer.job-pool') }}"
                               class="mt-4 inline-flex rounded-full bg-primary px-5 py-2 text-sm font-semibold text-white hover:bg-primary-dark">
                                Cari pekerjaan di Job Pool
                            </a>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->total() > 0)
            {{-- [RESPONSIVE] pagination 1 baris rata tengah dengan tombol ikon chevron & windowed page numbers --}}
            <nav class="flex flex-col items-center gap-3 border-t border-line px-4 sm:px-6 py-4 sm:flex-row sm:items-center sm:justify-between" aria-label="Pagination">
                
                <div class="text-sm text-slate-500 text-center sm:text-left">
                    Menampilkan {{ $orders->firstItem() }} &ndash; {{ $orders->lastItem() }} dari <span class="font-semibold text-slate-700">{{ $orders->total() }}</span> Riwayat
                </div>

                @php
                    $cur = $orders->currentPage();
                    $last = $orders->lastPage();
                    $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                        ->filter(fn ($p) => $p >= 1 && $p <= $last)
                        ->unique()->sort()->values();
                @endphp
                <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                    @if ($orders->onFirstPage())
                        <span aria-disabled="true" aria-label="Sebelumnya" class="inline-flex items-center justify-center gap-1 rounded-full bg-slate-100 w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-slate-400 cursor-not-allowed shrink-0 whitespace-nowrap">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $orders->previousPageUrl() }}" aria-label="Sebelumnya" class="inline-flex items-center justify-center gap-1 rounded-full bg-white border border-slate-200 w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-slate-700 transition hover:border-[#6D28D9] hover:text-[#6D28D9] shrink-0 whitespace-nowrap">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </a>
                    @endif

                    <div class="flex flex-nowrap items-center gap-1 sm:gap-1.5">
                        @php $prevP = null; @endphp
                        @foreach ($winPages as $page)
                            @if ($prevP !== null && $page - $prevP > 1)
                                <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                            @endif
                            @if ($page == $cur)
                                <span class="flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-full bg-[#6D28D9] text-xs sm:text-sm font-bold text-white shrink-0">{{ $page }}</span>
                            @else
                                <a href="{{ $orders->url($page) }}" class="flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-600 transition hover:border-[#6D28D9] hover:text-[#6D28D9] shrink-0">{{ $page }}</a>
                            @endif
                            @php $prevP = $page; @endphp
                        @endforeach
                    </div>

                    @if ($orders->hasMorePages())
                        <a href="{{ $orders->nextPageUrl() }}" aria-label="Selanjutnya" class="inline-flex items-center justify-center gap-1 rounded-full bg-white border border-slate-200 w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-slate-700 transition hover:border-[#6D28D9] hover:text-[#6D28D9] shrink-0 whitespace-nowrap">
                            <span class="hidden sm:inline">Selanjutnya</span>
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="Selanjutnya" class="inline-flex items-center justify-center gap-1 rounded-full bg-slate-100 w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-slate-400 cursor-not-allowed shrink-0 whitespace-nowrap">
                            <span class="hidden sm:inline">Selanjutnya</span>
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    @endif
                </div>
            </nav>
        @endif
    </div>
</div>
@endsection