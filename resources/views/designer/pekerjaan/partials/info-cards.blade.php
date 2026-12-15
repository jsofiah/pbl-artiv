@php
    $customer = $order->customer;
    $product  = $order->product;

    $statusMap = [
        'pending'                   => ['amber',   'Menunggu Konfirmasi'],
        'in_progress'               => ['blue',    'Sedang Dikerjakan'],
        'deliverable_sent'          => ['violet',  'Menunggu Review'],
        'revision_needed'           => ['orange',  'Perlu Revisi'],
        'waiting_customer_decision' => ['orange',  'Menunggu Keputusan'],
        'refund_requested'          => ['red',     'Refund Diajukan'],
        'refunded'                  => ['slate',   'Refund Selesai'],
        'completed'                 => ['emerald', 'Selesai'],
        'cancelled'                 => ['red',     'Dibatalkan'],
    ];
    [$statusVariant, $statusLabel] = $statusMap[$order->status] ?? ['slate', ucfirst($order->status)];
@endphp

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">

    {{-- 1. Layanan --}}
    <x-shared.ui.card title="LAYANAN">
        <div class="flex gap-3">
            <div class="w-12 h-12 rounded-xl bg-[#6D28D9] text-white font-bold flex items-center justify-center shrink-0 overflow-hidden">
                @php $thumbUrl = $product ? \App\Helpers\R2Helper::url($product->thumbnail_url) : null; @endphp
                @if ($thumbUrl)
                    <img src="{{ $thumbUrl }}" alt="" class="w-full h-full object-cover">
                @else
                    {{ $product ? strtoupper(substr($product->name, 0, 1)) : '?' }}
                @endif
            </div>
            <div class="min-w-0">
                <p class="font-semibold text-slate-900 leading-snug line-clamp-2">
                    {{ $product->name ?? 'Layanan tidak tersedia' }}
                </p>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ $order->productTier->name ?? '-' }}@if ($order->is_express) · Express @endif
                </p>
            </div>
        </div>

        {{-- [RESPONSIVE] flex-wrap agar badge status tidak terpotong di layar sempit --}}
        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">
            <span class="text-xs text-slate-500">Status</span>
            <x-shared.ui.badge :variant="$statusVariant" dot>{{ $statusLabel }}</x-shared.ui.badge>
        </div>

        <div class="mt-2 text-sm font-bold text-[#6D28D9]">
            Rp {{ number_format($order->total_price, 0, ',', '.') }}
        </div>
    </x-shared.ui.card>

    {{-- 2. Customer --}}
    <x-shared.ui.card title="CUSTOMER">
        @if ($order->is_express)
            <x-slot:action>
                <span class="px-2 py-0.5 rounded-md bg-lime-100 text-lime-700 text-[10px] font-bold">EXPRESS</span>
            </x-slot:action>
        @endif

        @if ($customer)
            <div class="flex items-center gap-3 min-w-0">
                <x-shared.ui.avatar :user="$customer" size="md" />
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-slate-900 truncate">{{ $customer->full_name }}</p>
                    <p class="text-xs text-slate-500 truncate">&#64;{{ $customer->username }}</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-2 mt-4">
            <div class="bg-slate-50 rounded-lg p-2.5 min-w-0">
                <p class="text-[10px] text-slate-500 mb-0.5">Tenggat</p>
                <p class="font-bold text-slate-900 text-xs break-words">
                    {{ $order->deadline?->translatedFormat('d M') ?? '-' }}
                </p>
            </div>
            <div class="bg-slate-50 rounded-lg p-2.5 min-w-0">
                <p class="text-[10px] text-slate-500 mb-0.5">Sisa Waktu</p>
                @if ($order->deadline && $order->status !== 'completed')
                    <p class="font-bold text-[#6D28D9] text-xs break-words">
                        {{ now()->diffForHumans($order->deadline, true) }}
                    </p>
                @else
                    <p class="font-bold text-slate-400 text-xs">-</p>
                @endif
            </div>
        </div>
    </x-shared.ui.card>

    {{-- 3. Brief & Referensi --}}
    <x-shared.ui.card title="BRIEF & REFERENSI">
        @if ($order->brief_note)
            <x-slot:action>
                <button type="button"
                        onclick="document.getElementById('brief-modal').style.display = 'flex'"
                        class="text-xs font-semibold text-[#6D28D9] hover:underline py-1.5 px-2 -mr-2 inline-flex items-center min-h-[36px] lg:min-h-0 lg:p-0 lg:mr-0">
                    Detail
                </button>
            </x-slot:action>
        @endif

        <div class="mb-3">
            @if ($order->brief_note)
                <p class="text-sm text-slate-600 leading-relaxed line-clamp-3 break-words">
                    {{ \App\Helpers\TextHelper::linkify($order->brief_note) }}
                </p>
            @else
                <p class="text-sm text-slate-400 italic">Tidak ada brief.</p>
            @endif
        </div>

        @if ($order->references->isNotEmpty())
            <div class="mt-auto pt-3 border-t border-slate-100" x-data="{ showAllRefs: false }">
                <p class="text-[10px] font-bold text-slate-400 mb-2 uppercase tracking-wide">
                    {{ $order->references->count() }} Berkas Referensi
                </p>
                <div class="space-y-1">
                    @foreach ($order->references as $ref)
                        <div @if ($loop->index >= 2) x-show="showAllRefs" x-cloak @endif>
                            <x-designer.pekerjaan.reference-item :ref="$ref" :order="$order" />
                        </div>
                    @endforeach
                    @if ($order->references->count() > 2)
                        <button type="button"
                                @click="showAllRefs = !showAllRefs"
                                class="w-full text-[11px] font-semibold text-[#6D28D9] hover:text-[#5B21B6] hover:bg-violet-50 rounded-lg text-center py-1.5 transition cursor-pointer">
                            <span x-show="!showAllRefs">+{{ $order->references->count() - 2 }} berkas lagi (klik untuk lihat)</span>
                            <span x-show="showAllRefs" x-cloak>Sembunyikan</span>
                        </button>
                    @endif
                </div>
            </div>
        @endif

        @if ($order->canDesignerCancel())
            <div class="mt-4 pt-4 border-t border-slate-100">
                <button type="button"
                        onclick="document.getElementById('modal-batalkan').classList.remove('hidden')"
                        class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-rose-600 border border-rose-200 bg-rose-50 hover:bg-rose-100 hover:border-rose-300 rounded-xl transition-all duration-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    Batalkan Order
                </button>
            </div>
        @endif
    </x-shared.ui.card>

</div>