@extends('layouts.admin')

@section('title', 'Log Aktivitas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Log Aktivitas & Pesanan</h1>
            <p class="text-sm sm:text-base text-slate-500 mt-1.5">
                Riwayat aktivitas sistem dan perubahan status pesanan secara kronologis.
            </p>
        </div>
    </div>

    {{-- Tab Switcher --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        <a href="{{ route('admin.log.index', ['tab' => 'activity']) }}"
           wire:navigate
           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition
                  {{ $tab === 'activity'
                      ? 'bg-[#745BB8] text-white shadow-sm'
                      : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <span>Log Aktivitas</span>
            <span class="px-2 py-0.5 rounded-full text-xs {{ $tab === 'activity' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                {{ number_format($counts['activity']) }}
            </span>
        </a>

        <a href="{{ route('admin.log.index', ['tab' => 'order']) }}"
           wire:navigate
           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition
                  {{ $tab === 'order'
                      ? 'bg-[#745BB8] text-white shadow-sm'
                      : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <span>Log Pesanan</span>
            <span class="px-2 py-0.5 rounded-full text-xs {{ $tab === 'order' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                {{ number_format($counts['order']) }}
            </span>
        </a>
    </div>

    {{-- Filter & Search --}}
    <form method="GET" action="{{ route('admin.log.index') }}"
          class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
        <input type="hidden" name="tab" value="{{ $tab }}">

        <div class="relative flex-1">
            <input type="text"
                   name="search"
                   value="{{ $search }}"
                   placeholder="{{ $tab === 'order' ? 'Cari kode order, aktor, aksi, atau catatan...' : 'Cari user, aksi, target, atau deskripsi...' }}"
                   class="w-full pl-10 pr-4 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#745BB8]/30 focus:border-[#745BB8]">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 10.6 10.6Z"/>
            </svg>
        </div>

        <select name="action"
                onchange="this.form.submit()"
                class="sm:w-56 px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-[#745BB8]/30 focus:border-[#745BB8]">
            <option value="">Semua Aksi</option>
            @foreach ($actions as $act)
                <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#745BB8] hover:bg-[#5e469e] text-white text-sm font-semibold transition">
                Filter
            </button>
            @if ($search !== '' || $action !== '')
                <a href="{{ route('admin.log.index', ['tab' => $tab]) }}"
                   wire:navigate
                   class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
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

        @if ($logs->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
