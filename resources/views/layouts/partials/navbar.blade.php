@php
    $isCustomerDashboard = request()->routeIs('customer-dashboard');
    $isWorkstation = request()->routeIs('workstation');
    $isOwnerPortal = request()->routeIs('owner');
    $isCheckTicket = request()->routeIs('check-ticket');

    $userRole = auth()->check() ? auth()->user()->role : null;
    $cleanUserName = auth()->check()
        ? trim(preg_replace('/\s*\((owner|staff|customer)\)\s*/i', '', auth()->user()->name))
        : '';
    $initialAvatarUrl = auth()->check() ? auth()->user()->avatar_url : null;

    if ($userRole === 'owner') {
        $brandUrl = route('owner');
        $brandSubtitle = 'Owner Workspace';
    } elseif ($userRole === 'staff') {
        $brandUrl = route('workstation');
        $brandSubtitle = 'Konsol Kasir';
    } elseif ($userRole === 'customer') {
        $brandUrl = route('customer-dashboard');
        $brandSubtitle = 'Portal Pelanggan';
    } else {
        $brandUrl = route('home');
        $brandSubtitle = 'Pet Care Studio';
    }
@endphp

<!-- Main Navigation Header (Includes Announcement Strip Inside Landmark) -->
<header
    x-data="{
        mobileMenuOpen: false,
        avatarUrl: @js($initialAvatarUrl),
        activeTab: (window.location.hash === '#katalog' ? 'katalog' : 'beranda'),
        _onHashChange: null,
        _onScroll: null,
        init() {
            const evaluateTab = () => {
                if (window.location.hash === '#katalog') {
                    this.activeTab = 'katalog';
                } else if (window.location.hash === '#beranda' || window.location.hash === '') {
                    this.activeTab = 'beranda';
                }
            };

            evaluateTab();
            this._onHashChange = () => evaluateTab();
            window.addEventListener('hashchange', this._onHashChange);

            const katalogEl = document.getElementById('katalog');
            if (katalogEl) {
                this._onScroll = () => {
                    const rect = katalogEl.getBoundingClientRect();
                    this.activeTab = rect.top <= 180 ? 'katalog' : 'beranda';
                };

                window.addEventListener('scroll', this._onScroll, { passive: true });
                this.$nextTick(() => this._onScroll());
            }
        },
        destroy() {
            if (this._onHashChange) {
                window.removeEventListener('hashchange', this._onHashChange);
            }
            if (this._onScroll) {
                window.removeEventListener('scroll', this._onScroll);
            }
        }
    }"
    @avatar-updated.window="avatarUrl = ($event.detail && 'url' in $event.detail) ? $event.detail.url : null"
    @keydown.escape.window="mobileMenuOpen = false"
    class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b-3 border-black print:hidden"
