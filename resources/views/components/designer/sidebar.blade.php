@php
    $menus = [
        ['label' => 'Dashboard',          'route' => 'designer.dashboard',        'icon' => 'grid',      'exact' => true],
        ['label' => 'Job Pool',           'route' => 'designer.job-pool',         'icon' => 'briefcase', 'exact' => false],
        ['label' => 'Pekerjaan Saya',     'route' => 'designer.pekerjaan.index',   'icon' => 'check',     'exact' => false],
        ['label' => 'Riwayat Pekerjaan',  'route' => 'designer.riwayat',          'icon' => 'history',   'exact' => false],
    ];
@endphp

@persist('designer-sidebar')
<aside class="sticky top-0 z-40 flex h-screen w-[72px] lg:w-64 shrink-0 flex-col justify-between bg-[#745BB8] select-none transition-all duration-300 shadow-lg lg:shadow-none">

    <div class="lg:overflow-y-auto no-scrollbar">
        <a href="{{ route('designer.dashboard') }}" wire:navigate
           title="Ke Dashboard Designer"
           class="flex items-center justify-center lg:justify-start gap-3 px-3 lg:px-6 py-5 border-b border-white/10 hover:bg-white/5 transition">
            <img src="{{ asset('assets/logo-putih.png') }}" alt="Artiv" class="h-8 w-auto shrink-0">
            <div class="hidden lg:block leading-tight">
                <p class="text-base font-semibold text-white lowercase">artiv</p>
                <p class="text-sm text-white/60">Designer Panel</p>
            </div>
        </a>

        {{-- Menu --}}
        <nav class="px-2.5 lg:px-4 pt-5 lg:pt-6">
            <p class="hidden lg:block mb-2 px-2 text-xs font-medium tracking-wide text-white/50 uppercase">Menu</p>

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

                            <span class="hidden lg:inline flex-1">{{ $menu['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>

    <div class="border-t border-white/10 p-2.5 lg:p-4">

        @php
            $sidebarUser = auth()->user();
            $sidebarAvatarUrl = $sidebarUser?->avatar_url ? \App\Helpers\R2Helper::url($sidebarUser->avatar_url) : null;
        @endphp
        <div class="mb-3 flex items-center justify-center lg:justify-start gap-3 px-0 lg:px-2"
             title="{{ $sidebarUser?->full_name ?? 'Designer' }}">
            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white/20 text-sm font-semibold text-white shrink-0 overflow-hidden border border-white/25">
                @if ($sidebarAvatarUrl)
                    <img src="{{ $sidebarAvatarUrl }}" alt="{{ $sidebarUser?->full_name }}" class="w-full h-full object-cover">
                @else
                    {{ strtoupper(substr($sidebarUser?->full_name ?? 'DS', 0, 1)) }}
                @endif
            </div>
            <div class="hidden lg:block min-w-0 leading-tight">
                <p class="text-sm font-medium text-white truncate">{{ $sidebarUser?->full_name ?? 'Designer' }}</p>
                <p class="text-xs text-white/60 capitalize">{{ $sidebarUser?->role ?? 'designer' }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    title="Keluar"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#D5FC55] py-2.5 text-sm font-semibold text-[#4A3A7A] transition hover:bg-[#C0E83F]">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 17l5-5-5-5" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12H9" />
                </svg>
                <span class="hidden lg:inline">Keluar</span>
            </button>
        </form>
    </div>
</aside>
@endpersist