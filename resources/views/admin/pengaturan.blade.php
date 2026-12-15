@extends('layouts.admin')

@section('title', 'Pengaturan')

@section('content')
<div x-data="{
    showAddModal: false,
    addKeyword: '',
    addType: 'word',

    showEditModal: false,
    editId: '',
    editKeyword: '',
    editType: 'word',
    editIsActive: true,
    editActionUrl: '',

    showDeleteModal: false,
    deleteId: '',
    deleteKeywordName: '',
    deleteActionUrl: '',

    showFeeModal: false,
    feeAmount: {{ (int) $revisionFee->fee }},
    feeName: '{{ addslashes($revisionFee->name) }}',

    openAddModal() {
        this.addKeyword = '';
        this.addType = 'word';
        this.showAddModal = true;
    },

    openEditModal(id, keyword, type, isActive) {
        this.editId = id;
        this.editKeyword = keyword;
        this.editType = type;
        this.editIsActive = isActive;
        this.editActionUrl = '{{ url('admin/pengaturan/blacklist') }}/' + id;
        this.showEditModal = true;
    },

    openDeleteModal(id, keyword) {
        this.deleteId = id;
        this.deleteKeywordName = keyword;
        this.deleteActionUrl = '{{ url('admin/pengaturan/blacklist') }}/' + id;
        this.showDeleteModal = true;
    }
}" class="max-w-7xl mx-auto space-y-8">

    {{-- Flash Notifications --}}
    @if(session('success'))
        <x-shared.alert type="success" :message="session('success')" :auto-hide="true" :duration="4000" />
    @endif

    @if(session('error') || $errors->any())
        <x-shared.alert type="error" :auto-hide="false">
            <p class="font-semibold mb-1">Terjadi kesalahan:</p>
            @if(session('error'))
                <p class="text-sm">{{ session('error') }}</p>
            @endif
            @if($errors->any())
                <ul class="text-sm list-disc list-inside space-y-0.5 mt-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
        </x-shared.alert>
    @endif

    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Pengaturan</h1>
            <p class="text-sm sm:text-base text-slate-500 mt-1.5">Kelola blacklist keyword & biaya revisi tambahan.</p>
        </div>
    </div>

    <div class="bg-white rounded-3xl p-4 sm:p-6 lg:p-7 border border-gray-100 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-start sm:items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-violet-50 text-[#6D28D9] flex items-center justify-center shrink-0 border border-violet-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="text-lg font-bold text-gray-900">Pengaturan Harga Revisi</h2>
                        <x-shared.ui.badge :variant="$revisionFee->is_active ? 'lime' : 'slate'" size="sm">
                            {{ $revisionFee->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-shared.ui.badge>
                    </div>
                    <p class="text-sm text-gray-500 mt-1 max-w-xl leading-relaxed">
                        Customer berhak atas <strong>3x revisi gratis</strong>. Biaya ini dikenakan otomatis per pengajuan revisi tambahan.
                    </p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 shrink-0 bg-violet-50 px-4 sm:px-5 py-3.5 rounded-2xl border border-violet-100 w-full md:w-auto">
                <div>
                    <span class="text-[11px] font-medium text-slate-400 block uppercase tracking-wider">Tarif Per Revisi</span>
                    <span class="text-xl font-bold text-[#6D28D9]">Rp {{ number_format($revisionFee->fee, 0, ',', '.') }}</span>
                </div>
                <button type="button"
                        @click="showFeeModal = true"
                        class="w-full sm:w-auto min-h-[40px] justify-center px-4 py-2 text-sm font-semibold text-white bg-[#6D28D9] hover:bg-[#5B21B6] active:scale-95 rounded-xl transition shadow-sm flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                    </svg>
                    Ubah Tarif
                </button>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-3xl p-4 sm:p-6 lg:p-8 border border-gray-100 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-gray-100">
            <div>
                <h2 class="text-xl font-bold text-gray-900 tracking-tight">Blacklist Keyword</h2>
                <p class="text-sm text-slate-500 mt-0.5">Cegah pertukaran kontak / transaksi di luar sistem.</p>
            </div>

            <button type="button"
                    @click="openAddModal()"
                    class="w-full sm:w-auto min-h-[40px] justify-center inline-flex items-center gap-2 bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-semibold px-5 py-2.5 rounded-full transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Keyword
            </button>
        </div>

        <form method="GET" action="{{ route('admin.pengaturan') }}" class="py-4 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
            <div class="flex h-12 items-center gap-2 rounded-full border border-slate-100 bg-white p-1.5 pl-4 shadow-sm w-full lg:w-80">
                <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari keyword blacklist..."
                    class="min-w-0 flex-1 border-none bg-transparent px-1 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                <button type="submit"
                    class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-full bg-[#D5FC55] px-4 text-sm font-bold text-neutral-900 transition hover:bg-[#c5ec45] sm:px-6">
                    Cari
                </button>
            </div>

            @php $hasResetKw = (request('q') || request('type')); @endphp
            <div class="grid {{ $hasResetKw ? 'grid-cols-[minmax(0,1fr)_auto]' : 'grid-cols-1' }} gap-2 w-full lg:w-auto lg:flex lg:items-center lg:gap-2.5 lg:justify-end">
                <div x-data="{
                        open: false,
                        selected: '{{ request('type') }}',
                        labels: {
                            '': 'Semua Tipe Keyword',
                            'word': 'Word (Kata Dilarang)',
                            'link': 'Link (Tautan URL)',
                            'phone': 'Phone (Nomor Telepon)',
                            'email': 'Email (Alamat Email)'
                        },
                        get selectedLabel() {
                            return this.labels[this.selected] ?? 'Semua Tipe Keyword';
                        },
                        choose(value) {
                            this.selected = value;
                            this.open = false;
                            const form = this.$root.closest('form');
                            let hidden = form.querySelector('input[name=type]');
                            if (!hidden) {
                                hidden = document.createElement('input');
                                hidden.type = 'hidden';
                                hidden.name = 'type';
                                form.appendChild(hidden);
                            }
                            hidden.value = value;
                            form.submit();
                        }
                    }"
                    class="relative min-w-0 lg:shrink-0 lg:w-auto">

                    <button type="button" @click="open = !open" aria-label="Filter Tipe Keyword"
                            class="flex items-center gap-2 w-full lg:w-max h-11 bg-white border border-gray-200 rounded-full pl-4 sm:pl-5 pr-3 sm:pr-4 text-sm font-medium text-slate-700 hover:border-[#6D28D9] transition min-w-0 lg:min-w-[220px] justify-between">
                        <span class="truncate" x-text="selectedLabel">Semua Tipe Keyword</span>
                        <svg class="w-4 h-4 text-slate-500 transition shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-cloak
                        class="absolute z-30 mt-2 left-0 lg:left-auto lg:right-0 w-full min-w-[12rem] bg-white border border-gray-200 rounded-2xl shadow-lg py-2"
                        style="display: none;">
                        <button type="button" @click="choose('')"
                                class="block w-full text-left px-5 py-2 text-sm transition"
                                :class="selected === '' ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]'">
                            Semua Tipe Keyword
                        </button>
                        <button type="button" @click="choose('word')"
                                class="block w-full text-left px-5 py-2 text-sm transition"
                                :class="selected === 'word' ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]'">
                            Word (Kata Dilarang)
                        </button>
                        <button type="button" @click="choose('link')"
                                class="block w-full text-left px-5 py-2 text-sm transition"
                                :class="selected === 'link' ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]'">
                            Link (Tautan URL)
                        </button>
                        <button type="button" @click="choose('phone')"
                                class="block w-full text-left px-5 py-2 text-sm transition"
                                :class="selected === 'phone' ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]'">
                            Phone (Nomor Telepon)
                        </button>
                        <button type="button" @click="choose('email')"
                                class="block w-full text-left px-5 py-2 text-sm transition"
                                :class="selected === 'email' ? 'bg-violet-50 text-[#6D28D9] font-semibold' : 'text-slate-600 hover:bg-violet-50 hover:text-[#6D28D9]'">
                            Email (Alamat Email)
                        </button>
                    </div>
                </div>

                @if($hasResetKw)
                    <a href="{{ route('admin.pengaturan') }}" title="Reset filter"
                    class="h-11 px-4 inline-flex items-center justify-center text-sm text-gray-500 hover:text-gray-800 bg-gray-100 hover:bg-gray-200 rounded-full transition font-medium shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto no-scrollbar -mx-4 sm:mx-0">
            <table class="w-full min-w-[680px] text-left text-sm text-gray-600 border-separate border-spacing-0">
                <thead class="text-gray-400 font-semibold uppercase text-[11px] tracking-wider">
                    <tr>
                        <th class="sticky left-0 z-20 bg-white border-b border-gray-100 py-4 px-2 sm:px-6 text-center w-12 min-w-[3rem] sm:w-16">NO</th>
                        <th class="sticky left-12 z-20 bg-white shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-gray-100 py-4 px-3 sm:px-6 w-[116px] max-w-[116px] sm:w-auto sm:max-w-none">KEYWORD</th>
                        <th class="border-b border-gray-100 py-4 px-6 text-center w-40">TYPE</th>
                        <th class="border-b border-gray-100 py-4 px-6 text-center w-36">STATUS</th>
                        <th class="border-b border-gray-100 py-4 px-6 text-center w-52">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($keywords as $index => $item)
                        @php
                            $rowNum = sprintf('%02d', $index + 1 + ($keywords->currentPage() - 1) * $keywords->perPage());

                            $typeBadgeVariant = match($item->type) {
                                'link'  => 'blue',
                                'phone' => 'amber',
                                'email' => 'emerald',
                                default => 'violet',
                            };

                            $typeLabel = match($item->type) {
                                'link'  => 'Link / URL',
                                'phone' => 'Nomor Telepon',
                                'email' => 'Alamat Email',
                                default => 'Kata Terlarang',
                            };

                            $reasonHint = match($item->type) {
                                'link'  => 'Tautan eksternal yang dilarang dalam sistem',
                                'phone' => 'Pencegahan kontak atau transaksi luar platform',
                                'email' => 'Pencegahan kontak surel luar platform',
                                default => 'Kata/frasa yang dibatasi dalam percakapan',
                            };
                        @endphp
                        <tr class="group hover:bg-gray-50 transition">
                            <td class="sticky left-0 z-10 bg-white group-hover:bg-gray-50 border-b border-gray-100 py-4 px-2 sm:px-6 text-center text-gray-400 font-medium text-sm">
                                {{ $rowNum }}
                            </td>

                            <td class="sticky left-12 z-10 bg-white group-hover:bg-gray-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-gray-100 py-4 px-3 sm:px-6 w-[116px] max-w-[116px] sm:w-auto sm:max-w-none">
                                <div class="font-bold text-gray-900 text-sm tracking-tight break-words">
                                    {{ $item->keyword }}
                                </div>
                                <div class="text-gray-400 text-[11px] mt-0.5 font-normal break-words line-clamp-2 sm:line-clamp-none">
                                    {{ $reasonHint }}
                                </div>
                            </td>

                            <td class="border-b border-gray-100 py-4 px-6 text-center">
                                <x-shared.ui.badge :variant="$typeBadgeVariant" :pill="false" size="sm">
                                    {{ $typeLabel }}
                                </x-shared.ui.badge>
                            </td>

                            <td class="border-b border-gray-100 py-4 px-6 text-center">
                                <x-shared.ui.badge :variant="$item->is_active ? 'emerald' : 'slate'" :dot="true" size="sm">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-shared.ui.badge>
                            </td>

                            <td class="border-b border-gray-100 py-4 px-6 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button"
                                            @click="openEditModal('{{ $item->id }}', '{{ addslashes($item->keyword) }}', '{{ $item->type }}', {{ $item->is_active ? 'true' : 'false' }})"
                                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-full hover:bg-violet-50 hover:text-[#6D28D9] hover:border-[#6D28D9] transition shadow-sm whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        <span>Edit</span>
                                    </button>

                                    <button type="button"
                                            @click="openDeleteModal('{{ $item->id }}', '{{ addslashes($item->keyword) }}')"
                                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold bg-red-50 border border-red-200 text-red-600 rounded-full hover:bg-red-600 hover:border-red-600 hover:text-white transition shadow-sm whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <span>Hapus</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-gray-400">
                                <div class="max-w-xs mx-auto">
                                    <svg class="w-10 h-10 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <p class="font-medium text-gray-600">Tidak ada keyword blacklist ditemukan.</p>
                                    <p class="text-sm text-gray-400 mt-1">Klik "Tambah Keyword" di atas untuk menambahkan.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6 pt-5 border-t border-slate-200 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between p-3 sm:p-4">
            <p class="text-sm text-slate-500 text-center sm:text-left">
                Menampilkan {{ $keywords->firstItem() ?? 0 }} - {{ $keywords->lastItem() ?? 0 }} dari {{ $keywords->total() }} Keyword
            </p>

            @if($keywords->hasPages())
                @php
                    $cur = $keywords->currentPage();
                    $last = $keywords->lastPage();
                    $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                        ->filter(fn ($p) => $p >= 1 && $p <= $last)
                        ->unique()->sort()->values();
                @endphp
                <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
                    {{-- Tombol Sebelumnya --}}
                    <a href="{{ $keywords->previousPageUrl() ?? '#' }}" aria-label="Sebelumnya"
                        class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $keywords->onFirstPage() ? 'text-slate-300 pointer-events-none' : 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }} transition">
                        <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        <span class="hidden sm:inline">&lt; Sebelumnya</span>
                    </a>

                    {{-- Angka Halaman --}}
                    @php $prevP = null; @endphp
                    @foreach ($winPages as $i)
                        @if ($prevP !== null && $i - $prevP > 1)
                            <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                        @endif
                        <a href="{{ $keywords->url($i) }}"
                            class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full text-xs sm:text-sm font-semibold shrink-0 transition
                                    {{ $i === $cur
                                        ? 'bg-[#6D28D9] text-white shadow-sm'
                                        : 'border border-slate-200 bg-white text-slate-600 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                            {{ $i }}
                        </a>
                        @php $prevP = $i; @endphp
                    @endforeach

                    {{-- Tombol Selanjutnya --}}
                    <a href="{{ $keywords->nextPageUrl() ?? '#' }}" aria-label="Selanjutnya"
                        class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $keywords->hasMorePages() ? 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' : 'text-slate-300 pointer-events-none' }} transition">
                        <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        <span class="hidden sm:inline">Selanjutnya &gt;</span>
                    </a>
                </div>
            @endif
        </div>
    </div>

    @include('admin.pengaturan.partials.modals')

</div>
@endsection