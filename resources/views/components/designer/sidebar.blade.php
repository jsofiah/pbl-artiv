@php
    $sidebarBadges = $sidebarBadges ?? [];

    $menus = [
        ['label' => 'Dashboard',          'route' => 'designer.dashboard',         'icon' => 'grid',      'exact' => true],
        ['label' => 'Job Pool',           'route' => 'designer.job-pool',          'icon' => 'briefcase', 'exact' => false, 'badge_key' => 'designer.job-pool'],
        ['label' => 'Pekerjaan Saya',     'route' => 'designer.pekerjaan.index',   'icon' => 'check',     'exact' => false, 'badge_key' => 'designer.pekerjaan'],
        ['label' => 'Riwayat Pekerjaan',  'route' => 'designer.riwayat',           'icon' => 'history',   'exact' => false, 'badge_key' => 'designer.riwayat'],
    ];
@endphp

@persist('designer-sidebar')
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
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5">
            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>

    <div x-show="mobileOpen" x-cloak
         x-transition.opacity
         @click="mobileOpen = false"
         class="fixed inset-0 z-40 bg-black/50 lg:hidden"></div>

    <aside :class="mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 max-w-[85vw] shrink-0 flex-col justify-between bg-[#745BB8] select-none shadow-lg transition-transform duration-300 lg:sticky lg:top-0 lg:z-40 lg:h-screen lg:max-w-none lg:translate-x-0 lg:shadow-none">
        
        <div class="lg:overflow-y-auto no-scrollbar">
            <div class="flex items-center border-b border-white/10">
                <a href="{{ route('designer.dashboard') }}" wire:navigate
                @click="mobileOpen = false"
                title="Ke Dashboard Designer"
                class="flex items-center justify-center lg:justify-start gap-3 px-3 lg:px-6 py-5 border-b border-white/10 hover:bg-white/5 transition">
                    <img src="{{ asset('assets/logo-putih.png') }}" alt="Artiv" class="h-8 w-auto shrink-0">
                    <div class="leading-tight">
                        <p class="text-base font-semibold text-white lowercase">artiv</p>
                        <p class="text-sm text-white/60">Designer Panel</p>
                    </div>
                </a>

                <button type="button" @click="mobileOpen = false" aria-label="Tutup menu"
                        class="mr-3 flex h-9 w-9 items-center justify-center rounded-lg text-white/70 hover:bg-white/10 hover:text-white lg:hidden">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>

            <nav class="px-4 pt-6">
                <p class="mb-2 px-2 text-xs font-medium tracking-wide text-white/50 uppercase">Menu</p>

                <ul class="space-y-1">
                    @foreach ($menus as $menu)
                        @php
                            $menuUrl = route($menu['route']);
                            $activeExpr = $menu['exact']
                                ? "\$store.spa.isActiveExact('{$menuUrl}')"
                                : "\$store.spa.isActive('{$menuUrl}')";
                        @endphp
                        <li>
                            <a href="{{ $menuUrl }}"
                            wire:navigate
                            @click="mobileOpen = false"
                            title="{{ $menu['label'] }}"
                            x-data
                            :class="{{ $activeExpr }}
                                    ? 'bg-white/20 text-white font-semibold'
                                    : 'text-white/70 hover:bg-white/10 hover:text-white'"
                            class="group relative flex items-center justify-center lg:justify-start gap-3 rounded-xl p-2.5 lg:px-3 lg:py-2.5 text-sm transition-colors text-white/70">

                                <span x-show="{{ $activeExpr }}" x-cloak
                                    class="absolute left-0 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-[#D5FC55]"></span>

                                <span class="flex h-5 w-5 items-center justify-center shrink-0"
                                    :class="{{ $activeExpr }} ? 'text-[#D5FC55]' : 'text-white/60 group-hover:text-white'">
                                    @switch($menu['icon'])
                                        @case('grid')
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5">
                                                <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                                                <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                                                <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                                                <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                                            </svg>
                                            @break
                                        @case('briefcase')
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5">
                                                <rect x="3" y="7" width="18" height="13" rx="2"/>
                                                <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                            </svg>
                                            @break
                                        @case('check')
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5">
                                                <rect x="3" y="4" width="18" height="17" rx="2"/>
                                                <path stroke-linecap="round" d="m8 12 3 3 5-6"/>
                                            </svg>
                                            @break
                                        @case('history')
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5">
                                                <path d="M3 12a9 9 0 1 0 3-6.7"/>
                                                <path stroke-linecap="round" d="M3 4v5h5"/>
                                                <path stroke-linecap="round" d="M12 7v5l3.5 2"/>
                                            </svg>
                                            @break
                                    @endswitch
                                </span>

                                <span class="flex-1">{{ $menu['label'] }}</span>

                                @if (isset($menu['badge_key']))
                                    @php $badgeVal = (int) ($sidebarBadges[$menu['badge_key']] ?? 0); @endphp
                                    <span data-sidebar-badge="{{ $menu['badge_key'] }}"
                                          class="ml-auto inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full text-[11px] font-bold bg-[#D5FC55] text-[#4A3A7A] shrink-0 {{ $badgeVal > 0 ? '' : 'hidden' }}">
                                        {{ $badgeVal }}
                                    </span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>

        <div class="border-t border-white/10 p-4">

            @php
                $sidebarUser = auth()->user();
                $sidebarAvatarUrl = $sidebarUser?->avatar_url ? \App\Helpers\R2Helper::url($sidebarUser->avatar_url) : null;
            @endphp
            <div class="mb-3 flex items-center justify-start gap-3 px-2"
                title="{{ $sidebarUser?->full_name ?? 'Designer' }}">
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white/20 text-sm font-semibold text-white shrink-0 overflow-hidden border border-white/25">
                    @if ($sidebarAvatarUrl)
                        <img src="{{ $sidebarAvatarUrl }}" alt="{{ $sidebarUser?->full_name }}" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr($sidebarUser?->full_name ?? 'DS', 0, 1)) }}
                    @endif
                </div>
                <div class="min-w-0 leading-tight">
                    <p class="text-sm font-medium text-white truncate">{{ $sidebarUser?->full_name ?? 'Designer' }}</p>
                    <p class="text-xs text-white/60 capitalize">{{ $sidebarUser?->role ?? 'designer' }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}"
                  onsubmit="const m = document.querySelector('meta[name=csrf-token]'); if (m) this.querySelector('input[name=_token]').value = m.content;">
                @csrf
                <button type="submit"
                        title="Keluar"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#D5FC55] py-2.5 text-sm font-semibold text-[#4A3A7A] transition hover:bg-[#C0E83F]">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 17l5-5-5-5" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12H9" />
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>
</div>
@include('partials.sidebar-badge-script')
@endpersist