>
    <!-- Top Notice Banner (Contained Inside Header Landmark, wraps cleanly on 320px) -->
    <div class="bg-[#2D6A4F] border-b-2 border-black px-3 sm:px-4 py-1.5 text-center text-[11px] sm:text-xs font-bold tracking-wide uppercase text-[#FDFBF7] flex flex-wrap items-center justify-center gap-1.5 sm:gap-2 shadow-xs">
        <span class="inline-block w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#FFBA08] border border-black animate-ping shrink-0" aria-hidden="true"></span>
        <span>
            <span class="hidden md:inline">AntreanKu Engine &bull; </span>Official Business Template: PAWSH! Studio
        </span>
    </div>

    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 sm:h-20 gap-2 sm:gap-4">

            <!-- LEFT CLUSTER: BRAND + DESKTOP NAVIGATION TABS -->
            <div class="flex items-center gap-3 lg:gap-5 min-w-0">
                <a href="{{ $brandUrl }}" wire:navigate.hover class="flex items-center gap-2 sm:gap-3 group min-w-0">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-white border-2 border-black rounded-xl shadow-[2px_2px_0px_0px_#121212] sm:shadow-[3px_3px_0px_0px_#121212] p-1 flex items-center justify-center shrink-0 transition-transform group-hover:translate-x-[-1px] group-hover:translate-y-[-1px]">
                        <img src="{{ asset('assets/PAWSH_logo.svg') }}" alt="PAWSH! Logo" class="w-full h-full object-contain">
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-display font-black text-lg sm:text-2xl tracking-tight text-black leading-none truncate">PAWSH!</span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2D6A4F] truncate">{{ $brandSubtitle }}</span>
                    </div>
                </a>

                <div class="hidden lg:block h-8 w-[2px] bg-black/20 shrink-0" aria-hidden="true"></div>

                <!-- Desktop Navigation Tabs (lg+ so 768px tablet uses clean drawer without overflow) -->
                <nav class="hidden lg:flex items-center gap-2 shrink-0" aria-label="Navigasi Utama">
                    @if ($userRole === 'owner')
                        <a href="{{ route('owner') }}" wire:navigate.hover class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center gap-1.5 whitespace-nowrap transition-all {{ $isOwnerPortal ? 'bg-[#FFBA08] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-stone-50 hover:bg-[#FAF0CA] text-stone-700 hover:text-black shadow-[1px_1px_0px_0px_#000]' }}">
                            <x-lucide-shield-check class="w-4 h-4 stroke-[2.5]" />
                            <span>Panel Owner</span>
                        </a>
                        <a href="{{ route('workstation') }}" wire:navigate.hover class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center gap-1.5 whitespace-nowrap transition-all {{ $isWorkstation ? 'bg-[#BEE1E6] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-stone-50 hover:bg-[#BEE1E6]/50 text-stone-700 hover:text-black shadow-[1px_1px_0px_0px_#000]' }}">
                            <x-lucide-clipboard-list class="w-4 h-4 stroke-[2.5]" />
                            <span>Meja Kasir</span>
                        </a>
                    @elseif ($userRole === 'staff')
                        <a href="{{ route('workstation') }}" wire:navigate.hover class="px-3.5 py-2 rounded-xl border-2 border-black bg-[#BEE1E6] text-black font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] flex items-center gap-2 whitespace-nowrap">
                            <span class="w-2 h-2 rounded-full bg-[#2D6A4F] animate-pulse" aria-hidden="true"></span>
                            <x-lucide-clipboard-list class="w-4 h-4 stroke-[2.5]" />
                            <span>Meja Kasir &amp; Antrean</span>
                        </a>
                    @elseif ($userRole === 'customer')
                        <a href="{{ route('home') }}" wire:navigate.hover class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider whitespace-nowrap transition-all {{ request()->routeIs('home') ? 'bg-[#FAF0CA] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-stone-50 hover:bg-[#FAF0CA]/50 text-stone-700 hover:text-black shadow-[1px_1px_0px_0px_#000]' }}">
                            Beranda
                        </a>
                        <a href="{{ route('customer-dashboard') }}" wire:navigate.hover class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center gap-1.5 whitespace-nowrap transition-all {{ $isCustomerDashboard ? 'bg-[#A7D7C5] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-stone-50 hover:bg-[#A7D7C5]/50 text-stone-700 hover:text-black shadow-[1px_1px_0px_0px_#000]' }}">
                            <x-lucide-ticket class="w-4 h-4 text-[#2D6A4F] stroke-[2.5]" />
                            <span>Antrean Saya</span>
                        </a>
                        <a href="{{ route('booking') }}" wire:navigate.hover class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] flex items-center gap-1.5 whitespace-nowrap transition-all {{ request()->routeIs('booking') ? 'bg-[#FFBA08] text-black' : 'bg-stone-50 hover:bg-[#FFBA08] text-stone-800' }}">
                            <x-lucide-calendar-plus class="w-4 h-4 stroke-[2.5]" />
                            <span>Pesan Antrean</span>
                        </a>
                    @else
                        @if (request()->routeIs('home'))
                            <a
                                href="{{ route('home') }}#beranda"
                                @click="activeTab = 'beranda'"
                                :class="activeTab === 'beranda'
                                    ? 'bg-[#FAF0CA] text-black border-black shadow-[2px_2px_0px_0px_#000] font-black'
                                    : 'border-transparent text-stone-700 hover:border-black hover:bg-[#FAF0CA]/50 font-bold'"
                                class="px-3 py-2 rounded-xl border-2 font-display text-xs uppercase tracking-wider whitespace-nowrap transition-all"
                            >
                                Beranda
                            </a>
                            <a
                                href="{{ route('home') }}#katalog"
                                @click="activeTab = 'katalog'"
                                :class="activeTab === 'katalog'
                                    ? 'bg-[#FAF0CA] text-black border-black shadow-[2px_2px_0px_0px_#000] font-black'
                                    : 'border-transparent text-stone-700 hover:border-black hover:bg-[#FAF0CA]/50 font-bold'"
                                class="px-3 py-2 rounded-xl border-2 font-display text-xs uppercase tracking-wider whitespace-nowrap transition-all"
                            >
                                Katalog Layanan
                            </a>
                        @else
                            <a href="{{ route('home') }}" wire:navigate.hover class="px-3 py-2 rounded-xl border-2 border-transparent hover:border-black font-display font-bold text-xs uppercase tracking-wider text-stone-700 hover:text-black hover:bg-[#FAF0CA]/50 whitespace-nowrap transition-all">
                                Beranda
                            </a>
                            <a href="{{ route('home') }}#katalog" wire:navigate.hover class="px-3 py-2 rounded-xl border-2 border-transparent hover:border-black font-display font-bold text-xs uppercase tracking-wider text-stone-700 hover:text-black hover:bg-[#FAF0CA]/50 whitespace-nowrap transition-all">
                                Katalog Layanan
                            </a>
                        @endif
                        <a href="{{ route('check-ticket') }}" wire:navigate.hover class="px-3 py-2 rounded-xl border-2 font-display text-xs uppercase tracking-wider whitespace-nowrap transition-all {{ $isCheckTicket ? 'bg-[#A7D7C5] text-black border-black shadow-[2px_2px_0px_0px_#000] font-black' : 'border-transparent text-stone-700 hover:border-black hover:bg-[#A7D7C5]/40 font-bold' }}">
                            Cek Tiket
                        </a>
                    @endif
                </nav>
            </div>

            <!-- RIGHT CLUSTER: DESKTOP ACTIONS + MOBILE/TABLET CONTROLS -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <div class="hidden lg:flex items-center gap-2.5">
                    @guest
                        <a href="{{ route('login') }}" wire:navigate.hover class="px-3.5 py-2 rounded-xl border-2 border-black bg-white hover:bg-stone-50 text-black font-display font-bold text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#121212] transition-all hover:translate-x-[-1px] hover:translate-y-[-1px] whitespace-nowrap">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" wire:navigate.hover class="px-3.5 py-2 rounded-xl border-2 border-black bg-[#A7D7C5] hover:bg-[#2D6A4F] hover:text-[#FAF0CA] text-black font-display font-bold text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#121212] transition-all hover:translate-x-[-1px] hover:translate-y-[-1px] whitespace-nowrap">
                            Daftar
                        </a>
                        <a href="{{ route('booking') }}" wire:navigate class="px-4 py-2.5 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_0px_#121212] transition-all hover:bg-[#2D6A4F] hover:text-[#FFBA08] hover:translate-x-[-1px] hover:translate-y-[-1px] flex items-center gap-1.5 whitespace-nowrap">
                            <x-lucide-calendar-plus class="w-4 h-4 stroke-[2.5]" />
                            <span>Ambil Antrean</span>
                        </a>
                    @else
                        <div class="flex items-center gap-2">
                            <a href="{{ route('profile') }}" wire:navigate.hover class="flex items-center gap-2.5 px-3 py-1.5 rounded-xl border-2 border-black bg-white hover:bg-[#FAF0CA] shadow-[2px_2px_0px_0px_#121212] transition-all hover:translate-x-[-1px] hover:translate-y-[-1px] group {{ request()->routeIs('profile') ? 'bg-[#FAF0CA] ring-2 ring-black' : '' }}" title="Buka Pengaturan Profil Saya">
                                <template x-if="avatarUrl">
                                    <img :src="avatarUrl" alt="{{ $cleanUserName }}" class="w-7 h-7 rounded-lg border-2 border-black object-cover shrink-0 shadow-[1px_1px_0px_0px_#000]">
                                </template>
                                <template x-if="!avatarUrl">
                                    <div class="w-7 h-7 rounded-lg border-2 border-black flex items-center justify-center text-xs font-black shrink-0 shadow-[1px_1px_0px_0px_#000] {{ $userRole === 'owner' ? 'bg-[#FFBA08]' : ($userRole === 'staff' ? 'bg-[#BEE1E6]' : 'bg-[#A7D7C5]') }}">
                                        @if ($userRole === 'owner')
                                            <x-lucide-crown class="w-3.5 h-3.5 text-black stroke-[2.5]" />
                                        @elseif ($userRole === 'staff')
                                            <x-lucide-badge-check class="w-3.5 h-3.5 text-black stroke-[2.5]" />
                                        @else
                                            <x-lucide-user class="w-3.5 h-3.5 text-black stroke-[2.5]" />
                                        @endif
                                    </div>
                                </template>

                                <div class="flex flex-col text-left leading-tight pr-1">
                                    <span class="font-display font-black text-xs text-black group-hover:text-[#2D6A4F] truncate max-w-[130px]">{{ $cleanUserName }}</span>
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-stone-600">
                                        {{ $userRole === 'owner' ? 'Owner' : ($userRole === 'staff' ? 'Staff' : 'Customer') }} &bull; Profil
                                    </span>
                                </div>
                            </a>

                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-2 rounded-xl border-2 border-black bg-white hover:bg-red-50 text-red-700 font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#121212] transition-all hover:translate-x-[-1px] hover:translate-y-[-1px] flex items-center gap-1.5 cursor-pointer whitespace-nowrap" title="Keluar dari akun">
                                    <x-lucide-log-out class="w-3.5 h-3.5 stroke-[2.5]" />
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    @endguest
                </div>

                <!-- Mobile & Tablet Quick CTA (Only for Guest & Customer, hidden for Staff/Owner) -->
                @if (! in_array($userRole, ['owner', 'staff'], true))
                    <a href="{{ route('booking') }}" @auth wire:navigate.hover @else wire:navigate @endauth class="lg:hidden min-h-[44px] px-2.5 sm:px-3.5 py-2 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] flex items-center gap-1.5 shrink-0 whitespace-nowrap">
                        <x-lucide-calendar-plus class="w-4 h-4 stroke-[2.5]" />
                        <span>Antre</span>
                    </a>
                @endif

                <!-- Mobile & Tablet Hamburger Toggle -->
                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    class="lg:hidden min-h-[44px] min-w-[44px] p-2.5 rounded-xl border-2 border-black bg-white text-black shadow-[2px_2px_0px_0px_#000] active:translate-x-[1px] active:translate-y-[1px] cursor-pointer transition-all hover:bg-[#FAF0CA] flex items-center justify-center shrink-0"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-label="Buka Menu Navigasi"
                >
                    <div class="w-5 h-5 flex items-center justify-center relative">
                        <span x-show="!mobileMenuOpen" class="flex items-center justify-center">
                            <x-lucide-menu class="w-5 h-5 stroke-[2.5]" />
                        </span>
                        <span x-show="mobileMenuOpen" x-cloak class="flex items-center justify-center">
                            <x-lucide-x class="w-5 h-5 stroke-[2.5] text-red-700" />
                        </span>
                    </div>
                </button>
            </div>
        </div>
    </div>

    @include('layouts.partials.mobile-drawer')
</header>
