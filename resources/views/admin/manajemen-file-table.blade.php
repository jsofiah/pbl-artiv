<div class="rounded-xl border border-gray-100 overflow-hidden">
<div class="overflow-x-auto">
    <table class="w-full min-w-[820px] text-left border-separate border-spacing-0 table-fixed">
        <thead>
            <tr
                class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                <th class="sticky left-0 z-20 bg-gray-50 border-b border-gray-100 py-3 px-2 sm:px-4 w-12 min-w-[3rem] text-center">NO</th>
                <th class="sticky left-12 z-20 bg-gray-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-gray-100 py-3 px-3 sm:px-4 w-28 sm:w-40">ORDER ID</th>
                <th class="border-b border-gray-100 py-3 px-4 w-auto">NAMA FILE</th>
                @if ($tab === 'deliverables')
                    <th class="border-b border-gray-100 py-3 px-4 w-36 text-center">STATUS DESAIN</th>
                @endif
                <th class="border-b border-gray-100 py-3 px-4 w-40">PENGUNGGAH</th>
                <th class="border-b border-gray-100 py-3 px-4 w-36">DIUNGGAH</th>
                <th class="border-b border-gray-100 py-3 px-4 w-36 text-center">AKSI</th>
            </tr>
        </thead>
        <tbody class="text-xs sm:text-sm text-gray-700">
            @forelse ($files as $index => $item)
                @php
                    if ($tab === 'references') {
                        $order = $item->order;
                        $uploader = $order?->customer?->full_name ?? 'Customer';
                        $uploaderRole = 'Customer';
                    } elseif ($tab === 'attachment') {
                        $order = $item->message?->conversation?->order;
                        $uploader = $item->message?->sender?->full_name ?? 'User';
                        $sender = $item->message?->sender;
                        $uploaderRole = $sender?->isDesigner()
                            ? 'Designer'
                            : ($sender?->isCustomer()
                                ? 'Customer'
                                : 'User');
                    } else {
                        $order = $item->message?->deliverable?->order ?? $item->message?->conversation?->order;
                        $uploader = $order?->designer?->full_name ?? 'Designer';
                        $uploaderRole = 'Designer';
                    }

                    $fileName = $item->file_name ?? 'File Tanpa Nama';
                    $fileSize =
                        isset($item->file_size) && $item->file_size > 0
                            ? number_format($item->file_size / 1048576, 1) . ' MB'
                            : 'N/A';
                @endphp
                <tr class="group hover:bg-gray-50 transition">
                    <td class="sticky left-0 z-10 bg-white group-hover:bg-gray-50 border-b border-gray-100 py-3.5 px-2 sm:px-4 font-medium text-gray-400 text-center">
                        {{ $files->firstItem() + $index }}
                    </td>

                    {{-- Order ID --}}
                    <td class="sticky left-12 z-10 bg-white group-hover:bg-gray-50 shadow-[2px_0_4px_-2px_rgba(0,0,0,.12)] lg:shadow-none border-b border-gray-100 py-3.5 px-3 sm:px-4 font-bold text-gray-900 truncate">
                        <a href="{{ route('admin.monitoring', ['q' => $order?->order_code]) }}"
                            class="hover:text-[#745BB8] hover:underline">
                            #{{ $order?->order_code ?? '-' }}
                        </a>
                    </td>

                    {{-- Nama File & Subtitle Size (HANYA 1 KOLOM) --}}
                    <td class="border-b border-gray-100 py-3.5 px-4 min-w-0">
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-gray-800 truncate" title="{{ $fileName }}">
                                {{ $fileName }}
                            </div>
                            <div class="text-[11px] text-gray-400 truncate">
                                {{ $fileSize }}
                            </div>
                        </div>
                    </td>

                    {{-- Badge Status Desain --}}
                    @if ($tab === 'deliverables')
                        <td class="border-b border-gray-100 py-3.5 px-4 text-center whitespace-nowrap">
                            @php
                                $delivStatus = $item->message?->deliverable?->status ?? 'unknown';

                                $statusLabel = match ($delivStatus) {
                                    'approved' => 'Disetujui',
                                    'revision', 'revision_needed' => 'Revisi',
                                    'pending' => 'Menunggu Review',
                                    'rejected' => 'Ditolak',
                                    default => ucfirst(str_replace('_', ' ', $delivStatus)),
                                };

                                $statusClass = match ($delivStatus) {
                                    'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'revision', 'revision_needed' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-slate-50 text-slate-700 border-slate-200',
                                };
                            @endphp
                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                    @endif

                    {{-- Pengunggah --}}
                    <td class="border-b border-gray-100 py-3.5 px-4 text-xs sm:text-sm font-medium text-gray-700">
                        <div class="truncate">{{ $uploader }}</div>
                        @if ($tab === 'attachment')
                            <div class="text-[10px] text-gray-400 mt-0.5">{{ $uploaderRole }}</div>
                        @endif
                    </td>

                    {{-- Tanggal Upload --}}
                    <td class="border-b border-gray-100 py-3.5 px-4 text-gray-500 text-xs whitespace-nowrap">
                        {{ $item->created_at ? $item->created_at->translatedFormat('d/m/Y H:i') . ' WIB' : '-' }}
                    </td>

                    {{-- Tombol Aksi --}}
                    <td class="border-b border-gray-100 py-3.5 px-4 text-center whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5 justify-center">
                            {{-- Lihat --}}
                            <button type="button"
                                @click="openPreview('{{ route('admin.manajemen-file.preview', ['type' => $tab, 'id' => $item->id]) }}', '{{ route('admin.manajemen-file.download', ['type' => $tab, 'id' => $item->id]) }}', {{ \Illuminate\Support\Js::from($fileName) }})"
                                class="inline-flex items-center justify-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-xs rounded-lg transition">
                                Lihat
                            </button>

                            {{-- Hapus --}}
                            <button type="button"
                                @click="deleteModalOpen = true; deleteUrl = '{{ route('admin.manajemen-file.destroy', ['type' => $tab, 'id' => $item->id]) }}'"
                                class="inline-flex items-center justify-center px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 font-semibold text-xs rounded-lg transition">
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    {{-- Colspan dinamis: 7 untuk deliverables, 6 untuk tab lain --}}
                    <td colspan="{{ $tab === 'deliverables' ? 7 : 6 }}" class="py-8 text-center text-gray-400">
                        Tidak ada berkas yang ditemukan pada kategori ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
