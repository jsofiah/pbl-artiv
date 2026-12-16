@extends('layouts.admin')

@section('title', 'Manajemen Harga Express')

@section('content')
<div class="space-y-6" x-data="{ 
    currentTab: 'semua',
    createModalOpen: false,
    deleteModalOpen: false,
    deleteUrl: ''
}">

    {{-- Header Halaman --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Manajemen Harga Express</h1>
            <p class="text-sm sm:text-base text-slate-500 mt-1.5">Kelola opsi tambahan biaya pengerjaan kilat (express) untuk customer.</p>
        </div>
        <button type="button" 
                @click="createModalOpen = true"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white rounded-full bg-[#6D28D9] hover:bg-[#5B21B6] transition shadow-sm shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            Tambah Harga Express
        </button>
    </div>

    @if(session('success'))
        <div class="px-4 py-3 mb-4 text-sm font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 font-bold">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="px-4 py-3 mb-4 text-sm font-medium text-red-700 bg-red-50 border border-red-200 rounded-xl flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button onclick="this.parentElement.remove()" class="text-red-500 font-bold">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="px-4 py-3 mb-4 text-sm font-medium text-red-700 bg-red-50 border border-red-200 rounded-xl space-y-1">
            <p class="font-bold">Gagal Menyimpan Data:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center lg:justify-between gap-3 mb-6">
        <div class="order-2 lg:order-none flex items-center gap-2 flex-wrap">
            <button type="button" @click="currentTab = 'semua'"
                    class="px-4 py-2 rounded-full text-sm font-semibold border transition"
                    :class="currentTab === 'semua' ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' : 'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]'">
                Semua
                <span class="ml-1.5 inline-block rounded-full px-1.5 py-0.5 text-[11px] font-bold" :class="currentTab === 'semua' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">
                    {{ $stats['semua'] }}
                </span>
            </button>
            <button type="button" @click="currentTab = 'aktif'"
                    class="px-4 py-2 rounded-full text-sm font-semibold border transition"
                    :class="currentTab === 'aktif' ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' : 'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]'">
                Aktif
                <span class="ml-1.5 inline-block rounded-full px-1.5 py-0.5 text-[11px] font-bold" :class="currentTab === 'aktif' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">
                    {{ $stats['aktif'] }}
                </span>
            </button>
            <button type="button" @click="currentTab = 'nonaktif'"
                    class="px-4 py-2 rounded-full text-sm font-semibold border transition"
                    :class="currentTab === 'nonaktif' ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' : 'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]'">
                Dinonaktifkan
                <span class="ml-1.5 inline-block rounded-full px-1.5 py-0.5 text-[11px] font-bold" :class="currentTab === 'nonaktif' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">
                    {{ $stats['nonaktif'] }}
                </span>
            </button>
        </div>

        <div class="order-1 lg:order-none flex items-center gap-2 w-full lg:w-auto lg:ml-auto">
            <form action="{{ route('admin.harga-express.index') }}" method="GET" class="flex-1 min-w-0 sm:flex-none sm:w-[320px]">
                <div class="flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 shrink-0 text-slate-400">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama paket..."
                           class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                    <button type="submit" class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                        Cari
                    </button>
                </div>
            </form>
            
            @if($search !== '')
                <a href="{{ route('admin.harga-express.index') }}" title="Reset filter"
                   class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 hover:text-[#6D28D9] hover:border-[#6D28D9] transition shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </a>
            @endif
        </div>
    </div>

    {{-- Grid Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($expressFees as $item)
            <form action="{{ route('admin.harga-express.update', $item->id) }}" method="POST"
                  x-data="{ 
                      editing: false, 
                      isActive: {{ $item->is_active ? 'true' : 'false' }}
                  }" 
                  x-show="currentTab === 'semua' || (currentTab === 'aktif' && isActive) || (currentTab === 'nonaktif' && !isActive)"
                  x-transition:enter="transition ease-out duration-150"
                  x-transition:enter-start="opacity-0 scale-95"
                  x-transition:enter-end="opacity-100 scale-100"
                  class="bg-white rounded-2xl border border-slate-100 shadow-sm hover:border-[#6D28D9]/40 p-5 transition flex flex-col justify-between">
                @csrf
                @method('PUT')

                <input type="hidden" name="is_active" :value="isActive ? '1' : '0'">

                <div class="space-y-4 flex-1 flex flex-col justify-between">
                    
                    {{-- Header Card --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-full transition-colors duration-200 flex items-center justify-center shrink-0"
                                 :class="isActive ? 'bg-[#6D28D9]/10 text-[#6D28D9]' : 'bg-slate-100 text-slate-400'">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>

                            <h3 class="text-base font-bold text-slate-900 truncate" title="{{ $item->name }}">
                                {{ $item->name }}
                            </h3>
                        </div>

                        <span x-show="!editing" 
                              class="px-2.5 py-1 rounded-full text-sm font-semibold shrink-0 transition-colors duration-200"
                              :class="isActive ? 'bg-[#6D28D9]/10 text-[#5B21B6]' : 'bg-slate-100 text-slate-500'"
                              x-text="isActive ? 'Aktif' : 'Nonaktif'">
                        </span>

                        {{-- Mode Edit: Badge Toggle Status --}}
                        <button x-show="editing" 
                                x-cloak 
                                type="button" 
                                @click="isActive = !isActive" 
                                class="px-2.5 py-1 rounded-full text-sm font-semibold shrink-0 transition-all cursor-pointer hover:scale-105 active:scale-95"
                                :class="isActive ? 'bg-[#6D28D9]/10 text-[#5B21B6]' : 'bg-slate-100 text-slate-500'"
                                title="Klik untuk merubah status">
                            <span x-text="isActive ? 'Aktif' : 'Nonaktif'"></span>
                        </button>
                    </div>

                    {{-- Box Biaya Tambahan --}}
                    <div class="bg-slate-50/80 rounded-xl p-4 border border-slate-100/80 space-y-1">
                        <span class="text-sm font-bold tracking-wider text-slate-400 uppercase">Biaya Tambahan</span>
                        
                        {{-- Mode Normal --}}
                        <div x-show="!editing" class="text-2xl font-extrabold text-slate-900">
                            Rp {{ number_format($item->fee, 0, ',', '.') }}
                        </div>

                        {{-- Mode Edit: Langsung Ketik Angka --}}
                        <div x-show="editing" x-cloak class="flex items-center gap-1">
                            <span class="text-2xl font-extrabold text-slate-900 select-none">Rp</span>
                            <input type="number" 
                                   step="1"
                                   name="fee" 
                                   value="{{ (int) $item->fee }}" 
                                   min="0" 
                                   required
                                   onkeydown="if(['e','E','+','-','.',','].includes(event.key)) event.preventDefault();"
                                   class="w-full bg-transparent border-0 p-0 text-2xl font-extrabold text-slate-900 focus:ring-0 focus:outline-none border-b border-[#6D28D9] border-dashed [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                        </div>
                    </div>

                    <div class="pt-2">
                        <div x-show="!editing" class="flex items-center gap-2 w-full">
                            <button type="button" 
                                    @click="editing = true"
                                    class="w-1/2 py-2 px-3 bg-white border border-slate-200 hover:bg-violet-50 hover:border-[#6D28D9] hover:text-[#6D28D9] text-slate-700 font-semibold text-sm rounded-full transition flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                                <span>Edit</span>
                            </button>

                            <button type="button" 
                                    @click="deleteModalOpen = true; deleteUrl = '{{ route('admin.harga-express.destroy', $item->id) }}'"
                                    class="w-1/2 py-2 px-3 bg-red-50 border border-red-200 hover:bg-red-600 hover:border-red-600 hover:text-white text-red-600 font-semibold text-sm rounded-full transition flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                <span>Hapus</span>
                            </button>
                        </div>

                        <div x-show="editing" x-cloak class="flex items-center gap-2 w-full">
                            <button type="button" 
                                    @click="editing = false; isActive = {{ $item->is_active ? 'true' : 'false' }}"
                                    class="w-1/2 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm rounded-full transition">
                                Batal
                            </button>
                            <button type="submit" 
                                    class="w-1/2 py-2 bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-bold text-sm rounded-full shadow-sm transition">
                                Simpan
                            </button>
                        </div>
                    </div>

                </div>
            </form>
        @empty
            <div class="col-span-full py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-100">
                Tidak ada data harga express ditemukan.
            </div>
        @endforelse
    </div>

    @if ($expressFees->hasPages())
        @php
            $cur = $expressFees->currentPage();
            $last = $expressFees->lastPage();
            $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                ->filter(fn ($p) => $p >= 1 && $p <= $last)
                ->unique()->sort()->values();
        @endphp
        <div class="mt-8 pt-5 border-t border-slate-200 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-500 text-center sm:text-left">
                Menampilkan {{ $expressFees->firstItem() }} - {{ $expressFees->lastItem() }} dari {{ $expressFees->total() }} data
            </p>
            <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                <a href="{{ $expressFees->previousPageUrl() ?? '#' }}" aria-label="Sebelumnya"
                    class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $expressFees->onFirstPage() ? 'text-slate-300 pointer-events-none' : 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }} transition">
                    <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    <span class="hidden sm:inline">&lt; Sebelumnya</span>
                </a>
                @php $prevP = null; @endphp
                @foreach ($winPages as $i)
                    @if ($prevP !== null && $i - $prevP > 1)
                        <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                    @endif
                    <a href="{{ $expressFees->url($i) }}"
                        class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full text-xs sm:text-sm font-semibold shrink-0 transition
                                {{ $i === $cur
                                    ? 'bg-[#6D28D9] text-white shadow-sm'
                                    : 'border border-slate-200 bg-white text-slate-600 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                        {{ $i }}
                    </a>
                    @php $prevP = $i; @endphp
                @endforeach
                <a href="{{ $expressFees->nextPageUrl() ?? '#' }}" aria-label="Selanjutnya"
                    class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $expressFees->hasMorePages() ? 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' : 'text-slate-300 pointer-events-none' }} transition">
                    <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    <span class="hidden sm:inline">Selanjutnya &gt;</span>
                </a>
            </div>
        </div>
    @endif

    <template x-teleport="body">
        <div x-show="createModalOpen" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6"
             style="display: none;">
            
            <div @click.away="createModalOpen = false" class="bg-white rounded-3xl max-w-md w-full p-4 sm:p-6 shadow-2xl space-y-5 max-h-[90dvh] overflow-y-auto">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <h3 class="text-lg font-bold text-slate-900">Tambah Harga Express</h3>
                    <button @click="createModalOpen = false" class="w-10 h-10 sm:w-auto sm:h-auto flex items-center justify-center rounded-full text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('admin.harga-express.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Durasi Pengerjaan (Hari)</label>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                            <input type="number" 
                                   step="1"
                                   name="name" 
                                   required 
                                   min="1" 
                                   placeholder="1"
                                   onkeydown="if(['e','E','+','-','.',','].includes(event.key)) event.preventDefault();"
                                   class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:bg-white focus:border-[#6D28D9] focus:ring-[#6D28D9] transition [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <span class="text-sm font-semibold text-slate-700 shrink-0">Hari</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Biaya Tambahan (Rp)</label>
                        <input type="number" 
                               step="1"
                               name="fee" 
                               required 
                               min="0" 
                               placeholder="50000"
                               onkeydown="if(['e','E','+','-','.',','].includes(event.key)) event.preventDefault();"
                               class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:bg-white focus:border-[#6D28D9] focus:ring-[#6D28D9] transition [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_active" id="create_is_active" value="1" checked
                               class="rounded text-[#6D28D9] focus:ring-[#6D28D9] border-slate-300">
                        <label for="create_is_active" class="text-sm font-semibold text-slate-700 cursor-pointer">Aktifkan opsi ini langsung</label>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="createModalOpen = false" class="w-full sm:w-auto min-h-[40px] px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-full transition">
                            Batal
                        </button>
                        <button type="submit" class="w-full sm:w-auto min-h-[40px] px-5 py-2.5 bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-semibold rounded-full transition shadow-sm">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <template x-teleport="body">
        <div x-show="deleteModalOpen" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4"
             style="display: none;">
            
            <div @click.away="deleteModalOpen = false" class="bg-white rounded-3xl max-w-sm w-full p-5 sm:p-6 shadow-xl space-y-4 text-center max-h-[90dvh] overflow-y-auto">
                <div class="w-14 h-14 rounded-full bg-red-50 text-red-500 flex items-center justify-center mx-auto text-2xl font-bold">!</div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Hapus Harga Express?</h3>
                    <p class="text-sm text-slate-500 mt-1">Data akan dipindahkan ke Keranjang Arsip jika belum terikat pesanan.</p>
                </div>
                
                <form :action="deleteUrl" method="POST" class="flex items-center justify-center gap-2 pt-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="deleteModalOpen = false" class="w-1/2 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-full transition">
                        Batal
                    </button>
                    <button type="submit" class="w-1/2 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-full transition">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </template>

</div>
@endsection