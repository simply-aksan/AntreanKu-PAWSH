<!-- Mobile Accordion / Drawer Menu -->
<div
    x-show="mobileMenuOpen"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 -translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 -translate-y-2"
    class="lg:hidden border-t-2 border-black bg-[#FDFBF7] shadow-[0px_8px_16px_rgba(0,0,0,0.12)] px-4 py-5"
>
    <div class="flex flex-col gap-3">
        @auth
            <a
                href="{{ route('profile') }}"
                wire:navigate.hover
                @click="mobileMenuOpen = false"
                class="p-3 rounded-xl border-2 border-black bg-white hover:bg-[#FAF0CA] shadow-[2px_2px_0px_0px_#000] flex items-center justify-between transition-all group min-h-[44px]"
            >
                <div class="flex items-center gap-3">
                    <template x-if="avatarUrl">
                        <img :src="avatarUrl" alt="{{ $cleanUserName }}" class="w-10 h-10 rounded-xl border-2 border-black object-cover shrink-0 shadow-[1px_1px_0px_0px_#000]">
                    </template>
                    <template x-if="!avatarUrl">
                        <div class="w-10 h-10 rounded-xl border-2 border-black flex items-center justify-center font-black text-sm shrink-0 shadow-[1px_1px_0px_0px_#000] {{ $userRole === 'owner' ? 'bg-[#FFBA08]' : ($userRole === 'staff' ? 'bg-[#BEE1E6]' : 'bg-[#A7D7C5]') }}">
                            @if ($userRole === 'owner')
                                <x-lucide-crown class="w-4 h-4 text-black stroke-[2.5]" />
                            @elseif ($userRole === 'staff')
                                <x-lucide-badge-check class="w-4 h-4 text-black stroke-[2.5]" />
                            @else
                                <x-lucide-user class="w-4 h-4 text-black stroke-[2.5]" />
                            @endif
                        </div>
                    </template>
                    <div class="flex flex-col text-left">
                        <span class="font-display font-black text-sm text-black group-hover:text-[#2D6A4F]">{{ $cleanUserName }}</span>
                        <span class="text-xs font-bold uppercase tracking-wider text-stone-600">
                            {{ $userRole === 'owner' ? 'Owner / Pemilik' : ($userRole === 'staff' ? 'Staff Groomer & Kasir' : 'Pelanggan PAWSH!') }} &bull; Ubah Profil
                        </span>
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded border border-black text-[11px] font-black uppercase tracking-wider {{ $userRole === 'owner' ? 'bg-[#FFBA08]' : ($userRole === 'staff' ? 'bg-[#BEE1E6]' : 'bg-[#A7D7C5]') }}">
                        {{ strtoupper($userRole) }}
                    </span>
                    <x-lucide-chevron-right class="w-4 h-4 text-stone-600" />
                </div>
            </a>
        @endauth

        <nav class="flex flex-col gap-2 pt-1" aria-label="Menu Navigasi Seluler">
            <span class="text-xs font-display font-black uppercase tracking-wider text-stone-600 px-1">Menu Navigasi</span>

            @if ($userRole === 'owner')
                <a href="{{ route('owner') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center justify-between transition-all {{ $isOwnerPortal ? 'bg-[#FFBA08] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white hover:bg-[#FAF0CA] text-stone-800' }}">
                    <div class="flex items-center gap-2.5"><x-lucide-shield-check class="w-4 h-4 stroke-[2.5]" /><span>Panel Owner</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
                <a href="{{ route('workstation') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center justify-between transition-all {{ $isWorkstation ? 'bg-[#BEE1E6] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white hover:bg-[#BEE1E6]/40 text-stone-800' }}">
                    <div class="flex items-center gap-2.5"><x-lucide-clipboard-list class="w-4 h-4 stroke-[2.5]" /><span>Meja Kasir</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
                <a href="{{ route('profile') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center justify-between transition-all {{ request()->routeIs('profile') ? 'bg-[#FAF0CA] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white hover:bg-stone-50 text-stone-800' }}">
                    <div class="flex items-center gap-2.5"><x-lucide-user-cog class="w-4 h-4 stroke-[2.5]" /><span>Profil &amp; Pengaturan Akun</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
            @elseif ($userRole === 'staff')
                <a href="{{ route('workstation') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black bg-[#BEE1E6] text-black font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] flex items-center justify-between">
                    <div class="flex items-center gap-2.5"><span class="w-2 h-2 rounded-full bg-[#2D6A4F] animate-pulse"></span><x-lucide-clipboard-list class="w-4 h-4 stroke-[2.5]" /><span>Meja Kasir &amp; Operasional Antrean</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
                <a href="{{ route('profile') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center justify-between transition-all {{ request()->routeIs('profile') ? 'bg-[#BEE1E6] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white hover:bg-stone-50 text-stone-800' }}">
                    <div class="flex items-center gap-2.5"><x-lucide-user-cog class="w-4 h-4 stroke-[2.5]" /><span>Profil &amp; Pengaturan Akun</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
            @elseif ($userRole === 'customer')
                <a href="{{ route('home') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center justify-between transition-all {{ request()->routeIs('home') ? 'bg-[#FAF0CA] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white text-stone-800' }}">
                    <div class="flex items-center gap-2.5"><x-lucide-home class="w-4 h-4 stroke-[2.5]" /><span>Beranda</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
                <a href="{{ route('customer-dashboard') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center justify-between transition-all {{ $isCustomerDashboard ? 'bg-[#A7D7C5] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white hover:bg-[#A7D7C5]/40 text-stone-800' }}">
                    <div class="flex items-center gap-2.5"><x-lucide-ticket class="w-4 h-4 text-[#2D6A4F] stroke-[2.5]" /><span>Antrean &amp; Tiket Saya</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
                <a href="{{ route('booking') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] flex items-center justify-between">
                    <div class="flex items-center gap-2.5"><x-lucide-calendar-plus class="w-4 h-4 stroke-[2.5]" /><span>Pesan Antrean</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
                <a href="{{ route('profile') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black font-display font-black text-xs uppercase tracking-wider flex items-center justify-between transition-all {{ request()->routeIs('profile') ? 'bg-[#A7D7C5] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white hover:bg-stone-50 text-stone-800' }}">
                    <div class="flex items-center gap-2.5"><x-lucide-user-cog class="w-4 h-4 stroke-[2.5]" /><span>Profil &amp; Pengaturan Akun</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
            @else
                <a href="{{ route('home') }}#beranda" @if (! request()->routeIs('home')) wire:navigate.hover @endif @click="mobileMenuOpen = false; activeTab = 'beranda'" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black bg-white hover:bg-[#FAF0CA]/50 text-stone-800 font-display font-bold text-xs uppercase tracking-wider flex items-center justify-between transition-all">
                    <div class="flex items-center gap-2.5"><x-lucide-home class="w-4 h-4 stroke-[2.5]" /><span>Beranda</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
                <a href="{{ route('home') }}#katalog" @if (! request()->routeIs('home')) wire:navigate.hover @endif @click="mobileMenuOpen = false; activeTab = 'katalog'" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black bg-white hover:bg-[#FAF0CA]/50 text-stone-800 font-display font-bold text-xs uppercase tracking-wider flex items-center justify-between transition-all">
                    <div class="flex items-center gap-2.5"><x-lucide-sparkles class="w-4 h-4 stroke-[2.5]" /><span>Katalog Layanan</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
                <a href="{{ route('check-ticket') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black {{ $isCheckTicket ? 'bg-[#A7D7C5] font-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white hover:bg-[#A7D7C5]/40 font-bold' }} text-stone-800 font-display text-xs uppercase tracking-wider flex items-center justify-between transition-all">
                    <div class="flex items-center gap-2.5"><x-lucide-search class="w-4 h-4 stroke-[2.5]" /><span>Cek Status Tiket</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
                <a href="{{ route('booking') }}" wire:navigate @click="mobileMenuOpen = false" class="min-h-[44px] px-4 py-3 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] flex items-center justify-between">
                    <div class="flex items-center gap-2.5"><x-lucide-calendar-plus class="w-4 h-4 stroke-[2.5]" /><span>Ambil Antrean Grooming</span></div>
                    <x-lucide-chevron-right class="w-4 h-4" />
                </a>
            @endif
        </nav>

        <div class="pt-2 border-t border-black/15 flex flex-col gap-2">
            @guest
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('login') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] flex items-center justify-center px-4 py-2.5 rounded-xl border-2 border-black bg-white text-black font-display font-black text-xs uppercase tracking-wider text-center shadow-[2px_2px_0px_0px_#000]">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" wire:navigate.hover @click="mobileMenuOpen = false" class="min-h-[44px] flex items-center justify-center px-4 py-2.5 rounded-xl border-2 border-black bg-[#A7D7C5] text-black font-display font-black text-xs uppercase tracking-wider text-center shadow-[2px_2px_0px_0px_#000]">
                        Daftar
                    </a>
                </div>
            @else
                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <button type="submit" class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border-2 border-black bg-red-50 hover:bg-red-100 text-red-700 font-display font-black text-xs uppercase tracking-wider flex items-center justify-center gap-2 shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                        <x-lucide-log-out class="w-4 h-4 stroke-[2.5]" />
                        <span>Keluar dari Akun (Logout)</span>
                    </button>
                </form>
            @endguest
        </div>
    </div>
</div>
