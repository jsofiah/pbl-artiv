@php
    $bellClass = $bellClass ?? 'border-white/30 text-white hover:bg-white/10';
    $ringColor = $ringColor ?? '#745BB8';

    $sections = [
        'today'     => 'Hari Ini / Today',
        'yesterday' => 'Kemarin / Yesterday',
        'older'     => 'Sebelumnya / Earlier',
    ];
    $initials = fn ($name) => collect(explode(' ', trim($name ?? '')))
        ->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div class="relative" id="notif-root">
    {{-- Tombol lonceng --}}
    <button type="button" id="notif-toggle" aria-expanded="false" aria-label="Notifikasi"
            class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full border transition {{ $bellClass }}">
        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
        </svg>
        @if ($notifUnread > 0)
            <span style="position:absolute; top:2px; right:2px; width:10px; height:10px; border-radius:9999px; background:#D5FC55; box-shadow:0 0 0 2px {{ $ringColor }};"></span>
        @endif
    </button>

    {{--
        Panel popup. Posisi & lebar diatur lewat inline style + fungsi fitPanel() di bawah,
        supaya tidak bergantung pada class Tailwind baru (tidak perlu rebuild CSS).
        - < 768px : fixed tepat di bawah header, di tengah layar
        - >= 768px: absolute di bawah tombol lonceng, lebar 400px
    --}}
    <div id="notif-panel"
         style="position:absolute; top:100%; right:0; width:400px; margin-top:0.75rem; max-width:calc(100vw - 1.5rem);"
         class="z-50 hidden flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-800 shadow-2xl">

        {{-- Header --}}
        <div class="flex shrink-0 flex-wrap items-center justify-between gap-x-3 gap-y-2 border-b border-slate-200 px-4 py-3 sm:px-5 sm:py-4">
            <div class="flex items-center gap-2 whitespace-nowrap">
                <h3 class="text-base font-bold text-slate-900 sm:text-lg">Notifikasi</h3>
                @if ($notifUnread > 0)
                    <span class="rounded-full bg-slate-900 px-2.5 py-0.5 text-xs font-semibold text-white">
                        {{ $notifUnread }} Baru
                    </span>
                @endif
            </div>
            <div class="flex items-center gap-3">
                @if ($notifUnread > 0)
                    <form method="POST" action="{{ route('notifikasi.read-all') }}">
                        @csrf
                        <button type="submit" class="whitespace-nowrap text-sm font-semibold text-[#6D28D9] hover:underline">
                            Tandai dibaca
                        </button>
                    </form>
                @endif
                <button type="button" id="notif-close" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-slate-300 text-slate-600 hover:bg-slate-100">
                    ✕
                </button>
            </div>
        </div>

        {{-- Daftar --}}
        <div class="min-h-0 max-h-[420px] flex-1 overflow-y-auto overscroll-contain">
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
        </div>

        {{-- ===== WEB PUSH: ajakan aktifkan notifikasi browser ===== --}}
        <div id="push-prompt" class="hidden shrink-0 border-t border-slate-200 bg-violet-50/60 px-4 py-3 sm:px-5">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs text-slate-600">Terima notifikasi langsung di browser, walau tab sedang ditutup.</p>
                <button type="button" id="push-enable"
                        class="shrink-0 rounded-full bg-[#6D28D9] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#5B21B6]">
                    Aktifkan
                </button>
            </div>
        </div>

        <a href="{{ route('notifikasi.index') }}"
           class="block shrink-0 border-t border-slate-200 px-5 py-3 text-center text-sm font-semibold text-[#6D28D9] hover:bg-slate-50">
            Lihat semua notifikasi
        </a>
    </div>
</div>

<script>
    (function () {
        const root   = document.getElementById('notif-root');
        const toggle = document.getElementById('notif-toggle');
        const panel  = document.getElementById('notif-panel');
        const close  = document.getElementById('notif-close');

        // Tempatkan panel & sesuaikan tingginya dengan sisa ruang layar.
        // Di layar < 768px panel dibuat fixed di bawah header, di tengah layar, lebar menyesuaikan layar;
        // di layar besar kembali absolute di bawah lonceng.
        const fitPanel = () => {
            if (panel.classList.contains('hidden')) return;

            const vw = Math.min(
                document.documentElement.clientWidth,
                window.innerWidth,
                (window.visualViewport && window.visualViewport.width) || Infinity
            );

            if (vw < 768) {
                const bar = root.closest('header, nav');
                const barBottom = bar ? bar.getBoundingClientRect().bottom : 64;
                const w = Math.min(400, vw - 24);
                Object.assign(panel.style, {
                    position: 'fixed',
                    top: (barBottom + 8) + 'px',
                    left: Math.round((vw - w) / 2) + 'px',   // tengah layar
                    right: 'auto',
                    marginTop: '0',
                    width: w + 'px',
                    maxWidth: 'none',
                });
            } else {
                Object.assign(panel.style, {
                    position: 'absolute',
                    top: '100%',
                    left: 'auto',
                    right: '0',
                    marginTop: '0.75rem',
                    width: '400px',
                    maxWidth: 'calc(100vw - 1.5rem)',
                });
            }

            const room = window.innerHeight - panel.getBoundingClientRect().top - 16;
            panel.style.maxHeight = Math.max(room, 240) + 'px';
        };

        const setOpen = (open) => {
            panel.classList.toggle('hidden', !open);
            panel.classList.toggle('flex', open);
            toggle.setAttribute('aria-expanded', open);
            if (open) fitPanel();
        };

        toggle.addEventListener('click', () => setOpen(panel.classList.contains('hidden')));
        close.addEventListener('click', () => setOpen(false));
        window.addEventListener('resize', fitPanel);
        window.addEventListener('scroll', fitPanel, { passive: true });
        document.addEventListener('click', (e) => { if (!root.contains(e.target)) setOpen(false); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });

        // ===== WEB PUSH: tampilkan ajakan hanya kalau browser mendukung & izin belum diputuskan =====
        const pushPrompt = document.getElementById('push-prompt');
        const pushEnable = document.getElementById('push-enable');

        if (pushPrompt && pushEnable
            && 'Notification' in window && 'serviceWorker' in navigator && 'PushManager' in window
            && Notification.permission === 'default') {
            pushPrompt.classList.remove('hidden');

            pushEnable.addEventListener('click', async () => {
                pushEnable.disabled = true;
                pushEnable.textContent = 'Memproses...';
                try {
                    const ok = await window.subscribeUserToPush();
                    if (ok) {
                        pushPrompt.classList.add('hidden');
                        return;
                    }
                } catch (e) {
                    console.error(e);
                }
                pushEnable.disabled = false;
                pushEnable.textContent = 'Aktifkan';
            });
        }
    })();
</script>