@extends('layouts.designer')

@section('title', 'Pekerjaan Saya')

@section('content')
<div>
    <div class="mb-6">
        <div class="min-w-0">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Pekerjaan Saya</h1>
            <p class="text-slate-500 mt-1.5 text-sm sm:text-base">
                Daftar pesanan aktif yang sedang kamu kerjakan dan belum selesai.
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('designer.pekerjaan.index') }}" class="mb-6">
        <div class="flex flex-wrap items-center gap-3">

        <div class="w-full sm:flex-1 min-w-0 sm:min-w-[280px] flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm focus-within:border-[#6D28D9] transition-colors duration-200">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 shrink-0 text-slate-400">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
            <input type="text" name="q" value="{{ $kataKunci }}"
                placeholder="Cari order code, layanan, atau customer..."
                class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
            <button type="submit"
                    class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                Cari
            </button>
        </div>

            @if ($kataKunci !== '')
                <a href="{{ route('designer.pekerjaan.index') }}" title="Reset filter"
                class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 hover:text-[#6D28D9] hover:border-[#6D28D9] transition shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </a>
            @endif
        </div>

        <div class="mt-4 flex items-center">
            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-violet-100 bg-violet-50 text-[#6D28D9] text-sm font-semibold">
                <span class="h-2 w-2 rounded-full bg-[#6D28D9]"></span>
                Aktif: {{ $totalDikerjakan }}
            </span>
        </div>
    </form>

    @if ($kataKunci !== '')
        <div class="mb-4 text-sm text-slate-500">
            Menampilkan <strong>{{ $pekerjaan->total() }}</strong> pekerjaan
            untuk pencarian "<strong>{{ $kataKunci }}</strong>".
            <a href="{{ route('designer.pekerjaan.index') }}"
                class="text-[#6D28D9] font-semibold hover:underline ml-2">
                Reset filter
            </a>
        </div>
    @endif

    @if ($pekerjaan->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-100 px-4 py-12 sm:py-20 text-center">
            <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-violet-50">
                <svg class="h-8 w-8 text-[#6D28D9]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2h7m4-5h6m-3-3v6"/>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-slate-900">
                {{ $kataKunci !== '' ? 'Tidak Ada Hasil' : 'Belum Ada Pekerjaan Aktif' }}
            </h3>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                @if ($kataKunci !== '')
                    Tidak ada pekerjaan yang cocok dengan filter kamu. Coba ubah kata kunci atau reset filter.
                @else
                    Pekerjaan yang belum selesai akan muncul di sini.
                @endif
            </p>
            @if ($kataKunci !== '')
                <a href="{{ route('designer.pekerjaan.index') }}"
                    class="mt-5 inline-flex items-center gap-2 rounded-full bg-[#D5FC55] px-5 py-2.5 text-sm font-bold text-neutral-900 hover:bg-[#c5ec45] transition">
                    Reset Filter
                </a>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            @foreach ($pekerjaan as $order)
                <x-designer.card :order="$order" context="default">
                    <x-slot:action>
                        <a href="{{ route('designer.pekerjaan.show', $order->id) }}"
                        class="w-full inline-flex items-center justify-center gap-1.5 border border-slate-200 hover:bg-[#D5FC55] hover:text-[#1A1A1A] text-slate-700 text-sm font-semibold rounded-full py-2.5 transition">
                            Lihat Pekerjaan
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/>
                            </svg>
                        </a>
                    </x-slot:action>
                </x-designer.card>
            @endforeach
        </div>

        @if ($pekerjaan->total() > 0)
            <nav class="mt-8 flex flex-col items-center gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between" aria-label="Pagination">
                
                <div class="text-sm text-slate-500 text-center sm:text-left">
                    Menampilkan {{ $pekerjaan->firstItem() }} &ndash; {{ $pekerjaan->lastItem() }} dari <span class="font-semibold text-slate-700">{{ $pekerjaan->total() }}</span> Pekerjaan
                </div>

                @php
                    $cur = $pekerjaan->currentPage();
                    $last = $pekerjaan->lastPage();
                    $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                        ->filter(fn ($p) => $p >= 1 && $p <= $last)
                        ->unique()->sort()->values();
                @endphp
                <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                    @if ($pekerjaan->onFirstPage())
                        <span aria-disabled="true" aria-label="Sebelumnya" class="inline-flex items-center justify-center gap-1 rounded-full bg-slate-100 w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-slate-400 cursor-not-allowed shrink-0 whitespace-nowrap">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $pekerjaan->previousPageUrl() }}" aria-label="Sebelumnya" class="inline-flex items-center justify-center gap-1 rounded-full bg-white border border-slate-200 w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-slate-700 transition hover:border-[#6D28D9] hover:text-[#6D28D9] shrink-0 whitespace-nowrap">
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
                                <a href="{{ $pekerjaan->url($page) }}" class="flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-600 transition hover:border-[#6D28D9] hover:text-[#6D28D9] shrink-0">{{ $page }}</a>
                            @endif
                            @php $prevP = $page; @endphp
                        @endforeach
                    </div>

                    @if ($pekerjaan->hasMorePages())
                        <a href="{{ $pekerjaan->nextPageUrl() }}" aria-label="Selanjutnya" class="inline-flex items-center justify-center gap-1 rounded-full bg-white border border-slate-200 w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-slate-700 transition hover:border-[#6D28D9] hover:text-[#6D28D9] shrink-0 whitespace-nowrap">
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
    @endif

</div>
@endsection