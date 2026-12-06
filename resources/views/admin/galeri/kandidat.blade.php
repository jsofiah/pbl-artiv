@extends('layouts.admin')
@section('title', 'Pilih dari Order Selesai')

@section('content')
<div class="space-y-6" x-data="{ selected: [] }">
    <div class="mb-6">
        <a href="{{ route('admin.galeri.index') }}"
           class="inline-flex items-center gap-1 text-sm text-slate-500 mb-4 transition rounded-full px-3.5 py-2.5 lg:px-3 lg:py-2 bg-white border border-slate-200 hover:bg-[#D5FC55] hover:text-[#1A1A1A] hover:border-[#D5FC55]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12l7.5-7.5M3 12h18"/>
            </svg>
            Kembali ke Galeri
        </a>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Pilih File dari Order Selesai</h1>
        <p class="text-sm sm:text-base text-slate-500 mt-1.5">Centang file hasil desain yang ingin ditampilkan di galeri publik.</p>
    </div>

    @if (session('success'))
        <x-shared.alert type="success" :message="session('success')" :auto-hide="true" :duration="3000" />
    @endif
    @if (session('error'))
        <x-shared.alert type="error" :message="session('error')" :auto-hide="false" />
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="text-sm text-slate-500">
            @if ($q)
                Hasil pencarian untuk "<strong class="text-slate-700">{{ $q }}</strong>"
                · <a href="{{ route('admin.galeri.kandidat') }}" class="text-[#6D28D9] font-semibold hover:underline">Reset</a>
            @else
                Menampilkan <strong>{{ $kandidat->total() }}</strong> file kandidat
            @endif
        </div>

        {{-- [RESPONSIVE] search bar seragam h-12 di mobile --}}
        <form method="GET" action="{{ route('admin.galeri.kandidat') }}" class="w-full sm:w-[380px]">
            <div class="flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 shrink-0 text-slate-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input type="text" name="q" value="{{ $q }}"
                       placeholder="Cari nama file / order ID..."
                       class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                <button type="submit"
                        class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                    Cari
                </button>
            </div>
        </form>
    </div>

    <form method="POST" action="{{ route('admin.galeri.simpan') }}">
        @csrf

        @if ($kandidat->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 py-20 text-center">
                <div class="w-16 h-16 rounded-full bg-violet-50 text-[#6D28D9] flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <circle cx="8.5" cy="9.5" r="1.5"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-8 8"/>
                    </svg>
                </div>
                <p class="text-slate-500 mb-1">Tidak ada file kandidat.</p>
                <p class="text-sm text-slate-400">Pastikan sudah ada order berstatus <b>Selesai</b> dengan file gambar.</p>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($kandidat as $att)
                    @php
                        $order = $att->message?->conversation?->order;
                    @endphp
                    <label class="bg-white rounded-2xl border overflow-hidden cursor-pointer transition"
                        :class="selected.includes('{{ $att->id }}')
                            ? 'ring-2 ring-[#6D28D9] border-[#6D28D9]'
                            : 'border-slate-100 hover:border-[#6D28D9]/40'">
                        <input type="checkbox" name="attachment_ids[]" value="{{ $att->id }}"
                            class="sr-only" x-model="selected">

                        <div class="aspect-square bg-slate-100 overflow-hidden relative group">
                            <img src="{{ $att->preview_url }}" alt="{{ $att->file_name }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                loading="lazy">

                            <div class="absolute top-2 right-2 w-6 h-6 rounded-full border flex items-center justify-center transition-colors duration-200"
                                :class="selected.includes('{{ $att->id }}')
                                    ? 'bg-[#6D28D9] border-[#6D28D9]'
                                    : 'bg-white/90 border-slate-300'">
                                <svg class="w-3.5 h-3.5 text-white transition-opacity duration-200"
                                    :class="selected.includes('{{ $att->id }}') ? 'opacity-100' : 'opacity-0'"
                                    fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        </div>

                        <div class="p-3">
                            <p class="text-xs font-semibold text-slate-800 truncate" title="{{ $att->file_name }}">
                                {{ $att->file_name }}
                            </p>
                            <p class="text-[11px] text-slate-400 truncate mt-0.5">
                                {{ $order?->product?->name ?? 'Tanpa produk' }} · {{ $att->humanSize() }}
                            </p>
                        </div>
                    </label>
                @endforeach
            </div>

            <div class="sticky bottom-4 mt-6 bg-white rounded-2xl border border-slate-100 shadow-lg p-3.5 sm:p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <p class="text-sm text-slate-600 text-center sm:text-left">
                    <span class="font-bold text-[#6D28D9]" x-text="selected.length"></span> file dipilih
                </p>
                <button type="submit"
                        :disabled="selected.length === 0"
                        class="w-full sm:w-auto min-h-[40px] inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#6D28D9] text-white text-sm font-semibold rounded-full
                               hover:bg-[#5B21B6] disabled:opacity-40 disabled:cursor-not-allowed transition shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                    </svg>
                    Tambahkan ke Galeri
                </button>
            </div>
        @endif
    </form>

    @if ($kandidat->hasPages())
        {{-- [RESPONSIVE] pagination 1 baris rata tengah dengan windowed page numbers --}}
        @php
            $cur = $kandidat->currentPage();
            $last = $kandidat->lastPage();
            $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                ->filter(fn ($p) => $p >= 1 && $p <= $last)
                ->unique()->sort()->values();
        @endphp
        <div class="mt-8 pt-5 border-t border-slate-200 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-500 text-center sm:text-left">
                Menampilkan {{ $kandidat->firstItem() }} - {{ $kandidat->lastItem() }} dari {{ $kandidat->total() }} file
            </p>

            <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                <a href="{{ $kandidat->previousPageUrl() ?? '#' }}" aria-label="Sebelumnya"
                   class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $kandidat->onFirstPage() ? 'text-slate-300 pointer-events-none' : 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }} transition">
                    <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    <span class="hidden sm:inline">&lt; Sebelumnya</span>
                </a>

                @php $prevP = null; @endphp
                @foreach ($winPages as $i)
                    @if ($prevP !== null && $i - $prevP > 1)
                        <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                    @endif
                    <a href="{{ $kandidat->url($i) }}"
                       class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full text-xs sm:text-sm font-semibold shrink-0 transition
                               {{ $i === $cur
                                   ? 'bg-[#6D28D9] text-white shadow-sm'
                                   : 'border border-slate-200 bg-white text-slate-600 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                        {{ $i }}
                    </a>
                    @php $prevP = $i; @endphp
                @endforeach

                <a href="{{ $kandidat->nextPageUrl() ?? '#' }}" aria-label="Selanjutnya"
                   class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $kandidat->hasMorePages() ? 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' : 'text-slate-300 pointer-events-none' }} transition">
                    <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    <span class="hidden sm:inline">Selanjutnya &gt;</span>
                </a>
            </div>
        </div>
    @endif

</div>
@endsection