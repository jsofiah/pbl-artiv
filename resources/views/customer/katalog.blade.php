@extends('layouts.customer')

@section('title', 'Katalog Jasa')

@section('content')
<div class="max-w-7xl mx-auto py-8">

    <div class="text-center mb-8">
        <h1 class="text-4xl font-extrabold text-slate-900 mb-3">Butuh desain?</h1>
        <p class="text-slate-500 max-w-2xl mx-auto">
            Temukan berbagai layanan desain grafis di sini.
        </p>
    </div>

    <form method="GET" action="{{ route('customer.katalog') }}" class="mb-4 lg:mb-6">
        <div class="flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm max-w-3xl mx-auto">
            <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari jasa desain, logo, kemasan, ilustrasi..."
                   class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
            <button type="submit"
                    class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                <span class="sm:hidden">Cari</span>
                <span class="hidden sm:inline">Cari Jasa →</span>
            </button>
        </div>
    </form>

    <div class="mb-6 flex flex-col lg:flex-row lg:items-center gap-3">

        <div class="order-2 lg:order-none w-full lg:w-auto lg:flex-1 min-w-0 overflow-x-auto scrollbar-thin">
            <div class="flex items-center gap-2 w-max">
            @php
                $activeCategory = trim((string) request('category'));
                $isAll = $activeCategory === '' || $activeCategory === 'Semua Kategori';
            @endphp

            <a href="{{ route('customer.katalog', request()->except('category', 'categories', 'page')) }}"
                @if ($isAll) data-active="1" aria-current="true" @endif
                class="shrink-0 px-5 py-2.5 rounded-full text-sm font-medium transition border
                        {{ $isAll
                                ? 'bg-[#6D28D9] text-white border-[#6D28D9]'
                                : 'bg-white text-slate-700 border-slate-200 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                    Semua
                </a>

                @foreach ($categories as $cat)
                    @php $isActive = $activeCategory === $cat; @endphp
                    <a href="{{ route('customer.katalog', array_merge(request()->except('categories', 'page'), ['category' => $cat])) }}"
                    @if ($isActive) data-active="1" aria-current="true" @endif
                    class="shrink-0 px-5 py-2.5 rounded-full text-sm font-medium transition border
                            {{ $isActive
                                    ? 'bg-[#6D28D9] text-white border-[#6D28D9]'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>
        </div>

        <div x-data="{ open: false }" class="order-1 lg:order-none relative w-full lg:w-auto shrink-0">
            <button type="button" @click="open = !open" aria-label="Urutkan"
                    class="flex items-center gap-2 w-full lg:w-max h-11 bg-white border border-slate-200 rounded-full pl-4 sm:pl-5 pr-4 text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition min-w-0 lg:min-w-[200px] justify-between">
                <span class="truncate">
                    @php
                        $sortLabels = [
                            'popular' => 'Terpopuler',
                            'cheapest' => 'Termurah',
                            'expensive' => 'Termahal',
                        ];
                    @endphp
                    <span class="hidden sm:inline">Urutkan: </span>{{ $sortLabels[request('sort')] ?? 'Terpopuler' }}
                </span>
                <svg class="w-4 h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div x-show="open" @click.outside="open = false"
                    class="absolute z-30 mt-2 w-full min-w-[12rem] bg-white border border-slate-200 rounded-2xl shadow-lg py-2 right-0"
                    style="display: none;">
                <a href="{{ route('customer.katalog', array_merge(request()->except('page'), ['sort' => 'popular'])) }}"
                    class="block w-full text-left px-5 py-2 text-sm transition
                            {{ request('sort') === 'popular' || !request('sort') ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                    Terpopuler
                </a>
                <a href="{{ route('customer.katalog', array_merge(request()->except('page'), ['sort' => 'cheapest'])) }}"
                    class="block w-full text-left px-5 py-2 text-sm transition
                            {{ request('sort') === 'cheapest' ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                    Termurah
                </a>
                <a href="{{ route('customer.katalog', array_merge(request()->except('page'), ['sort' => 'expensive'])) }}"
                    class="block w-full text-left px-5 py-2 text-sm transition
                            {{ request('sort') === 'expensive' ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                    Termahal
                </a>
            </div>
        </div>

    </div>

    @if (request()->hasAny(['q', 'category']))
        <div class="mb-4 text-sm text-slate-500">
            Menampilkan <strong>{{ $products->total() }}</strong> hasil
            @if (request('q')) untuk pencarian "<strong>{{ request('q') }}</strong>"@endif
            @if (request('category')) di kategori "<strong>{{ request('category') }}</strong>"@endif
            .
            <a href="{{ route('customer.katalog') }}" class="text-[#6D28D9] font-semibold hover:underline ml-2">
                Reset filter
            </a>
        </div>
    @endif

    @if ($products->isEmpty())
        <div class="bg-white rounded-2xl p-12 text-center shadow-sm border border-slate-100">
            <div class="w-16 h-16 rounded-full bg-violet-100 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-[#6D28D9]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <p class="text-slate-500 font-semibold">Jasa tidak ditemukan</p>
            <p class="text-sm text-slate-400 mt-1">Coba kata kunci lain atau ubah filter pencarian.</p>
                        <a href="{{ route('customer.katalog') }}"
                class="inline-flex items-center gap-2 mt-6 bg-[#D5FC55] hover:bg-[#c5ec45] text-neutral-900 font-bold px-6 py-2.5 rounded-full transition shadow-sm">
                Lihat semua jasa
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                </svg>
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach ($products as $product)
                @php
                    $thumbUrl = \App\Helpers\R2Helper::url($product->thumbnail_url);
                    $minPrice = $product->tiers->min('price') ?? $product->price ?? 0;
                    $badgeLabel = $product->name;
                @endphp
                <a href="{{ route('customer.katalog.detail', $product->id) }}"
                    class="bg-white rounded-2xl shadow-sm border border-slate-100 hover:border-[#6D28D9] hover:shadow-md transition overflow-hidden group">

                    {{-- Thumbnail --}}
                    <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-br from-violet-100 to-violet-200">
                        @if ($thumbUrl)
                            <img src="{{ $thumbUrl }}" alt="{{ $product->name }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="w-full h-full hidden items-center justify-center absolute inset-0">
                                <span class="text-5xl font-extrabold text-[#6D28D9]/40">
                                    {{ strtoupper(substr($product->name, 0, 1)) }}
                                </span>
                            </div>
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <span class="text-5xl font-extrabold text-[#6D28D9]/40">
                                    {{ strtoupper(substr($product->name, 0, 1)) }}
                                </span>
                            </div>
                        @endif

                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-md bg-[#D5FC55] text-neutral-900 text-[10px] font-bold uppercase tracking-wide z-10">
                            {{ $badgeLabel }}
                        </span>
                    </div>

                    {{-- Info --}}
                    <div class="p-4">
                        <h3 class="font-bold text-slate-900 leading-tight mb-2 line-clamp-2 min-h-[3rem]">
                            {{ $product->name }}
                        </h3>
                        <p class="text-sm text-slate-500 line-clamp-2 mb-3 min-h-[2.5rem]">
                            {{ $product->description ?? 'Jasa desain profesional dengan hasil berkualitas tinggi.' }}
                        </p>

                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-[10px] text-slate-400 uppercase tracking-wide">Mulai dari</p>
                                <p class="font-extrabold text-[#6D28D9] text-lg">
                                    Rp {{ number_format($minPrice, 0, ',', '.') }}
                                </p>
                            </div>
                            <span class="px-4 py-1.5 rounded-full bg-[#6D28D9] text-white text-xs font-bold group-hover:bg-[#5B21B6] transition">
                                Detail
                            </span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        @if ($products->hasPages())
            @php
                $cur = $products->currentPage();
                $last = $products->lastPage();
                $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                    ->filter(fn ($p) => $p >= 1 && $p <= $last)
                    ->unique()
                    ->sort()
                    ->values();
            @endphp
            <div class="mt-8 sm:mt-10 flex justify-center items-center w-full">
                <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                    <a href="{{ $products->previousPageUrl() ?? '#' }}" aria-label="Sebelumnya"
                        class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $products->onFirstPage() ? 'text-slate-300 pointer-events-none' : 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }} transition">
                        <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        <span class="hidden sm:inline">&lt; Sebelumnya</span>
                    </a>
                    
                    @php $prevP = null; @endphp
                    @foreach ($winPages as $i)
                        @if ($prevP !== null && $i - $prevP > 1)
                            <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                        @endif
                        <a href="{{ $products->url($i) }}"
                            class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full text-xs sm:text-sm font-semibold shrink-0 transition
                                    {{ $i === $cur
                                        ? 'bg-[#6D28D9] text-white shadow-sm'
                                        : 'border border-slate-200 bg-white text-slate-600 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                            {{ $i }}
                        </a>
                        @php $prevP = $i; @endphp
                    @endforeach
                    
                    <a href="{{ $products->nextPageUrl() ?? '#' }}" aria-label="Selanjutnya"
                        class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $products->hasMorePages() ? 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' : 'text-slate-300 pointer-events-none' }} transition">
                        <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        <span class="hidden sm:inline">Selanjutnya &gt;</span>
                    </a>
                </div>
            </div>
        @endif
    @endif

</div>
@endsection

@push('scripts')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const active = document.querySelector('a[data-active="1"]');
        if (active) {
            active.scrollIntoView({ inline: 'center', block: 'nearest' });
        }
    });
</script>
@endpush