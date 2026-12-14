<!-- Neo-Brutalism Botanical Footer -->
<footer class="relative z-10 mt-16 border-t-3 border-black bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- Col 1: Brand & Template Intro -->
            <div class="space-y-4 md:col-span-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-11 h-11 bg-white border-2 border-black rounded-xl shadow-[2px_2px_0px_0px_#121212] p-1 flex items-center justify-center shrink-0">
                        <img src="{{ asset('assets/PAWSH_logo.svg') }}" alt="PAWSH! Logo" class="w-full h-full object-contain">
                    </div>
                    <div class="flex flex-col">
                        <span class="font-display font-black text-2xl tracking-tight text-black leading-none">PAWSH!</span>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#2D6A4F]">AntreanKu Service Template Edition</span>
                    </div>
                </div>
                <p class="text-xs font-semibold text-stone-700 max-w-md leading-relaxed">
                    Sistem manajemen reservasi dan tiket antrean cerdas berbasis waktu. Didesain menggunakan arsitektur modular AntreanKu untuk bisnis jasa, dilengkapi model 3D interaktif dan proteksi anti double-booking.
                </p>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 border-2 border-black rounded-lg bg-[#FAF0CA] text-black text-xs font-black uppercase tracking-wider shadow-[2px_2px_0px_0px_#000]">
                    <span class="w-2 h-2 rounded-full bg-[#2D6A4F] shrink-0"></span>
                    <span>09:00 - 21:00 WIB &bull; Buka Setiap Hari</span>
                </div>
            </div>

            <!-- Col 2: Akses Pelanggan -->
            <div class="space-y-2">
                <p class="font-display font-black text-sm uppercase tracking-wider text-black">Akses Pelanggan</p>
                <ul class="space-y-1 text-xs font-bold">
                    <li><a href="{{ route('home') }}" wire:navigate.hover class="text-stone-700 hover:text-black hover:underline min-h-[44px] inline-flex items-center gap-2 py-2"><x-lucide-arrow-right class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" /> Beranda &amp; Menu</a></li>
                    <li><a href="{{ route('booking') }}" @auth wire:navigate.hover @else wire:navigate @endauth class="text-stone-700 hover:text-black hover:underline min-h-[44px] inline-flex items-center gap-2 py-2"><x-lucide-arrow-right class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" /> Ambil Antrean Baru</a></li>
                    <li><a href="{{ route('check-ticket') }}" wire:navigate.hover class="text-stone-700 hover:text-black hover:underline min-h-[44px] inline-flex items-center gap-2 py-2"><x-lucide-arrow-right class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" /> Cek Status Tiket Publik</a></li>
                    <li><a href="{{ route('customer-dashboard') }}" @auth wire:navigate.hover @else wire:navigate @endauth class="text-stone-700 hover:text-black hover:underline min-h-[44px] inline-flex items-center gap-2 py-2"><x-lucide-arrow-right class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" /> Dashboard Pelanggan</a></li>
                </ul>
            </div>

            <!-- Col 3: Portal Staf & Owner -->
            <div class="space-y-2">
                <p class="font-display font-black text-sm uppercase tracking-wider text-black">Akses Internal</p>
                <ul class="space-y-1 text-xs font-bold">
                    <li><a href="{{ route('workstation') }}" @if (auth()->check() && in_array(auth()->user()->role, ['owner', 'staff'], true)) wire:navigate.hover @else wire:navigate @endif class="text-stone-700 hover:text-black hover:underline min-h-[44px] inline-flex items-center gap-2 py-2"><x-lucide-arrow-right class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" /> Konsol Meja Kasir</a></li>
                    <li><a href="{{ route('owner') }}" @if (auth()->check() && auth()->user()->role === 'owner') wire:navigate.hover @else wire:navigate @endif class="text-stone-700 hover:text-black hover:underline min-h-[44px] inline-flex items-center gap-2 py-2"><x-lucide-arrow-right class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" /> Panel Manajemen Owner</a></li>
                    @guest
                        <li><a href="{{ route('login') }}" wire:navigate.hover class="text-stone-700 hover:text-black hover:underline min-h-[44px] inline-flex items-center gap-2 py-2"><x-lucide-arrow-right class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" /> Masuk Akun</a></li>
                    @else
                        <li><a href="{{ route('profile') }}" wire:navigate.hover class="text-stone-700 hover:text-black hover:underline min-h-[44px] inline-flex items-center gap-2 py-2"><x-lucide-arrow-right class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" /> Kelola Akun</a></li>
                    @endguest
                </ul>
            </div>
        </div>

        <div class="mt-8 pt-6 border-t-2 border-black flex flex-col sm:flex-row items-center justify-between gap-4 text-xs font-bold text-stone-600">
            <p>&copy; {{ date('Y') }} AntreanKu Platform &bull; Template Bisnis Jasa (PAWSH! Grooming).</p>
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-[#2D6A4F] border border-black inline-block"></span>
                <span class="w-3 h-3 rounded-full bg-[#FFBA08] border border-black inline-block"></span>
                <span class="text-xs uppercase tracking-wider font-bold text-black">Soft Neo-Brutalism &bull; Pop Botanical Edition</span>
            </div>
        </div>
    </div>
</footer>
