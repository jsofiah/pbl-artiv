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

                    <div class="border-t border-slate-200 mt-auto pt-3 grid grid-cols-2 gap-2">
                        <button type="button"
                                @click="$dispatch('open-toggle-modal', { action: '{{ route('admin.galeri.toggle', $item) }}', title: {{ \Illuminate\Support\Js::from($item->title) }}, isActive: {{ $item->is_active ? 'true' : 'false' }} })"
                                class="w-full inline-flex items-center justify-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-full border transition whitespace-nowrap
                                       {{ $item->is_active
                                            ? 'border-slate-200 bg-white text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]'
                                            : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-300 hover:text-emerald-600' }}">
                            @if ($item->is_active)
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.36 6.64a9 9 0 11-12.73 0M12 2v10"/>
                                </svg>
                                <span>Nonaktifkan</span>
                            @else
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Aktifkan</span>
                            @endif
                        </button>

                        <button type="button"
                                @click="$dispatch('open-delete-modal', { action: '{{ route('admin.galeri.destroy', $item) }}', title: {{ \Illuminate\Support\Js::from($item->title) }} })"
                                class="w-full inline-flex items-center justify-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-full border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:border-red-600 hover:text-white transition shadow-sm whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div x-data="{ 
            showModal: false, 
            mode: 'delete',
            formAction: '', 
            itemTitle: '' 
        }" 
        @open-delete-modal.window="mode = 'delete'; showModal = true; formAction = $event.detail.action; itemTitle = $event.detail.title"
        @open-toggle-modal.window="mode = $event.detail.isActive ? 'deactivate' : 'activate'; showModal = true; formAction = $event.detail.action; itemTitle = $event.detail.title"
        x-show="showModal" 
        x-cloak 
        class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4"
        @keydown.escape.window="showModal = false">
        
        <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-xl space-y-4 text-center max-h-[90dvh] overflow-y-auto" 
            @click.outside="showModal = false">
            
            <div class="w-14 h-14 rounded-full flex items-center justify-center mx-auto text-2xl font-bold"
                 :class="mode === 'delete' ? 'bg-red-50 text-red-500' : (mode === 'deactivate' ? 'bg-violet-50 text-[#6D28D9]' : 'bg-emerald-50 text-emerald-600')">
                !
            </div>
            
            <div>
                <h3 class="text-lg font-bold text-slate-900"
                    x-text="mode === 'delete' ? 'Hapus Item Galeri?' : (mode === 'deactivate' ? 'Nonaktifkan Item Galeri?' : 'Aktifkan Item Galeri?')"></h3>
                <p class="text-sm text-slate-500 mt-1">
                    <template x-if="mode === 'delete'">
                        <span>Item <strong class="text-slate-800" x-text="itemTitle"></strong> akan dipindahkan ke Keranjang Arsip.</span>
                    </template>
                    <template x-if="mode === 'deactivate'">
                        <span>Item <strong class="text-slate-800" x-text="itemTitle"></strong> akan dinonaktifkan dan tidak tampil di galeri publik.</span>
                    </template>
                    <template x-if="mode === 'activate'">
                        <span>Item <strong class="text-slate-800" x-text="itemTitle"></strong> akan diaktifkan dan tampil kembali di galeri publik.</span>
                    </template>
                </p>
            </div>
            
            <form :action="formAction" method="POST" class="flex items-center justify-center gap-2 pt-2">
                @csrf
                <input type="hidden" name="_method" :value="mode === 'delete' ? 'DELETE' : 'PATCH'">
                <button type="button" @click="showModal = false" 
                        class="w-1/2 py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-full transition whitespace-nowrap">
                    Batal
                </button>
                <button type="submit" 
                        class="w-1/2 py-2.5 px-4 text-white text-sm font-semibold rounded-full transition whitespace-nowrap"
                        :class="mode === 'delete' ? 'bg-red-600 hover:bg-red-700' : (mode === 'deactivate' ? 'bg-[#6D28D9] hover:bg-[#5B21B6]' : 'bg-emerald-600 hover:bg-emerald-700')"
                        x-text="mode === 'delete' ? 'Ya, Hapus' : (mode === 'deactivate' ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan')">
                </button>
            </form>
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