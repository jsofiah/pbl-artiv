@extends('layouts.admin')

@section('title', 'Keranjang Arsip')

@section('content')
<div class="space-y-6">

    {{-- Header Halaman (Acuan: Manajemen Harga Express) --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Keranjang Arsip</h1>
            <p class="text-sm sm:text-base text-slate-500 mt-1.5">
                Kelola data yang telah dihapus sementara per kategori.
            </p>
        </div>

        <div class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-slate-700 rounded-full bg-white border border-slate-200 shadow-sm shrink-0">
            <span class="w-2 h-2 rounded-full {{ $totalArchived > 0 ? 'bg-[#6D28D9]' : 'bg-slate-300' }}"></span>
            <span>Total Arsip</span>
            <span class="ml-1 inline-block rounded-full px-2 py-0.5 text-xs font-bold {{ $totalArchived > 0 ? 'bg-[#6D28D9]/10 text-[#6D28D9]' : 'bg-slate-100 text-slate-600' }}">
                {{ number_format($totalArchived) }}
            </span>
        </div>
    </div>

    {{-- Flash Alert --}}
    @if(session('success'))
        <div class="px-4 py-3 mb-4 text-sm font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 font-bold">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="px-4 py-3 mb-4 text-sm font-medium text-red-700 bg-red-50 border border-red-200 rounded-xl flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-500 font-bold">&times;</button>
        </div>
    @endif

    {{-- Toolbar: Tab Kategori + Pencarian + Tombol Reset/Refresh (Acuan: Manajemen Harga Express) --}}
    <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center lg:justify-between gap-3 mb-6">
        <div class="order-2 lg:order-none flex items-center gap-2 flex-wrap">
            @foreach ($tabs as $key => $cfg)
                @php $isActive = $tab === $key; @endphp
                <a href="{{ route('admin.keranjang-arsip.index', ['tab' => $key]) }}"
                   wire:navigate
                   class="px-4 py-2 rounded-full text-sm font-semibold border transition {{ $isActive ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' : 'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                    {{ $cfg['label'] }}
                    <span class="ml-1.5 inline-block rounded-full px-1.5 py-0.5 text-[11px] font-bold {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                        {{ number_format($counts[$key] ?? 0) }}
                    </span>
                </a>
            @endforeach
        </div>

        <div class="order-1 lg:order-none flex items-center gap-2 w-full lg:w-auto lg:ml-auto">
            <form action="{{ route('admin.keranjang-arsip.index') }}" method="GET" class="flex-1 min-w-0 sm:flex-none sm:w-[320px]">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 shrink-0 text-slate-400">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input type="text"
                           name="q"
                           value="{{ $search }}"
                           placeholder="Cari di {{ strtolower($tabConfig['label']) }}..."
                           class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                    <button type="submit"
                            class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                        Cari
                    </button>
                </div>
            </form>

            <a href="{{ route('admin.keranjang-arsip.index', ['tab' => $tab]) }}"
               wire:navigate
               title="{{ $search !== '' ? 'Reset filter' : 'Muat ulang' }}"
               class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 hover:text-[#6D28D9] hover:border-[#6D28D9] transition shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
            </a>
        </div>
    </div>

    {{-- Tabel Konsisten untuk Semua Kategori --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left border-separate border-spacing-0">
                <thead>
                    <tr class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="sticky left-0 z-20 bg-slate-50 border-b border-slate-100 py-3.5 px-3 sm:px-5 w-14 text-center">No</th>
                        @foreach ($tabConfig['columns'] as $col)
                            <th class="border-b border-slate-100 py-3.5 px-4">{{ $col['label'] }}</th>
                        @endforeach
                        <th class="border-b border-slate-100 py-3.5 px-4 text-right w-56">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-slate-700">
                    @forelse ($items as $index => $item)
                        @php
                            $rowNum = $items->firstItem() + $index;
                            $isSelfDeleted = $tab === 'akun'
                                && $item->full_name === 'User Dihapus'
                                && str_starts_with((string) $item->email, 'deleted-')
                                && str_ends_with((string) $item->email, '@deleted.local');
                        @endphp
                        <tr class="group hover:bg-slate-50/80 transition">
                            <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 border-b border-slate-100 py-3.5 px-3 sm:px-5 text-center text-xs font-medium text-slate-400">
                                {{ str_pad((string) $rowNum, 2, '0', STR_PAD_LEFT) }}
                            </td>

                            @foreach ($tabConfig['columns'] as $col)
                                @php
                                    $key  = $col['key'];
                                    $type = $col['type'] ?? 'text';
                                    $val  = $item->{$key} ?? null;
                                @endphp
                                <td class="border-b border-slate-100 py-3.5 px-4">
                                    @if ($type === 'image')
                                        <div class="w-12 h-12 rounded-xl bg-slate-100 overflow-hidden border border-slate-200/70 flex items-center justify-center shrink-0">
                                            @if ($val)
                                                <img src="{{ $val }}" alt="{{ $item->{$tabConfig['name_column']} ?? 'Preview' }}" class="w-full h-full object-cover">
                                            @else
                                                <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                                    <rect x="3" y="4" width="18" height="16" rx="2"/>
                                                    <circle cx="8.5" cy="9.5" r="1.5"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 16l-5-5-8 8"/>
                                                </svg>
                                            @endif
                                        </div>
                                    @elseif ($type === 'currency')
                                        @if ($val !== null)
                                            <span class="font-bold text-slate-900">Rp {{ number_format((float) $val, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    @elseif ($type === 'boolean')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $val ? 'bg-[#6D28D9]/10 text-[#5B21B6]' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $val ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    @elseif ($type === 'badge')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#6D28D9]/10 text-[#5B21B6] capitalize">
                                            {{ $val ?? '-' }}
                                        </span>
                                    @elseif ($type === 'relation')
                                        @php
                                            $relName  = $col['relation'];
                                            $relField = $col['relation_field'] ?? 'name';
                                            $prefix   = $col['prefix'] ?? '';
                                            $related  = $item->{$relName};
                                            $relValue = $related?->{$relField};
                                        @endphp
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-medium text-slate-800">
                                                {{ $relValue ? $prefix . $relValue : '-' }}
                                            </span>
                                            @if ($related && method_exists($related, 'trashed') && $related->trashed())
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                    Induk diarsipkan
                                                </span>
                                            @endif
                                        </div>
                                    @elseif ($type === 'datetime')
                                        @if ($val)
                                            <div class="text-xs text-slate-700 font-medium whitespace-nowrap">{{ $val->timezone('Asia/Jakarta')->format('d M Y') }}</div>
                                            <div class="text-[11px] text-slate-400 whitespace-nowrap">{{ $val->timezone('Asia/Jakarta')->format('H:i') }} WIB</div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    @else
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="{{ $key === $tabConfig['name_column'] ? 'font-bold text-slate-900' : 'text-slate-600' }}">
                                                {{ $val !== null && $val !== '' ? $val : '-' }}
                                            </span>
                                            @if ($isSelfDeleted && $key === 'full_name')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                    Hapus Mandiri
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @endforeach

                            <td class="border-b border-slate-100 py-3.5 px-4 whitespace-nowrap text-right">
                                @include('admin.keranjang-arsip.partials.actions', [
                                    'tab'           => $tab,
                                    'tabConfig'     => $tabConfig,
                                    'item'          => $item,
                                    'isSelfDeleted' => $isSelfDeleted,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($tabConfig['columns']) + 2 }}" class="py-12 px-4 text-center text-slate-400">
                                <p class="text-sm font-medium text-slate-500">Tidak ada data di arsip {{ strtolower($tabConfig['label']) }}.</p>
                                @if ($search !== '')
                                    <p class="text-xs text-slate-400 mt-1">Coba ubah atau reset kata kunci pencarian.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination (Acuan: Manajemen Harga Express) --}}
    @if ($items->total() > 0)
        @php
            $cur = $items->currentPage();
            $last = $items->lastPage();
            $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                ->filter(fn ($p) => $p >= 1 && $p <= $last)
                ->unique()->sort()->values();
        @endphp
        <div class="mt-8 pt-5 border-t border-slate-200 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-slate-500 text-center sm:text-left">
                Menampilkan {{ $items->firstItem() }} - {{ $items->lastItem() }} dari {{ $items->total() }} data
            </p>
            @if ($items->hasPages())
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

</div>
@endsection
