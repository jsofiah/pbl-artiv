@php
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
                    'type'     => 'dropdown',
                    'label'    => 'Manajemen Akun',
                    'icon'     => 'users',
                    'base'     => '/admin/akun',
                    'children' => [
                        ['route' => 'admin.akun.designer', 'label' => 'Akun Designer'],
                        ['route' => 'admin.akun.admin',    'label' => 'Akun Admin'],
                        ['route' => 'admin.akun.customer', 'label' => 'Akun Customer'],
                    ],
                ],
                ['type' => 'link', 'label' => 'Manajemen Katalog',       'route' => 'admin.katalog.index',       'icon' => 'squares-2x2',     'exact' => false],
                ['type' => 'link', 'label' => 'Manajemen Harga Express', 'route' => 'admin.harga-express.index', 'icon' => 'currency-dollar', 'exact' => false],
                ['type' => 'link', 'label' => 'Manajemen File',          'route' => 'admin.manajemen-file.index','icon' => 'folder',          'exact' => false],
                ['type' => 'link', 'label' => 'Manajemen Galeri',        'route' => 'admin.galeri.index',        'icon' => 'photo',           'exact' => false],
            ],
        ],
        [
            'title' => 'OPERASIONAL',
            'items' => [
                ['type' => 'link', 'label' => 'Monitoring Pekerjaan',  'route' => 'admin.monitoring', 'icon' => 'chart-bar',            'exact' => false],
                ['type' => 'link', 'label' => 'Laporan & Statistik',   'route' => 'admin.laporan',    'icon' => 'document-chart-bar',   'exact' => false],
            ],
        ],
        [
            'title' => 'SISTEM',
            'items' => [
                ['type' => 'link', 'label' => 'Pengaturan', 'route' => 'admin.pengaturan', 'icon' => 'cog-6-tooth', 'exact' => false],
            ],
        ],
    ];
@endphp

@persist('admin-sidebar')
<aside class="sticky top-0 z-40 flex h-screen w-[72px] lg:w-64 shrink-0 flex-col justify-between bg-[#745BB8] select-none transition-all duration-300 shadow-lg lg:shadow-none">

    <div class="lg:overflow-y-auto no-scrollbar">

        <a href="{{ route('admin.dashboard') }}" wire:navigate
           title="Ke Dashboard Admin"
           class="flex items-center justify-center lg:justify-start gap-3 px-3 lg:px-6 py-5 border-b border-white/10 hover:bg-white/5 transition">
            <img src="{{ asset('assets/logo-putih.png') }}" alt="Artiv" class="h-8 w-auto shrink-0">
            <div class="hidden lg:block leading-tight">
                <p class="text-base font-bold text-white lowercase tracking-wide">artiv</p>
                <p class="text-sm text-white/60 font-medium">Admin Panel</p>
            </div>
        </a>

        <nav class="px-2.5 lg:px-4 py-4 space-y-5 lg:space-y-6">
            @foreach ($menuGroups as $group)
                <div>
                    <p class="hidden lg:block mb-2 px-3 text-[10px] font-bold tracking-wider text-white/40 uppercase">
                        {{ $group['title'] }}
                    </p>
                    <div class="lg:hidden mx-auto mb-2 w-6 border-t border-white/15"></div>

                    <ul class="space-y-1">
                        @foreach ($group['items'] as $item)
                            {{-- ================= LINK BIASA ================= --}}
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
                                            <x-dynamic-component :component="'heroicon-o-' . $item['icon']" class="w-5 h-5 lg:w-4 lg:h-4" />
                                        </span>

                                        <span class="hidden lg:inline flex-1 whitespace-normal break-words">{{ $item['label'] }}</span>
                                    </a>
                                </li>

                            {{-- ================= DROPDOWN ================= --}}
                            @elseif ($item['type'] === 'dropdown')
                                @php
                                    $parentActiveExpr = "\$store.spa.isActive('{$item['base']}')";
                                    $parentActiveInit = request()->routeIs('admin.akun.*');
                                @endphp
                                <li class="relative"
                                    x-data="{ open: {{ $parentActiveInit ? 'true' : 'false' }}, flyout: false }"
                                    @click.outside="flyout = false">

                                    <button type="button"
                                        @click="if (window.innerWidth < 1024) { flyout = !flyout } else { open = !open }"
                                        title="{{ $item['label'] }}"
                                        :class="{{ $parentActiveExpr }}
                                            ? 'bg-white/20 text-white font-semibold'
                                            : 'text-white/70 hover:bg-white/10 hover:text-white font-medium'"
                                        class="group relative w-full flex items-center justify-center lg:justify-start gap-3 rounded-xl p-2.5 lg:px-3 lg:py-2.5 text-sm transition-all duration-150 text-white/70">

                                        <span x-show="{{ $parentActiveExpr }}" x-cloak
                                              class="lg:hidden absolute left-0 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-[#D5FC55]"></span>

                                        <span class="flex h-5 w-5 items-center justify-center shrink-0"
                                              :class="{{ $parentActiveExpr }} ? 'text-[#D5FC55]' : 'text-white/60 group-hover:text-white'">
                                            <x-dynamic-component :component="'heroicon-o-' . $item['icon']" class="w-5 h-5 lg:w-4 lg:h-4" />
                                        </span>

                                        <span class="hidden lg:inline flex-1 text-left truncate">{{ $item['label'] }}</span>

                                        <x-heroicon-o-chevron-down class="hidden lg:block w-3.5 h-3.5 transition-transform duration-200"
                                            x-bind:class="open && 'rotate-180'" />
                                    </button>

                                    {{-- Submenu Children (Desktop inline) --}}
                                    <ul x-show="open" x-collapse
                                        class="hidden lg:block mt-1 ml-4 pl-3 border-l border-white/20 space-y-1">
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
                                                        : 'text-white/70 hover:bg-white/10 hover:text-white font-medium'"
                                                   class="block px-3 py-2 text-sm rounded-lg transition-colors text-white/70">
                                                    {{ $child['label'] }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>

                                    {{-- Submenu Flyout (Mobile/Tablet icon-only) --}}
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

    <div class="border-t border-white/10 p-2.5 lg:p-4">

        @php
            $sidebarUser = auth()->user();
            $sidebarAvatarUrl = $sidebarUser?->avatar_url ? \App\Helpers\R2Helper::url($sidebarUser->avatar_url) : null;
        @endphp
        <div class="mb-3 flex items-center justify-center lg:justify-start gap-3 px-0 lg:px-2"
             title="{{ $sidebarUser?->full_name ?? 'Admin' }}">
            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white/20 text-sm font-bold text-white shrink-0 overflow-hidden border border-white/25">
                @if ($sidebarAvatarUrl)
                    <img src="{{ $sidebarAvatarUrl }}" alt="{{ $sidebarUser?->full_name }}" class="w-full h-full object-cover">
                @else
                    {{ strtoupper(substr($sidebarUser?->full_name ?? 'AD', 0, 1)) }}
                @endif
            </div>
            <div class="hidden lg:block min-w-0 leading-tight">
                <p class="text-sm font-bold text-white truncate">{{ $sidebarUser?->full_name ?? 'Admin' }}</p>
                <p class="text-[11px] text-white/60 capitalize">{{ $sidebarUser?->role ?? 'admin' }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    title="Keluar"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#D5FC55] py-2.5 text-sm font-bold text-[#4A3A7A] shadow-sm transition hover:bg-[#C0E83F]">
                <x-heroicon-o-arrow-right-on-rectangle class="w-4 h-4 shrink-0" />
                <span class="hidden lg:inline">Keluar</span>
            </button>
        </form>

    </div>
</aside>
@endpersist