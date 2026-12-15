@php
    $sidebarBadges = $sidebarBadges ?? [];

    $menuGroups = [
        [
            'title' => 'MENU',
            'items' => [
                ['type' => 'link', 'label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'home', 'exact' => false],
            ],
        ],
        [
            'title' => 'MANAJEMEN',
            'items' => [
                [
                    'type'      => 'dropdown',
                    'label'     => 'Manajemen Akun',
                    'icon'      => 'users',
                    'base'      => '/admin/akun',
                    'badge_key' => 'admin.akun',
                    'children'  => [
                        ['route' => 'admin.akun.designer', 'label' => 'Akun Designer', 'badge_key' => 'admin.akun.designer'],
                        ['route' => 'admin.akun.admin',    'label' => 'Akun Admin',    'badge_key' => 'admin.akun.admin'],
                        ['route' => 'admin.akun.customer', 'label' => 'Akun Customer', 'badge_key' => 'admin.akun.customer'],
                    ],
                ],
                ['type' => 'link', 'label' => 'Manajemen Katalog',       'route' => 'admin.katalog.index',       'icon' => 'squares-2x2',     'exact' => false],
                ['type' => 'link', 'label' => 'Manajemen Harga Express', 'route' => 'admin.harga-express.index', 'icon' => 'currency-dollar', 'exact' => false],
                ['type' => 'link', 'label' => 'Manajemen File',          'route' => 'admin.manajemen-file.index','icon' => 'folder',          'exact' => false, 'badge_key' => 'admin.manajemen-file'],
                ['type' => 'link', 'label' => 'Manajemen Galeri',        'route' => 'admin.galeri.index',        'icon' => 'photo',           'exact' => false, 'badge_key' => 'admin.galeri'],
            ],
        ],
        [
            'title' => 'OPERASIONAL',
            'items' => [
                ['type' => 'link', 'label' => 'Monitoring Pekerjaan',  'route' => 'admin.monitoring', 'icon' => 'chart-bar',               'exact' => false, 'badge_key' => 'admin.monitoring'],
                ['type' => 'link', 'label' => 'Chat Customer',         'route' => 'admin.chat.index', 'icon' => 'chat-bubble-left-right',  'exact' => false],
                ['type' => 'link', 'label' => 'Laporan & Statistik',   'route' => 'admin.laporan',    'icon' => 'document-chart-bar',      'exact' => false, 'badge_key' => 'admin.laporan'],
                ['type' => 'link', 'label' => 'Log Aktivitas',         'route' => 'admin.log.index',  'icon' => 'clipboard-document-list', 'exact' => false, 'badge_key' => 'admin.log'],
            ],
        ],
        [
            'title' => 'SISTEM',
            'items' => [
                ['type' => 'link', 'label' => 'Keranjang Arsip', 'route' => 'admin.keranjang-arsip.index', 'icon' => 'archive-box', 'exact' => false, 'badge_key' => 'admin.keranjang-arsip'],
                ['type' => 'link', 'label' => 'Pengaturan',      'route' => 'admin.pengaturan',            'icon' => 'cog-6-tooth', 'exact' => false],
            ],
        ],
    ];
@endphp

@persist('admin-sidebar')
<div class="contents"
    x-data="{ mobileOpen: false }"
    @keydown.escape.window="mobileOpen = false"
    @resize.window="if (window.innerWidth >= 1024) mobileOpen = false"
    x-effect="document.body.classList.toggle('overflow-hidden', mobileOpen)">

    <button type="button"
            @click="mobileOpen = true"
            x-show="!mobileOpen"
            x-transition:enter="transition-opacity duration-200 delay-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            aria-label="Buka menu"
            class="fixed top-3 left-3 z-40 flex h-10 w-10 items-center justify-center rounded-xl bg-[#745BB8] text-white shadow-lg lg:hidden">
        <x-heroicon-o-bars-3 class="w-5 h-5" />
    </button>

    <div x-show="mobileOpen" x-cloak
        x-transition.opacity
        @click="mobileOpen = false"
        class="fixed inset-0 z-40 bg-black/50 lg:hidden"></div>

    <aside :class="mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-50 flex h-screen w-64 max-w-[85vw] shrink-0 flex-col justify-between bg-[#745BB8] select-none shadow-lg transition-transform duration-300 lg:sticky lg:top-0 lg:z-40 lg:max-w-none lg:translate-x-0 lg:shadow-none">
    
        <div class="lg:overflow-y-auto no-scrollbar">
            <div class="flex items-center border-b border-white/10">
            <a href="{{ route('admin.dashboard') }}" wire:navigate
                @click="mobileOpen = false"
                title="Ke Dashboard Admin"
                class="flex flex-1 items-center justify-start gap-3 px-6 py-5 hover:bg-white/5 transition">
                <img src="{{ asset('assets/logo-putih.png') }}" alt="Artiv" class="h-8 w-auto shrink-0">
                <div class="leading-tight">
                    <p class="text-base font-bold text-white lowercase tracking-wide">artiv</p>
                    <p class="text-sm text-white/60 font-medium">Admin Panel</p>
                </div>
            </a>
                <button type="button" @click="mobileOpen = false" aria-label="Tutup menu"
                        class="mr-3 flex h-9 w-9 items-center justify-center rounded-lg text-white/70 hover:bg-white/10 hover:text-white lg:hidden">
                    <x-heroicon-o-x-mark class="w-5 h-5" />
                </button>
            </div>

            <nav class="px-4 py-4 space-y-6">
                @foreach ($menuGroups as $group)
                    <div>
                        <p class="mb-2 px-3 text-[10px] font-bold tracking-wider text-white/40 uppercase">
                            {{ $group['title'] }}
                        </p>

                        <ul class="space-y-1">
                            @foreach ($group['items'] as $item)
                                @if ($item['type'] === 'link')
                                    @php
                                        $hasRoute = \Illuminate\Support\Facades\Route::has($item['route']);
                                        $itemUrl  = $hasRoute ? route($item['route']) : '#';
                                        $activeExpr = ! $hasRoute
                                            ? 'false'
                                            : "\$store.spa.isActive('{$itemUrl}')";
                                    @endphp
                                    <li>
                                        <a href="{{ $itemUrl }}"
                                        @if($hasRoute) wire:navigate @endif
                                        @click="mobileOpen = false"
                                        title="{{ $item['label'] }}"
                                        x-data
                                        :class="{{ $activeExpr }}
                                                ? 'bg-white/20 text-white font-semibold shadow-sm'
                                                : 'text-white/70 hover:bg-white/10 hover:text-white font-medium'"
                                        class="group relative flex items-center justify-center lg:justify-start gap-3 rounded-xl p-2.5 lg:px-3 lg:py-2.5 text-sm transition-all duration-150 text-white/70">

                                            <span x-show="{{ $activeExpr }}" x-cloak
                                                class="absolute left-0 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-[#D5FC55]"></span>

                                            <span class="flex h-5 w-5 items-center justify-center shrink-0"
                                                :class="{{ $activeExpr }} ? 'text-[#D5FC55]' : 'text-white/60 group-hover:text-white'">
                                                <x-dynamic-component :component="'heroicon-o-' . $item['icon']" class="w-4 h-4" />
                                            </span>

                                            <span class="flex-1 whitespace-normal break-words">{{ $item['label'] }}</span>

                                            @if (isset($item['badge_key']))
                                                @php $badgeVal = (int) ($sidebarBadges[$item['badge_key']] ?? 0); @endphp
                                                <span data-sidebar-badge="{{ $item['badge_key'] }}"
                                                      class="ml-auto inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full text-[11px] font-bold bg-[#D5FC55] text-[#4A3A7A] shrink-0 {{ $badgeVal > 0 ? '' : 'hidden' }}">
                                                    {{ $badgeVal }}
                                                </span>
                                            @endif
                                        </a>
                                    </li>

                                @elseif ($item['type'] === 'dropdown')
                                    @php
                                        $parentActiveExpr = "\$store.spa.isActive('{$item['base']}')";
                                        $parentActiveInit = request()->routeIs('admin.akun.*');
                                    @endphp
                                    <li class="relative"
                                        x-data="{ open: {{ $parentActiveInit ? 'true' : 'false' }} }"
                                        x-effect="if ({{ $parentActiveExpr }}) open = true">

                                        <button type="button"
                                            @click="open = !open"
                                            title="{{ $item['label'] }}"
                                            :class="{{ $parentActiveExpr }}
                                                ? 'bg-white/20 text-white font-semibold'
                                                : 'text-white/70 hover:bg-white/10 hover:text-white font-medium'"
                                            class="group relative w-full flex items-center justify-start gap-3 rounded-xl px-3 py-2.5 text-sm transition-all duration-150 text-white/70">

                                            <span class="flex h-5 w-5 items-center justify-center shrink-0"
                                                :class="{{ $parentActiveExpr }} ? 'text-[#D5FC55]' : 'text-white/60 group-hover:text-white'">
                                                <x-dynamic-component :component="'heroicon-o-' . $item['icon']" class="w-4 h-4" />
                                            </span>

                                            <span class="flex-1 text-left truncate">{{ $item['label'] }}</span>

                                            @if (isset($item['badge_key']))
                                                @php $parentBadgeVal = (int) ($sidebarBadges[$item['badge_key']] ?? 0); @endphp
                                                <span data-sidebar-badge="{{ $item['badge_key'] }}"
                                                      class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full text-[11px] font-bold bg-[#D5FC55] text-[#4A3A7A] shrink-0 {{ $parentBadgeVal > 0 ? '' : 'hidden' }}">
                                                    {{ $parentBadgeVal }}
                                                </span>
                                            @endif

                                            <x-heroicon-o-chevron-down class="w-3.5 h-3.5 transition-transform duration-200"
                                                x-bind:class="open && 'rotate-180'" />
                                        </button>

                                        <ul x-show="open" x-collapse
                                            class="mt-1 ml-4 pl-3 border-l border-white/20 space-y-1">
                                            @foreach ($item['children'] as $child)
                                                @php
                                                    $childHasRoute = \Illuminate\Support\Facades\Route::has($child['route']);
                                                    $childUrl      = $childHasRoute ? route($child['route']) : '#';
                                                    $childActiveExpr = $childHasRoute
                                                        ? "\$store.spa.isActive('{$childUrl}')"
                                                        : 'false';
                                                @endphp
                                                <li>
                                                    <a href="{{ $childUrl }}"
                                                    @if($childHasRoute) wire:navigate @endif
                                                    @click="mobileOpen = false"
                                                    x-data
                                                    :class="{{ $childActiveExpr }}
                                                            ? 'bg-white/20 text-[#D5FC55] font-semibold'
                                                            : 'text-white/70 hover:bg-white/10 hover:text-white font-medium'"
                                                    class="flex items-center justify-between gap-2 px-3 py-2 text-sm rounded-lg transition-colors text-white/70">
                                                        <span class="truncate">{{ $child['label'] }}</span>
                                                        @if (isset($child['badge_key']))
                                                            @php $childBadgeVal = (int) ($sidebarBadges[$child['badge_key']] ?? 0); @endphp
                                                            <span data-sidebar-badge="{{ $child['badge_key'] }}"
                                                                  class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full text-[11px] font-bold bg-[#D5FC55] text-[#4A3A7A] shrink-0 {{ $childBadgeVal > 0 ? '' : 'hidden' }}">
                                                                {{ $childBadgeVal }}
                                                            </span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>

                                        <div x-show="flyout" x-cloak
                                            x-transition:enter="transition ease-out duration-150"
                                            x-transition:enter-start="opacity-0 -translate-x-2"
                                            x-transition:enter-end="opacity-100 translate-x-0"
                                            class="lg:hidden absolute left-full top-0 ml-3 w-48 rounded-2xl bg-[#6249A8] p-2 shadow-xl border border-white/15 z-50">
                                            <p class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-white/50">
                                                {{ $item['label'] }}
                                            </p>
                                            <ul class="space-y-1 mt-1">
                                                @foreach ($item['children'] as $child)
                                                    @php
                                                        $childHasRoute = \Illuminate\Support\Facades\Route::has($child['route']);
                                                        $childUrl      = $childHasRoute ? route($child['route']) : '#';
                                                        $childActiveExpr = $childHasRoute
                                                            ? "\$store.spa.isActive('{$childUrl}')"
                                                            : 'false';
                                                    @endphp
                                                    <li>
                                                        <a href="{{ $childUrl }}"
                                                        @if($childHasRoute) wire:navigate @endif
                                                        x-data
                                                        :class="{{ $childActiveExpr }}
                                                                ? 'bg-white/20 text-[#D5FC55] font-semibold'
                                                                : 'text-white/80 hover:bg-white/10 hover:text-white font-medium'"
                                                        class="block px-3 py-2 text-xs rounded-xl transition-colors text-white/70">
                                                            {{ $child['label'] }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </div>

    <div class="border-t border-white/10 p-4">

        @php
            $sidebarUser = auth()->user();
            $sidebarAvatarUrl = $sidebarUser?->avatar_url ? \App\Helpers\R2Helper::url($sidebarUser->avatar_url) : null;
        @endphp
        <div class="mb-3 flex items-center justify-start gap-3 px-2"
            title="{{ $sidebarUser?->full_name ?? 'Admin' }}">
            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white/20 text-sm font-bold text-white shrink-0 overflow-hidden border border-white/25">
                @if ($sidebarAvatarUrl)
                    <img src="{{ $sidebarAvatarUrl }}" alt="{{ $sidebarUser?->full_name }}" class="w-full h-full object-cover">
                @else
                    {{ strtoupper(substr($sidebarUser?->full_name ?? 'AD', 0, 1)) }}
                @endif
            </div>
            <div class="min-w-0 leading-tight">
                <p class="text-sm font-bold text-white truncate">{{ $sidebarUser?->full_name ?? 'Admin' }}</p>
                <p class="text-[11px] text-white/60 capitalize">{{ $sidebarUser?->role ?? 'admin' }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}"
              onsubmit="const m = document.querySelector('meta[name=csrf-token]'); if (m) this.querySelector('input[name=_token]').value = m.content;">
            @csrf
            <button type="submit"
                    title="Keluar"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#D5FC55] py-2.5 text-sm font-bold text-[#4A3A7A] shadow-sm transition hover:bg-[#C0E83F]">
                <x-heroicon-o-arrow-right-on-rectangle class="w-4 h-4 shrink-0" />
                <span>Keluar</span>
            </button>
        </form>
        </div>
    </aside>
</div>
@include('partials.sidebar-badge-script')
@endpersist