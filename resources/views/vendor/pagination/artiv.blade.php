@if ($paginator->hasPages())
    {{-- [RESPONSIVE] satu baris rata tengah di mobile dengan tombol ikon chevron & windowed page numbers --}}
    @php
        $cur = $paginator->currentPage();
        $last = $paginator->lastPage();
        $winPages = collect([1, $cur - 1, $cur, $cur + 1, $last])
            ->filter(fn ($p) => $p >= 1 && $p <= $last)
            ->unique()
            ->sort()
            ->values();
    @endphp
    <nav class="flex flex-nowrap items-center justify-center gap-1 sm:gap-2 mt-6 sm:mt-8" aria-label="Pagination">

        {{-- Previous --}}
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" aria-label="Sebelumnya"
                  class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm rounded-lg bg-gray-100 text-gray-400 cursor-not-allowed inline-flex items-center justify-center shrink-0 whitespace-nowrap">
                <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                <span class="hidden sm:inline">Sebelumnya</span>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" aria-label="Sebelumnya"
               class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm rounded-lg bg-white border border-gray-200 text-gray-700 hover:border-[#6D28D9] hover:text-[#6D28D9] inline-flex items-center justify-center shrink-0 whitespace-nowrap">
                <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                <span class="hidden sm:inline">Sebelumnya</span>
            </a>
        @endif

        {{-- Nomor halaman (windowed: halaman aktif +-1, pertama, terakhir) --}}
        <div class="flex flex-nowrap items-center gap-1 sm:gap-2">
            @php $prevP = null; @endphp
            @foreach ($winPages as $p)
                @if ($prevP !== null && $p - $prevP > 1)
                    <span class="px-0.5 sm:px-2 py-2 text-xs sm:text-sm text-gray-400 shrink-0">...</span>
                @endif
                @if ($p == $cur)
                    <span class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm rounded-lg bg-[#6D28D9] text-white font-semibold inline-flex items-center justify-center shrink-0">
                        {{ $p }}
                    </span>
                @else
                    <a href="{{ $paginator->url($p) }}"
                       class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm rounded-lg bg-white border border-gray-200 text-gray-700 hover:border-[#6D28D9] hover:text-[#6D28D9] inline-flex items-center justify-center shrink-0">
                        {{ $p }}
                    </a>
                @endif
                @php $prevP = $p; @endphp
            @endforeach
        </div>

        {{-- Next --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" aria-label="Berikutnya"
               class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm rounded-lg bg-white border border-gray-200 text-gray-700 hover:border-[#6D28D9] hover:text-[#6D28D9] inline-flex items-center justify-center shrink-0 whitespace-nowrap">
                <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                <span class="hidden sm:inline">Berikutnya</span>
            </a>
        @else
            <span aria-disabled="true" aria-label="Berikutnya"
                  class="w-8 h-8 sm:w-auto sm:h-auto sm:px-4 sm:py-2 text-xs sm:text-sm rounded-lg bg-gray-100 text-gray-400 cursor-not-allowed inline-flex items-center justify-center shrink-0 whitespace-nowrap">
                <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                <span class="hidden sm:inline">Berikutnya</span>
            </span>
        @endif

    </nav>
@endif
