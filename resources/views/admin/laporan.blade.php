@extends('layouts.admin')

@section('title', 'Laporan Transaksi')
@section('title', 'Laporan Transaksi')

@section('content')
<div class="space-y-6" x-data="{ openCustomModal: false }">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-2">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Laporan Transaksi</h1>
            <p class="text-sm sm:text-base text-slate-500 mt-1.5">Unduh laporan pendapatan dan transaksi ARTIV dalam berbagai format.</p>
        </div>
    </div>

    {{-- Daftar Kartu Laporan Per Tahun --}}
    @foreach ($monthsByYear as $year => $months)
        <div class="space-y-3">
            
            {{-- Header Tahun & Tombol Atur Periode (Sejajar) --}}
            <div class="flex items-center justify-between gap-3 flex-wrap px-1">
                <h2 class="text-lg font-bold text-slate-900 tracking-tight">
                    {{ $year }}
                </h2>

                @if ($loop->first)
                    <button @click="openCustomModal = true" 
                            type="button" 
                            class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 hover:border-[#6D28D9] hover:text-[#6D28D9] text-slate-700 text-sm font-medium rounded-full shadow-sm transition">
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        Atur Periode
                    </button>
                @endif
            </div>

            <div class="space-y-2">
                @foreach ($months as $m)
                    <div class="bg-white rounded-xl border border-gray-200/80 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4 hover:shadow-sm transition-all">
                        
                        {{-- Nama Bulan --}}
                        <div>
                            <h3 class="text-base font-bold text-gray-800">
                                {{ $m['name'] }}
                            </h3>
                        </div>

                        <form action="{{ route('admin.laporan.export') }}" method="POST" class="flex items-center gap-3 flex-wrap">
                            @csrf
                            <input type="hidden" name="start_date" value="{{ $m['start_date'] }}">
                            <input type="hidden" name="end_date" value="{{ $m['end_date'] }}">

                            {{-- Excel --}}
                            <button type="submit" name="format" value="xlsx" 
                                    class="min-h-[36px] sm:min-h-0 px-1 text-blue-600 hover:text-blue-800 text-sm font-semibold hover:underline transition">
                                Excel
                            </button>

                            <span class="text-gray-300">|</span>

                            {{-- PDF --}}
                            <button type="submit" name="format" value="pdf" 
                                    class="min-h-[36px] sm:min-h-0 px-1 text-blue-600 hover:text-blue-800 text-sm font-semibold hover:underline transition">
                                PDF
                            </button>

                            <span class="text-gray-300">|</span>

                            {{-- CSV --}}
                            <button type="submit" name="format" value="csv" 
                                    class="min-h-[36px] sm:min-h-0 px-1 text-blue-600 hover:text-blue-800 text-sm font-semibold hover:underline transition">
                                CSV
                            </button>
                        </form>

                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    <div x-show="openCustomModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/40 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4"
         style="display: none; margin-top: 0;">
        
        <div @click.away="openCustomModal = false" class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-xl space-y-5 max-h-[90dvh] overflow-y-auto">
            <div class="flex items-center justify-between gap-2 border-b border-gray-100 pb-3">
                <h3 class="text-base font-bold text-gray-800">Atur Rentang Tanggal</h3>
                <button @click="openCustomModal = false" class="w-10 h-10 sm:w-auto sm:h-auto flex items-center justify-center rounded-full text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('admin.laporan.export') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="{{ now()->startOfMonth()->format('Y-m-d') }}" required class="w-full rounded-xl border-gray-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal Selesai</label>
                    <input type="date" name="end_date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-xl border-gray-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                </div>

                <div class="pt-3 flex flex-wrap items-center justify-end gap-2 sm:gap-3 border-t border-gray-100">
                    <button type="submit" name="format" value="xlsx" @click="openCustomModal = false" class="flex-1 sm:flex-none min-h-[40px] px-4 py-2 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 text-sm font-semibold rounded-full transition shadow-sm">
                        Excel
                    </button>
                    <span class="hidden sm:inline text-gray-300">|</span>
                    <button type="submit" name="format" value="pdf" @click="openCustomModal = false" class="flex-1 sm:flex-none min-h-[40px] px-4 py-2 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 text-sm font-semibold rounded-full transition shadow-sm">
                        PDF
                    </button>
                    <span class="hidden sm:inline text-gray-300">|</span>
                    <button type="submit" name="format" value="csv" @click="openCustomModal = false" class="flex-1 sm:flex-none min-h-[40px] px-4 py-2 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 text-sm font-semibold rounded-full transition shadow-sm">
                        CSV
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection