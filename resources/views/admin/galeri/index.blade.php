@extends('layouts.admin')
@section('title', 'Manajemen Galeri')

@section('content')

<div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Manajemen Galeri</h1>
        <p class="text-sm sm:text-base text-slate-500 mt-1.5">Pilih hasil desain terbaik dari order selesai untuk tampil di galeri publik.</p>
    </div>
    <a href="{{ route('admin.galeri.kandidat') }}"
       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-semibold px-5 py-2.5 rounded-full transition shadow-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
        </svg>
        Tambah dari Order Selesai
    </a>
</div>

@if (session('success'))
    <x-shared.alert type="success" :message="session('success')" :auto-hide="true" :duration="3000" />
@endif

@if (session('error'))
    <x-shared.alert type="error" :message="session('error')" :auto-hide="false" />
@endif

@if ($items->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-200 py-20 text-center">
        <div class="w-16 h-16 rounded-full bg-violet-50 text-[#6D28D9] flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <rect x="3" y="4" width="18" height="16" rx="2"/>
                <circle cx="8.5" cy="9.5" r="1.5"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-8 8"/>
            </svg>
        </div>
        <p class="text-slate-500 mb-1">Belum ada item galeri.</p>
        <p class="text-sm text-slate-400">Klik tombol <b>Tambah dari Order Selesai</b> di atas untuk memilih hasil desain.</p>
    </div>
@else


    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @foreach ($items as $item)
            <article class="bg-white rounded-2xl border border-slate-100 shadow-sm flex flex-col hover:border-[#6D28D9]/40 hover:shadow-md transition overflow-hidden">

                <div class="relative h-44 bg-slate-100 overflow-hidden group">
                    <img src="{{ $item->display_url }}" alt="{{ $item->title }}"
                        class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500">

                    <span class="absolute top-3 right-3 px-3 py-1 rounded-full text-xs font-semibold
                                {{ $item->is_active ? 'bg-[#D5FC55] text-[#1A1A1A]' : 'bg-slate-300 text-slate-500' }}">
                        {{ $item->is_active ? 'Aktif' : 'Dinonaktifkan' }}
                    </span>
                </div>

                <div class="p-4 flex flex-col flex-1">
                    <h3 class="text-base font-bold {{ $item->is_active ? 'text-slate-900' : 'text-slate-500' }} line-clamp-1">
                        {{ $item->title }}
                    </h3>

                    @if ($item->order?->order_code)
                        <p class="text-xs text-slate-400 mt-1">
                            Order <a href="{{ route('admin.monitoring', ['q' => $item->order->order_code]) }}"
                                     class="font-semibold text-[#6D28D9] hover:underline">
                                #{{ $item->order->order_code }}
                            </a>
                        </p>
                    @else
                        <p class="text-xs text-slate-400 mt-1">Ditambahkan manual</p>
                    @endif

                    @if ($item->product)
                        <p class="text-xs text-slate-500 mt-2 line-clamp-1">
                            {{ $item->product->name }}
                        </p>
                    @endif

                    <div class="border-t border-slate-200 mt-4 pt-3 flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.galeri.toggle', $item) }}" class="flex-1">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-full border transition
                                           {{ $item->is_active
                                                ? 'border-slate-200 bg-white text-slate-700 hover:border-amber-300 hover:text-amber-600'
                                                : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-300 hover:text-emerald-600' }}">
                                @if ($item->is_active)
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.36 6.64a9 9 0 11-12.73 0M12 2v10"/>
                                    </svg>
                                    Nonaktifkan
                                @else
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Aktifkan
                                @endif
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.galeri.destroy', $item) }}" x-data>
                            @csrf @method('DELETE')
                            <button type="button"
                                @click="$dispatch('open-delete-modal', { action: '{{ route('admin.galeri.destroy', $item) }}', title: '{{ addslashes($item->title) }}' })"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-full border border-slate-200 bg-white text-slate-700 hover:border-rose-300 hover:text-rose-600 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>
                                </svg>
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div x-data="{ 
            showModal: false, 
            formAction: '', 
            itemTitle: '' 
        }" 
        @open-delete-modal.window="showModal = true; formAction = $event.detail.action; itemTitle = $event.detail.title"
        x-show="showModal" 
        x-cloak 
        class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm"
        @keydown.escape.window="showModal = false">
        
        <div class="bg-white rounded-2xl shadow-xl max-w-sm w-full p-6 transform transition-all text-center" 
            @click.outside="showModal = false">
            
            <div class="w-16 h-16 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-4 text-red-600">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M4.93 19h14.14a2 2 0 001.74-2.97L13.74 4.03a2 2 0 00-3.48 0L3.19 16.03A2 2 0 004.93 19z"/>
                </svg>
            </div>
            
            <h3 class="text-lg font-bold text-slate-900 mb-2">Hapus Item Galeri?</h3>
            <p class="text-sm text-slate-500 mb-6">
                Anda yakin ingin menghapus <strong class="text-slate-800" x-text="itemTitle"></strong>? Tindakan ini tidak dapat dibatalkan.
            </p>
            
            <div class="flex gap-3">
                <button @click="showModal = false" 
                        class="flex-1 px-4 py-2.5 rounded-xl border-2 border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 transition">
                    Batal
                </button>
                
                <form :action="formAction" method="POST" class="flex-1">
                    @csrf 
                    @method('DELETE')
                    <button type="submit" 
                            class="w-full px-4 py-2.5 rounded-xl bg-red-500 hover:bg-red-600 text-white font-semibold transition">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="mt-8 pt-5 border-t border-slate-200 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500 text-center sm:text-left">
            Menampilkan {{ $items->firstItem() }} - {{ $items->lastItem() }} dari {{ $items->total() }} item galeri
        </p>

        @if ($items->hasPages())
            @php
                $cur = $items->currentPage();
                $last = $items->lastPage();
                $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                    ->filter(fn ($p) => $p >= 1 && $p <= $last)
                    ->unique()->sort()->values();
            @endphp
            <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                <a href="{{ $items->previousPageUrl() ?? '#' }}" aria-label="Sebelumnya"
                   class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $items->onFirstPage() ? 'text-slate-300 pointer-events-none' : 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }} transition">
                    <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    <span class="hidden sm:inline">&lt; Sebelumnya</span>
                </a>

                @php $prevP = null; @endphp
                @foreach ($winPages as $i)
                    @if ($prevP !== null && $i - $prevP > 1)
                        <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                    @endif
                    <a href="{{ $items->url($i) }}"
                       class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full text-xs sm:text-sm font-semibold shrink-0 transition
                               {{ $i === $cur
                                   ? 'bg-[#6D28D9] text-white shadow-sm'
                                   : 'border border-slate-200 bg-white text-slate-600 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                        {{ $i }}
                    </a>
                    @php $prevP = $i; @endphp
                @endforeach

                <a href="{{ $items->nextPageUrl() ?? '#' }}" aria-label="Selanjutnya"
                   class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $items->hasMorePages() ? 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' : 'text-slate-300 pointer-events-none' }} transition">
                    <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    <span class="hidden sm:inline">Selanjutnya &gt;</span>
                </a>
            </div>
        @endif
    </div>
@endif

@endsection