</div>

<div class="mt-2 pt-4 border-t border-slate-100 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between px-4 pb-4">
    <p class="text-sm text-slate-500 text-center sm:text-left">
        Menampilkan {{ $files->firstItem() ?? 0 }} - {{ $files->lastItem() ?? 0 }} dari {{ $files->total() }} file
    </p>

    @if ($files->hasPages())
        @php
            $cur = $files->currentPage();
            $last = $files->lastPage();
            $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
                ->filter(fn ($p) => $p >= 1 && $p <= $last)
                ->unique()->sort()->values();
        @endphp
        <div class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2">
            <a href="{{ $files->previousPageUrl() ?? '#' }}" data-ajax-page aria-label="Sebelumnya"
                class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $files->onFirstPage() ? 'text-slate-300 pointer-events-none' : 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' }} transition">
                <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                <span class="hidden sm:inline">&lt; Sebelumnya</span>
            </a>

            @php $prevP = null; @endphp
            @foreach ($winPages as $i)
                @if ($prevP !== null && $i - $prevP > 1)
                    <span class="px-0.5 sm:px-1 text-xs sm:text-sm text-slate-400 shrink-0">...</span>
                @endif
                <a href="{{ $files->url($i) }}" data-ajax-page
                    class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full text-xs sm:text-sm font-semibold shrink-0 transition
                            {{ $i === $cur
                                ? 'bg-[#6D28D9] text-white shadow-sm'
                                : 'border border-slate-200 bg-white text-slate-600 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
                    {{ $i }}
                </a>
                @php $prevP = $i; @endphp
            @endforeach

            <a href="{{ $files->nextPageUrl() ?? '#' }}" data-ajax-page aria-label="Selanjutnya"
                class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm font-medium border border-slate-200 bg-white inline-flex items-center justify-center shrink-0 whitespace-nowrap {{ $files->hasMorePages() ? 'text-slate-700 hover:border-[#6D28D9] hover:text-[#6D28D9]' : 'text-slate-300 pointer-events-none' }} transition">
                <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                <span class="hidden sm:inline">Selanjutnya &gt;</span>
            </a>
        </div>
    @endif
</div>