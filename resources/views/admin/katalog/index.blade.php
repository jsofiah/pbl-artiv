@extends('layouts.admin')

@section('title', 'Manajemen Katalog')

@section('content')
<div x-data="{
    deleteModalOpen: false,
    deleteUrl: '',
    deleteName: '',
}">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Manajemen Katalog</h1>
            <p class="text-sm sm:text-base text-slate-500 mt-1.5">Kelola layanan jasa desain, varian tipe paket, dan harganya.</p>
        </div>
        <a href="{{ route('admin.katalog.create') }}"
           class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-semibold px-5 py-2.5 rounded-full transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
            </svg>
            Tambah Katalog
        </a>
    </div>

    @if (session('status'))
        <x-shared.alert type="success" :message="session('status')" :auto-hide="true" :duration="3000" />
    @endif

    @if ($errors->any())
        <x-shared.alert type="error" :auto-hide="false">
            <p class="font-semibold mb-1">Gagal menyimpan:</p>
            <ul class="text-xs list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-shared.alert>
    @endif

    <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center lg:justify-between gap-3 mb-6">
        <div class="order-3 lg:order-none flex items-center gap-2 flex-wrap">
            @php
                $tabs = [
                    'semua'    => ['label' => 'Semua',          'count' => $jumlah['semua']],
                    'aktif'    => ['label' => 'Aktif',          'count' => $jumlah['aktif']],
                    'nonaktif' => ['label' => 'Dinonaktifkan',  'count' => $jumlah['nonaktif']],
                ];
            @endphp

            @foreach ($tabs as $key => $tab)
                <a href="{{ route('admin.katalog.index', array_merge(request()->except('status', 'page'), ['status' => $key, 'urut' => $urut])) }}"
                   class="px-4 py-2 rounded-full text-sm font-semibold border transition
                          {{ $status === $key
                              ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm'
                              : 'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                    {{ $tab['label'] }}
                    <span class="ml-1.5 inline-block rounded-full px-1.5 py-0.5 text-[10px] font-bold
                                {{ $status === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <div class="order-1 lg:order-none flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-2 w-full lg:w-auto lg:ml-auto">
            <form method="GET" action="{{ route('admin.katalog.index') }}" class="w-full sm:w-[380px]">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="hidden" name="urut" value="{{ $urut }}">
                <div class="flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 shrink-0 text-slate-400">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input type="text" name="q" value="{{ $kataKunci }}"
                           placeholder="Cari katalog..."
                           class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                    <button type="submit"
                            class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                        Cari
                    </button>
                </div>
            </form>

            @php $hasResetKatalog = ($kataKunci !== '' || $status !== 'semua' || $urut !== 'terbaru'); @endphp
            <div class="grid {{ $hasResetKatalog ? 'grid-cols-[minmax(0,1fr)_auto]' : 'grid-cols-1' }} gap-2 w-full sm:w-auto lg:flex lg:items-center">
                <div x-data="{ open: false }" class="relative min-w-0 sm:w-auto">
                    <button type="button" @click="open = !open" aria-label="Urutkan"
                            class="flex items-center gap-2 w-full sm:w-auto h-11 bg-white border border-slate-200 rounded-full pl-4 pr-3 text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition min-w-0 sm:min-w-[190px] justify-between">
                        <span class="truncate">
                            @php
                                $sortLabels = [
                                    'terbaru' => 'Terbaru',
                                    'terlama' => 'Terlama',
                                    'nama'    => 'Nama A–Z',
                                ];
                            @endphp
                            <span class="hidden sm:inline">Urutkan: </span>{{ $sortLabels[$urut] ?? 'Terbaru' }}
                        </span>
                        <svg class="w-4 h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open" @click.outside="open = false"
                         class="absolute z-30 mt-2 left-0 lg:left-auto lg:right-0 w-full min-w-[12rem] bg-white border border-slate-200 rounded-2xl shadow-lg py-2"
                         style="display: none;">
                        @foreach (['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'nama' => 'Nama A–Z'] as $value => $label)
                            <a href="{{ route('admin.katalog.index', array_merge(request()->except('urut', 'page'), ['status' => $status, 'urut' => $value])) }}"
                               class="block w-full text-left px-5 py-2 text-sm transition
                                      {{ $urut === $value ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if ($hasResetKatalog)
                    <a href="{{ route('admin.katalog.index') }}" title="Reset filter"
                       class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 hover:text-[#6D28D9] hover:border-[#6D28D9] transition shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                    </a>
                @endif
            </div>
        </div>
    </div>

    @if (request()->hasAny(['q', 'status', 'urut']))
        <div class="mb-4 text-sm text-slate-500">
            Menampilkan <strong>{{ $katalog->total() }}</strong> katalog
            @if (request('q')) untuk pencarian "<strong>{{ request('q') }}</strong>"@endif
            .
            <a href="{{ route('admin.katalog.index') }}"
               class="text-[#6D28D9] font-semibold hover:underline ml-2">
                Reset filter
            </a>
        </div>
    @endif

    {{-- Grid Katalog --}}
    @if ($katalog->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 py-20 text-center text-slate-400">
            Tidak ada katalog pada filter ini.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            @foreach ($katalog as $k)
                @php
                    $thumbUrl = $k->thumbnail_url ? \App\Helpers\R2Helper::url($k->thumbnail_url) : null;
                @endphp
                <article class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 flex flex-col hover:border-[#6D28D9]/40 hover:shadow-md transition">

                    <div class="relative h-44 rounded-2xl border border-slate-200 bg-slate-100 flex flex-col items-center justify-center gap-1.5 text-slate-400 overflow-hidden">
                        @if ($thumbUrl)
                            <img src="{{ $thumbUrl }}" alt="{{ $k->name }}" class="absolute inset-0 w-full h-full object-cover">
                        @else
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <circle cx="8.5" cy="9.5" r="1.5"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-8 8"/>
                            </svg>
                            <span class="text-[11px] font-semibold tracking-widest">PREVIEW</span>
                        @endif

                        <span class="absolute top-3 right-3 px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $k->is_active ? 'bg-[#D5FC55] text-[#1A1A1A]' : 'bg-slate-300 text-slate-500' }}">
                            {{ $k->is_active ? 'Aktif' : 'Dinonaktifkan' }}
                        </span>
                    </div>

                    <h3 class="text-xl font-bold mt-4 {{ $k->is_active ? 'text-slate-900' : 'text-slate-500' }}">
                        {{ $k->name }}
                    </h3>
                    <p class="text-sm text-slate-500 leading-relaxed mt-2 mb-4 line-clamp-3">
                        {{ $k->description }}
                    </p>

                    <div class="border-t border-slate-200 pt-4">
                        <div class="flex items-center justify-between mb-3">
                            <p class="text-xs font-bold tracking-wider text-slate-500 uppercase">
                                @if ($k->tiers->isNotEmpty())
                                    {{ $k->tiers->count() }} Varian Tipe Paket
                                @else
                                    Harga
                                @endif
                            </p>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded
                                        {{ $k->is_active ? 'bg-lime-100 text-lime-700' : 'bg-slate-200 text-slate-500' }}">
                                {{ $k->is_active ? 'Aktif' : 'Non-Aktif' }}
                            </span>
                        </div>

                        @if ($k->tiers->isEmpty())
                            <div class="bg-lime-50 border border-lime-200 rounded-xl px-4 py-3 flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-700">Harga</span>
                                <span class="text-lg font-extrabold text-[#6D28D9]">
                                    @if ($k->price)
                                        Rp {{ number_format($k->price, 0, ',', '.') }}
                                    @else
                                        <span class="text-sm font-normal text-slate-400 italic">Belum ditentukan</span>
                                    @endif
                                </span>
                            </div>
                        @else
                            <ul class="bg-lime-50 border border-lime-200 rounded-xl px-4 py-2 divide-y divide-lime-200/50">
                                @foreach ($k->tiers as $i => $v)
                                    <li class="flex items-center justify-between py-2 text-sm">
                                        <span class="flex items-center gap-2.5 {{ $k->is_active ? 'text-slate-600' : 'text-slate-400' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $k->is_active && $i === 0 ? 'bg-[#6D28D9]' : 'bg-slate-400' }}"></span>
                                            {{ $v->name }}
                                        </span>
                                        <span class="text-base font-bold {{ $k->is_active ? 'text-[#6D28D9]' : 'text-slate-500' }}">
                                            Rp {{ number_format($v->price, 0, ',', '.') }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="border-t border-slate-200 mt-5 pt-4 flex flex-wrap items-center gap-2">
                        <a href="{{ route('admin.katalog.edit', $k->id) }}"
                           class="inline-flex items-center justify-center gap-1.5 text-xs font-semibold px-4 py-2 min-h-[38px] rounded-full border border-slate-200 bg-white text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9] transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4L19 9a2.8 2.8 0 00-4-4L4 16v4z"/>
                            </svg>
                            Edit
                        </a>

                        <button type="button"
                                @click="deleteModalOpen = true; deleteUrl = '{{ route('admin.katalog.destroy', $k->id) }}'; deleteName = {{ \Illuminate\Support\Js::from($k->name) }}"
                                class="inline-flex items-center justify-center gap-1.5 text-xs font-semibold px-4 py-2 min-h-[38px] rounded-full border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:border-red-600 hover:text-white transition shadow-sm whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Hapus</span>
                        </button>

                        <a href="{{ route('admin.katalog.tiers.index', $k->id) }}"
                           class="flex-1 min-w-[100px] min-h-[38px] inline-flex items-center justify-center gap-1.5 text-xs font-semibold px-4 py-2 rounded-full bg-[#D5FC55] text-[#1A1A1A] hover:bg-[#c5ec45] transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                            </svg>
                            Tipe
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8 pt-5 border-t border-slate-200 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-500 text-center sm:text-left">
                Menampilkan {{ $katalog->firstItem() }} - {{ $katalog->lastItem() }} dari {{ $katalog->total() }} Katalog
            </p>

            @if ($katalog->hasPages())
                @php
                    $cur = $katalog->currentPage();
                    $last = $katalog->lastPage();
                    $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                        ->filter(fn ($p) => $p >= 1 && $p <= $last)
                        ->unique()->sort()->values();
                @endphp
                <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                    <a href="{{ $katalog->previousPageUrl() ?? '#' }}" aria-label="Sebelumnya"
                       class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $katalog->onFirstPage() ? 'text-slate-300 pointer-events-none' : 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }} transition">
                        <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        <span class="hidden sm:inline">&lt; Sebelumnya</span>
                    </a>

                    @php $prevP = null; @endphp
                    @foreach ($winPages as $i)
                        @if ($prevP !== null && $i - $prevP > 1)
                            <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                        @endif
                        <a href="{{ $katalog->url($i) }}"
                           class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full text-xs sm:text-sm font-semibold shrink-0 transition
                                   {{ $i === $cur
                                       ? 'bg-[#6D28D9] text-white shadow-sm'
                                       : 'border border-slate-200 bg-white text-slate-600 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                            {{ $i }}
                        </a>
                        @php $prevP = $i; @endphp
                    @endforeach

                    <a href="{{ $katalog->nextPageUrl() ?? '#' }}" aria-label="Selanjutnya"
                       class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $katalog->hasMorePages() ? 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' : 'text-slate-300 pointer-events-none' }} transition">
                        <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        <span class="hidden sm:inline">Selanjutnya &gt;</span>
                    </a>
                </div>
            @endif
        </div>
    @endif

    <template x-teleport="body">
        <div id="delete-katalog-modal"
             x-show="deleteModalOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="deleteModalOpen = false"
             class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4"
             style="display: none;">

            <div @click.away="deleteModalOpen = false"
                 class="bg-white rounded-3xl max-w-sm w-full p-5 sm:p-6 shadow-xl space-y-4 text-center max-h-[90dvh] overflow-y-auto">
                <div class="w-14 h-14 rounded-full bg-red-50 text-red-500 flex items-center justify-center mx-auto text-2xl font-bold">
                    !
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Hapus Katalog?</h3>
                    <p class="text-sm text-slate-500 mt-1">
                        Katalog "<span class="font-semibold text-slate-800" x-text="deleteName"></span>"
                        akan dipindahkan ke Keranjang Arsip.
                    </p>
                </div>

                <form :action="deleteUrl" method="POST" class="flex items-center justify-center gap-2 pt-2">
                    @csrf
                    @method('DELETE')
                    <button type="button"
                            @click="deleteModalOpen = false"
                            class="w-1/2 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-full transition whitespace-nowrap">
                        Batal
                    </button>
                    <button type="submit"
                            class="w-1/2 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-full transition whitespace-nowrap">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </template>

</div>
@endsection