@extends($layout)

@section('title', 'Notifikasi')

@section('content')
@php
    $tabs = ['all' => 'Semua', 'unread' => 'Belum dibaca'];
    if (auth()->user()->isAdmin()) {
        $tabs += ['refund' => 'Refund', 'payment' => 'Pembayaran'];
    }
@endphp

<div class="mx-auto max-w-3xl">
    {{-- [RESPONSIVE] izinkan header wrap & tombol tap area minimal 40px di mobile --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Notifikasi</h1>
            <p class="text-sm text-slate-500">{{ $unreadCount }} belum dibaca</p>
        </div>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifikasi.read-all') }}" class="w-full sm:w-auto">
                @csrf
                <button type="submit" class="w-full sm:w-auto rounded-full bg-[#6D28D9] px-4 py-2.5 sm:py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#5B21B6] focus:outline-none focus:ring-2 focus:ring-[#6D28D9] focus:ring-offset-2 min-h-[40px] sm:min-h-0">
                    Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('notifikasi.index', ['filter' => $key]) }}"
               class="rounded-full px-4 py-2 lg:py-1.5 text-sm font-medium transition min-h-[40px] lg:min-h-0 inline-flex items-center
                      {{ $filter === $key ? 'bg-[#6D28D9] text-white' : 'bg-white text-slate-600 hover:bg-violet-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
        @forelse ($items as $n)
            @php [$iconClass, $iconPath] = $n->uiIcon(); @endphp
            <a href="{{ route('notifikasi.read', $n) }}"
               class="flex items-start gap-3 border-b border-slate-100 px-4 sm:px-5 py-3.5 sm:py-4 transition last:border-b-0 hover:bg-slate-50 {{ $n->isRead() ? '' : 'bg-violet-50/60' }}">

                <span class="mt-4 h-2 w-2 shrink-0 rounded-full {{ $n->isRead() ? 'bg-transparent' : 'bg-slate-900' }}"></span>

                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $iconClass }}">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/>
                    </svg>
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-sm {{ $n->isRead() ? 'font-medium' : 'font-bold' }} text-slate-900 break-words">{{ $n->title }}</p>
                    @if ($n->body)
                        <p class="mt-0.5 text-sm text-slate-600 break-words">{{ $n->body }}</p>
                    @endif
                    <p class="mt-1 text-xs text-slate-400">
                        {{ $n->created_at->locale('id')->translatedFormat('d M Y, H:i') }}
                        · {{ $n->created_at->locale('id')->diffForHumans() }}
                    </p>
                </div>
            </a>
        @empty
            <div class="px-5 py-16 text-center text-sm text-slate-500">Belum ada notifikasi.</div>
        @endforelse
    </div>

    {{-- [RESPONSIVE] pagination 1 baris rata tengah dengan windowed page numbers --}}
    <div class="mt-6 pt-5 border-t border-slate-200 flex flex-col items-center gap-3 sm:flex-row sm:items-center sm:justify-between px-0 py-4 sm:p-4">
        <p class="text-sm text-slate-500 text-center sm:text-left">
            Menampilkan {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} data
        </p>

        @if($items->hasPages())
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
</div>
@endsection