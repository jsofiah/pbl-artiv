@php
    $sections = $sections ?? [
        'today'     => 'Hari Ini / Today',
        'yesterday' => 'Kemarin / Yesterday',
        'older'     => 'Sebelumnya / Earlier',
    ];
    $initials = $initials ?? fn ($name) => collect(explode(' ', trim($name ?? '')))
        ->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

@foreach ($sections as $key => $label)
    @if (isset($notifItems[$key]))
        <p class="border-b border-slate-200 bg-slate-50 px-4 py-2 text-xs font-bold uppercase tracking-wide text-slate-500 sm:px-5">
            {{ $label }}
        </p>

        @foreach ($notifItems[$key] as $n)
            <a href="{{ route('notifikasi.read', $n) }}"
               class="flex items-start gap-3 border-b border-slate-100 px-4 py-4 transition hover:bg-slate-50 sm:px-5 {{ $n->isRead() ? '' : 'bg-violet-50/60' }}">

                {{-- Dot belum dibaca --}}
                <span class="mt-4 h-2 w-2 shrink-0 rounded-full {{ $n->isRead() ? 'bg-transparent' : 'bg-slate-900' }}"></span>

                {{-- Avatar / ikon --}}
                @if ($n->type === \App\Models\Notification::TYPE_NEW_CHAT)
                    @if (!empty($n->data['sender_avatar']))
                        <img src="{{ $n->data['sender_avatar'] }}" alt=""
                             class="h-10 w-10 shrink-0 rounded-full object-cover">
                    @else
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-violet-100 text-sm font-bold text-[#5B21B6]">
                            {{ $initials($n->data['sender_name'] ?? '') }}
                        </span>
                    @endif
                @else
                    @php [$iconClass, $iconPath] = $n->uiIcon(); @endphp
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $iconClass }}">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/>
                        </svg>
                    </span>
                @endif

                <div class="min-w-0 flex-1">
                    <p class="break-words text-sm font-semibold text-slate-900">{{ $n->title }}</p>
                    @if ($n->body)
                        <p class="mt-0.5 line-clamp-2 break-words text-sm text-slate-600">{{ $n->body }}</p>
                    @endif
                    <p class="mt-1 text-xs text-slate-400">{{ $n->created_at->locale('id')->diffForHumans() }}</p>
                </div>
            </a>
        @endforeach
    @endif
@endforeach

@if ($notifItems->isEmpty())
    <div class="px-5 py-12 text-center text-sm text-slate-500">
        Belum ada notifikasi.
    </div>
@endif
