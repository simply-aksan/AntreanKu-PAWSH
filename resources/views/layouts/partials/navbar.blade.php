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
        init() {
            const evaluateTab = () => {
                if (window.location.hash === '#katalog') {
                    this.activeTab = 'katalog';
                } else if (window.location.hash === '#beranda' || window.location.hash === '') {
                    this.activeTab = 'beranda';
                }
            };

            evaluateTab();
            window.addEventListener('hashchange', () => evaluateTab());

            const katalogEl = document.getElementById('katalog');
            if (katalogEl) {
                const handleScroll = () => {
                    const rect = katalogEl.getBoundingClientRect();
                    this.activeTab = rect.top <= 180 ? 'katalog' : 'beranda';
                };

                window.addEventListener('scroll', handleScroll, { passive: true });
                this.$nextTick(() => handleScroll());
            }
        }
    }"
    @avatar-updated.window="avatarUrl = ($event.detail && 'url' in $event.detail) ? $event.detail.url : null"
    @keydown.escape.window="mobileMenuOpen = false"
    class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b-3 border-black print:hidden"
>
    <!-- Top Notice Banner (Contained Inside Header Landmark) -->
    <div class="bg-[#2D6A4F] border-b-2 border-black px-4 py-1.5 text-center text-xs font-bold tracking-wider uppercase text-[#FDFBF7] flex items-center justify-center gap-2 shadow-xs">
        <span class="inline-block w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#FFBA08] border border-black animate-ping shrink-0" aria-hidden="true"></span>
        <span class="tracking-wide">
            <span class="hidden sm:inline">AntreanKu Engine &bull; </span>Official Business Template: PAWSH! Pet Care &amp; Grooming Studio
        </span>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20 gap-4">

            <!-- LEFT CLUSTER: BRAND + NAVIGATION TABS -->
            <div class="flex items-center gap-4 lg:gap-6 shrink-0">
                <a href="{{ $brandUrl }}" class="flex items-center gap-3 group shrink-0">
                    <div class="w-12 h-12 bg-white border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#121212] p-1 flex items-center justify-center transition-transform group-hover:translate-x-[-1px] group-hover:translate-y-[-1px]">
                        <img src="{{ asset('assets/PAWSH_logo.svg') }}" alt="PAWSH! Logo" class="w-full h-full object-contain">
                    </div>
                    <div class="flex flex-col">
                        <span class="font-display font-black text-2xl tracking-tight text-black leading-none">PAWSH!</span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2D6A4F]">{{ $brandSubtitle }}</span>
                    </div>
                </a>

                <div class="hidden md:block h-8 w-[2px] bg-black/20" aria-hidden="true"></div>

                <!-- Desktop Navigation Tabs -->
                <nav class="hidden md:flex items-center gap-2" aria-label="Navigasi Utama">
                    @if ($userRole === 'owner')
                        <a href="{{ route('owner') }}" class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center gap-1.5 transition-all {{ $isOwnerPortal ? 'bg-[#FFBA08] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-stone-50 hover:bg-[#FAF0CA] text-stone-700 hover:text-black shadow-[1px_1px_0px_0px_#000]' }}">
                            <x-lucide-shield-check class="w-4 h-4 stroke-[2.5]" />
                            <span>Panel Owner</span>
                        </a>
                        <a href="{{ route('workstation') }}" class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center gap-1.5 transition-all {{ $isWorkstation ? 'bg-[#BEE1E6] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-stone-50 hover:bg-[#BEE1E6]/50 text-stone-700 hover:text-black shadow-[1px_1px_0px_0px_#000]' }}">
                            <x-lucide-clipboard-list class="w-4 h-4 stroke-[2.5]" />
                            <span>Meja Kasir</span>
                        </a>
                    @elseif ($userRole === 'staff')
                        <a href="{{ route('workstation') }}" class="px-3.5 py-2 rounded-xl border-2 border-black bg-[#BEE1E6] text-black font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#2D6A4F] animate-pulse" aria-hidden="true"></span>
                            <x-lucide-clipboard-list class="w-4 h-4 stroke-[2.5]" />
                            <span>Meja Kasir &amp; Antrean</span>
                        </a>
                    @elseif ($userRole === 'customer')
                        <a href="{{ route('home') }}" class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider transition-all {{ request()->routeIs('home') ? 'bg-[#FAF0CA] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-stone-50 hover:bg-[#FAF0CA]/50 text-stone-700 hover:text-black shadow-[1px_1px_0px_0px_#000]' }}">
                            Beranda
                        </a>
                        <a href="{{ route('customer-dashboard') }}" class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center gap-1.5 transition-all {{ $isCustomerDashboard ? 'bg-[#A7D7C5] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-stone-50 hover:bg-[#A7D7C5]/50 text-stone-700 hover:text-black shadow-[1px_1px_0px_0px_#000]' }}">
                            <x-lucide-ticket class="w-4 h-4 text-[#2D6A4F] stroke-[2.5]" />
                            <span>Antrean Saya</span>
                        </a>
                        <a href="{{ route('booking') }}" class="px-3.5 py-2 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] flex items-center gap-1.5 transition-all {{ request()->routeIs('booking') ? 'bg-[#FFBA08] text-black' : 'bg-stone-50 hover:bg-[#FFBA08] text-stone-800' }}">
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
                                class="px-3.5 py-2 rounded-xl border-2 font-display text-xs uppercase tracking-wider transition-all"
                            >
                                Beranda
                            </a>
                            <a
                                href="{{ route('home') }}#katalog"
                                @click="activeTab = 'katalog'"
                                :class="activeTab === 'katalog'
                                    ? 'bg-[#FAF0CA] text-black border-black shadow-[2px_2px_0px_0px_#000] font-black'
                                    : 'border-transparent text-stone-700 hover:border-black hover:bg-[#FAF0CA]/50 font-bold'"
                                class="px-3.5 py-2 rounded-xl border-2 font-display text-xs uppercase tracking-wider transition-all"
                            >
                                Katalog Layanan
                            </a>
                        @else
                            <a href="{{ route('home') }}" class="px-3.5 py-2 rounded-xl border-2 border-transparent hover:border-black font-display font-bold text-xs uppercase tracking-wider text-stone-700 hover:text-black hover:bg-[#FAF0CA]/50 transition-all">
                                Beranda
                            </a>
                            <a href="{{ route('home') }}#katalog" class="px-3.5 py-2 rounded-xl border-2 border-transparent hover:border-black font-display font-bold text-xs uppercase tracking-wider text-stone-700 hover:text-black hover:bg-[#FAF0CA]/50 transition-all">
                                Katalog Layanan
                            </a>
                        @endif
                        <a href="{{ route('check-ticket') }}" class="px-3.5 py-2 rounded-xl border-2 font-display text-xs uppercase tracking-wider transition-all {{ $isCheckTicket ? 'bg-[#A7D7C5] text-black border-black shadow-[2px_2px_0px_0px_#000] font-black' : 'border-transparent text-stone-700 hover:border-black hover:bg-[#A7D7C5]/40 font-bold' }}">
                            Cek Tiket
                        </a>
                    @endif
                </nav>
            </div>

            <!-- RIGHT CLUSTER: DESKTOP ACTIONS + MOBILE CONTROLS -->
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div class="hidden md:flex items-center gap-3">
                    @guest
                        <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-xl border-2 border-black bg-white hover:bg-stone-50 text-black font-display font-bold text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#121212] transition-all hover:translate-x-[-1px] hover:translate-y-[-1px]">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="px-3.5 py-2 rounded-xl border-2 border-black bg-[#A7D7C5] hover:bg-[#2D6A4F] hover:text-[#FAF0CA] text-black font-display font-bold text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#121212] transition-all hover:translate-x-[-1px] hover:translate-y-[-1px]">
                            Daftar
                        </a>
                        <a href="{{ route('booking') }}" class="px-4 py-2.5 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_0px_#121212] transition-all hover:bg-[#2D6A4F] hover:text-[#FFBA08] hover:translate-x-[-1px] hover:translate-y-[-1px] flex items-center gap-1.5">
                            <x-lucide-calendar-plus class="w-4 h-4 stroke-[2.5]" />
                            <span>Ambil Antrean</span>
                        </a>
                    @else
                        <div class="flex items-center gap-2">
                            <a href="{{ route('profile') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-xl border-2 border-black bg-white hover:bg-[#FAF0CA] shadow-[2px_2px_0px_0px_#121212] transition-all hover:translate-x-[-1px] hover:translate-y-[-1px] group {{ request()->routeIs('profile') ? 'bg-[#FAF0CA] ring-2 ring-black' : '' }}" title="Buka Pengaturan Profil Saya">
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
                                <button type="submit" class="px-3 py-2 rounded-xl border-2 border-black bg-white hover:bg-red-50 text-red-700 font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#121212] transition-all hover:translate-x-[-1px] hover:translate-y-[-1px] flex items-center gap-1.5 cursor-pointer" title="Keluar dari akun">
                                    <x-lucide-log-out class="w-3.5 h-3.5 stroke-[2.5]" />
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    @endguest
                </div>

                <!-- Mobile Quick CTA (Only for Guest & Customer, hidden for Staff/Owner) -->
                @if (! in_array($userRole, ['owner', 'staff'], true))
                    <a href="{{ route('booking') }}" class="md:hidden min-h-[44px] px-3.5 py-2 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] flex items-center gap-1.5 shrink-0">
                        <x-lucide-calendar-plus class="w-4 h-4 stroke-[2.5]" />
                        <span>Antre</span>
                    </a>
                @endif

                <!-- Mobile Hamburger Toggle -->
                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    class="md:hidden min-h-[44px] min-w-[44px] p-2.5 rounded-xl border-2 border-black bg-white text-black shadow-[2.5px_2.5px_0px_0px_#000] active:translate-x-[1px] active:translate-y-[1px] cursor-pointer transition-all hover:bg-[#FAF0CA] flex items-center justify-center shrink-0"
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
