@extends('layouts.admin')

@section('title', 'Log Aktivitas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Log Aktivitas &amp; Pesanan</h1>
            <p class="text-sm sm:text-base text-slate-500 mt-1.5">
                Riwayat aktivitas sistem dan perubahan status pesanan secara kronologis.
            </p>
        </div>
    </div>

    {{-- Toolbar: Tab + Search + Filter Aksi + Reset (Acuan: Manajemen Katalog) --}}
    <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center lg:justify-between gap-3">
        <div class="order-3 lg:order-none flex items-center gap-2 flex-wrap">
            @php
                $logTabs = [
                    'activity' => ['label' => 'Log Aktivitas', 'count' => $counts['activity']],
                    'order'    => ['label' => 'Log Pesanan',   'count' => $counts['order']],
                ];
            @endphp

            @foreach ($logTabs as $key => $cfg)
                <a href="{{ route('admin.log.index', ['tab' => $key]) }}"
                   wire:navigate
                   class="px-4 py-2 rounded-full text-sm font-semibold border transition
                          {{ $tab === $key
                              ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm'
                              : 'bg-white border-slate-300 text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                    {{ $cfg['label'] }}
                    <span class="ml-1.5 inline-block rounded-full px-1.5 py-0.5 text-[10px] font-bold
                                 {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                        {{ number_format($cfg['count']) }}
                    </span>
                </a>
            @endforeach
        </div>

        <div class="order-1 lg:order-none flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-2 w-full lg:w-auto lg:ml-auto">
            <form method="GET" action="{{ route('admin.log.index') }}" class="w-full sm:w-[380px]">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if ($action !== '')
                    <input type="hidden" name="action" value="{{ $action }}">
                @endif
                <div class="flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 shrink-0 text-slate-400">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="{{ $tab === 'order' ? 'Cari kode order, aktor, aksi, atau catatan...' : 'Cari user, aksi, target, atau deskripsi...' }}"
                           class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                    <button type="submit"
                            class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                        Cari
                    </button>
                </div>
            </form>

            @php $hasResetLog = ($search !== '' || $action !== ''); @endphp
            <div class="grid {{ $hasResetLog ? 'grid-cols-[minmax(0,1fr)_auto]' : 'grid-cols-1' }} gap-2 w-full sm:w-auto lg:flex lg:items-center">
                <div x-data="{ open: false }" class="relative min-w-0 sm:w-auto">
                    <button type="button" @click="open = !open" aria-label="Filter Aksi"
                            class="flex items-center gap-2 w-full sm:w-auto h-11 bg-white border border-slate-200 rounded-full pl-4 pr-3 text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition min-w-0 sm:min-w-[190px] justify-between">
                        <span class="truncate">
                            <span class="hidden sm:inline">Aksi: </span>{{ $action !== '' ? $action : 'Semua Aksi' }}
                        </span>
                        <svg class="w-4 h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open" @click.outside="open = false"
                         class="absolute z-30 mt-2 left-0 lg:left-auto lg:right-0 w-full min-w-[13rem] max-h-72 overflow-y-auto bg-white border border-slate-200 rounded-2xl shadow-lg py-2"
                         style="display: none;">
                        <a href="{{ route('admin.log.index', array_filter(['tab' => $tab, 'search' => $search !== '' ? $search : null])) }}"
                           wire:navigate
                           class="block w-full text-left px-5 py-2 text-sm transition
                                  {{ $action === '' ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                            Semua Aksi
                        </a>
                        @foreach ($actions as $act)
                            <a href="{{ route('admin.log.index', array_filter(['tab' => $tab, 'search' => $search !== '' ? $search : null, 'action' => $act])) }}"
                               wire:navigate
                               class="block w-full text-left px-5 py-2 text-sm transition truncate
                                      {{ $action === $act ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]' }}">
                                {{ $act }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if ($hasResetLog)
                    <a href="{{ route('admin.log.index', ['tab' => $tab]) }}"
                       wire:navigate
                       title="Reset filter"
                       class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 hover:text-[#6D28D9] hover:border-[#6D28D9] transition shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">{{ $tab === 'order' ? 'Aktor' : 'User' }}</th>
                        <th class="px-5 py-3.5">Aksi</th>
                        @if ($tab === 'order')
                            <th class="px-5 py-3.5">Pesanan</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Catatan</th>
                        @else
                            <th class="px-5 py-3.5">Target</th>
                            <th class="px-5 py-3.5">Deskripsi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500">
                                <div class="font-medium text-slate-700">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y') }}</div>
                                <div>{{ $log->created_at?->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</div>
                            </td>

                            @if ($tab === 'order')
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-800">{{ $log->actor?->full_name ?? 'Sistem' }}</div>
                                    @if ($log->actor?->role)
                                        <span class="text-[11px] text-slate-400 capitalize">{{ $log->actor->role }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-violet-50 text-[#745BB8]">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs font-semibold text-slate-700">
                                    {{ $log->order?->order_code ?? '-' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if ($log->status)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 text-slate-700">
                                            {{ $log->status }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 max-w-md">
                                    {{ $log->note ?: '-' }}
                                </td>
                            @else
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-800">{{ $log->user?->full_name ?? 'Sistem' }}</div>
                                    @if ($log->user?->role)
                                        <span class="text-[11px] text-slate-400 capitalize">{{ $log->user->role }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-violet-50 text-[#745BB8]">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500">
                                    @if ($log->target_type)
                                        <span class="font-semibold text-slate-700">{{ $log->target_type }}</span>
                                        @if ($log->target_id)
                                            <span class="block font-mono text-[11px] text-slate-400 truncate max-w-[140px]" title="{{ $log->target_id }}">
                                                {{ $log->target_id }}
                                            </span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 max-w-md">
                                    {{ $log->description ?: '-' }}
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $tab === 'order' ? 6 : 5 }}" class="px-5 py-12 text-center text-slate-400">
                                Tidak ada data log yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-5 border-t border-slate-200 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between p-4">
            <p class="text-sm text-slate-500 text-center sm:text-left">
                Menampilkan {{ $logs->firstItem() ?? 0 }} - {{ $logs->lastItem() ?? 0 }} dari
                {{ $logs->total() }} data
            </p>

            @if ($logs->hasPages())
                @php
                    $cur = $logs->currentPage();
                    $last = $logs->lastPage();
                    $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                        ->filter(fn ($p) => $p >= 1 && $p <= $last)
                        ->unique()->sort()->values();
                @endphp
                <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                    <a href="{{ $logs->previousPageUrl() ?? '#' }}" aria-label="Sebelumnya"
                       class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $logs->onFirstPage() ? 'text-slate-300 pointer-events-none' : 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }} transition">
                        <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        <span class="hidden sm:inline">&lt; Sebelumnya</span>
                    </a>
                    @php $prevP = null; @endphp
                    @foreach ($winPages as $i)
                        @if ($prevP !== null && $i - $prevP > 1)
                            <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                        @endif
                        <a href="{{ $logs->url($i) }}"
                           class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full text-xs sm:text-sm font-semibold shrink-0 transition
                                  {{ $i === $cur
                                      ? 'bg-[#6D28D9] text-white shadow-sm'
                                      : 'border border-slate-200 bg-white text-slate-600 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                            {{ $i }}
                        </a>
                        @php $prevP = $i; @endphp
                    @endforeach
                    <a href="{{ $logs->nextPageUrl() ?? '#' }}" aria-label="Selanjutnya"
                       class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $logs->hasMorePages() ? 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' : 'text-slate-300 pointer-events-none' }} transition">
                        <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        <span class="hidden sm:inline">Selanjutnya &gt;</span>
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
