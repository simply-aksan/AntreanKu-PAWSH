<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10 relative">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-6 border-b-3 border-black">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md border-2 border-black bg-[#FAF0CA] font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] mb-2">
                <x-lucide-shield-check class="w-4 h-4 text-[#2D6A4F]" />
                <span class="text-black">AntreanKu &bull; Portal Pemilik Usaha</span>
            </div>
            <h1 class="font-display text-3xl font-black text-black tracking-tight">
                Dashboard Manajemen Owner
            </h1>
            <p class="text-xs font-semibold text-stone-700">
                Kelola penuh data layanan, staf groomer, dan tinjau buku besar kuitansi transaksi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a
                href="{{ route('workstation') }}"
                wire:navigate.hover
                class="min-h-[44px] px-4 py-2.5 rounded-xl border-2 border-black bg-[#BEE1E6] text-black font-display font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_0px_#000] hover:bg-[#2D6A4F] hover:text-[#FAF0CA] hover:translate-x-[-1px] hover:translate-y-[-1px] flex items-center gap-2 cursor-pointer transition-all"
            >
                <x-lucide-clipboard-list class="w-4 h-4" />
                <span>Buka Meja Kasir</span>
            </a>

            <button
                type="button"
                wire:click="$set('showNewServiceModal', true)"
                class="min-h-[44px] px-4 py-2.5 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_0px_#000] hover:bg-[#2D6A4F] hover:text-[#FFBA08] hover:translate-x-[-1px] hover:translate-y-[-1px] flex items-center gap-2 cursor-pointer transition-all"
            >
                <x-lucide-plus-circle class="w-4 h-4 stroke-[2.5]" />
                <span>Tambah Layanan</span>
            </button>

            <button
                type="button"
                wire:click="$set('showNewStaffModal', true)"
                class="min-h-[44px] px-4 py-2.5 rounded-xl border-2 border-black bg-[#2D6A4F] text-[#FAF0CA] font-display font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_0px_#000] hover:bg-[#FFBA08] hover:text-black hover:translate-x-[-1px] hover:translate-y-[-1px] flex items-center gap-2 cursor-pointer transition-all"
            >
                <x-lucide-user-plus class="w-4 h-4 stroke-[2.5]" />
                <span>Tambah Staf Groomer</span>
            </button>
        </div>
    </div>

    <!-- Overview Metrics Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="border-2 border-black rounded-2xl bg-white p-5 shadow-[4px_4px_0px_0px_#000] space-y-1 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-stone-700 uppercase tracking-wider block">Total Reservasi</span>
                <x-lucide-calendar class="w-4 h-4 text-stone-500" />
            </div>
            <span class="font-display font-black text-3xl text-black block">{{ $totalAppointments }}</span>
        </div>

        <div class="border-2 border-black rounded-2xl bg-[#A7D7C5] p-5 shadow-[4px_4px_0px_0px_#000] space-y-1 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-black uppercase tracking-wider block">Total Omzet Lunas</span>
                <x-lucide-banknote class="w-4 h-4 text-[#2D6A4F]" />
            </div>
            <span class="font-display font-black text-2xl text-black truncate block">
                Rp {{ number_format($totalRevenue, 0, ',', '.') }}
            </span>
        </div>

        <div class="border-2 border-black rounded-2xl bg-[#BEE1E6] p-5 shadow-[4px_4px_0px_0px_#000] space-y-1 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-black uppercase tracking-wider block">Layanan Terdaftar</span>
                <x-lucide-sparkles class="w-4 h-4 text-[#2D6A4F]" />
            </div>
            <span class="font-display font-black text-3xl text-black block">{{ $services->count() }}</span>
        </div>

        <div class="border-2 border-black rounded-2xl bg-[#FFBA08] p-5 shadow-[4px_4px_0px_0px_#000] space-y-1 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-black uppercase tracking-wider block">Staf Groomer Aktif</span>
                <x-lucide-users class="w-4 h-4 text-black" />
            </div>
            <span class="font-display font-black text-3xl text-black block">{{ $staffList->where('is_active', true)->count() }}</span>
        </div>
    </div>

    <!-- Section: Services Management (CRUD) -->
    <div class="border-3 border-black rounded-2xl bg-white shadow-[6px_6px_0px_0px_#000] overflow-hidden">
        <div class="p-4 bg-[#FDFBF7] border-b-2 border-black flex items-center justify-between">
            <h2 class="font-display font-black text-base text-black uppercase tracking-wider flex items-center gap-2">
                <x-lucide-sparkles class="w-4 h-4 text-[#2D6A4F]" />
                <span>Kelola Katalog Layanan &amp; Tarif (CRUD)</span>
            </h2>
            <span class="text-xs font-bold text-stone-700">{{ $services->count() }} paket terdaftar</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-stone-100 border-b-2 border-black font-display font-black uppercase text-black text-xs">
                    <tr>
                        <th class="p-4">Nama Layanan</th>
                        <th class="p-4">Durasi</th>
                        <th class="p-4">Tarif</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y border-stone-200 font-semibold">
                    @foreach ($services as $srv)
                        <tr class="hover:bg-stone-50">
                            <td class="p-4">
                                <span class="font-bold text-black text-sm block">{{ $srv->name }}</span>
                                <span class="text-xs text-stone-600 line-clamp-1">{{ $srv->description }}</span>
                            </td>
                            <td class="p-4 font-mono font-bold">{{ $srv->duration_minutes }} Menit</td>
                            <td class="p-4 font-display font-black text-sm text-black">
                                Rp {{ number_format($srv->price, 0, ',', '.') }}
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-md border border-black text-[11px] font-black uppercase {{ $srv->is_active ? 'bg-[#A7D7C5] text-black' : 'bg-stone-200 text-stone-700' }}">
                                    {{ $srv->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="p-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="openEditService({{ $srv->id }})"
                                        class="px-2.5 py-1.5 rounded-lg border-2 border-black bg-white hover:bg-stone-100 font-display font-black text-[11px] uppercase shadow-[2px_2px_0px_0px_#000] active:translate-x-[1px] active:translate-y-[1px] transition-all cursor-pointer"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="toggleServiceStatus({{ $srv->id }})"
                                        class="px-2.5 py-1.5 rounded-lg border-2 border-black font-display font-black text-[11px] uppercase shadow-[2px_2px_0px_0px_#000] active:translate-x-[1px] active:translate-y-[1px] transition-all cursor-pointer {{ $srv->is_active ? 'bg-stone-100 text-stone-700' : 'bg-[#A7D7C5] text-black' }}"
                                    >
                                        {{ $srv->is_active ? 'Nonaktif' : 'Aktifkan' }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="deleteService({{ $srv->id }})"
                                        wire:confirm="Arsipkan layanan {{ $srv->name }}? Riwayat transaksi terdahulu tetap terjaga."
                                        class="p-1.5 rounded-lg border-2 border-black bg-white hover:bg-red-50 text-red-700 hover:border-red-700 shadow-[2px_2px_0px_0px_#000] active:translate-x-[1px] active:translate-y-[1px] transition-all cursor-pointer"
                                        title="Arsipkan Layanan"
                                        aria-label="Arsipkan layanan {{ $srv->name }}"
                                    >
                                        <x-lucide-trash-2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section: Staff Groomer Management (CRUD) -->
    <div class="border-3 border-black rounded-2xl bg-white shadow-[6px_6px_0px_0px_#000] overflow-hidden">
        <div class="p-4 bg-[#FDFBF7] border-b-2 border-black flex items-center justify-between">
            <h2 class="font-display font-black text-base text-black uppercase tracking-wider flex items-center gap-2">
                <x-lucide-users class="w-4 h-4 text-[#2D6A4F]" />
                <span>Kelola Staf Groomer (CRUD)</span>
            </h2>
            <span class="text-xs font-bold text-stone-700">{{ $staffList->count() }} staf terdaftar</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-5">
            @foreach ($staffList as $stf)
                <div class="border-2 border-black rounded-xl p-4 bg-white shadow-[3px_3px_0px_0px_#000] space-y-3 flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl border-2 border-black flex items-center justify-center font-display font-black text-sm text-black shadow-[2px_2px_0px_0px_#000] shrink-0 overflow-hidden" style="background-color: {{ $stf->badge_color }}">
                                    @if ($stf->avatar_url)
                                        <img src="{{ $stf->avatar_url }}" alt="{{ $stf->nickname }}" class="w-full h-full object-cover">
                                    @else
                                        {{ mb_substr(preg_replace('/^Kak\s+/i', '', $stf->nickname), 0, 1) }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-display font-black text-sm text-black truncate">{{ $stf->nickname }}</h3>
                                    <span class="text-xs text-stone-700 block truncate">{{ $stf->title }}</span>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-md border-2 border-black text-[11px] font-black uppercase {{ $stf->is_active ? 'bg-[#A7D7C5] text-black' : 'bg-stone-200 text-stone-700' }}">
                                {{ $stf->is_active ? 'Aktif' : 'Cuti' }}
                            </span>
                        </div>

                        <p class="text-xs text-stone-600 line-clamp-2">{{ $stf->bio }}</p>
                        <span class="text-xs font-mono font-bold text-stone-700 block">HP: {{ $stf->user?->phone ?? '-' }}</span>
                        @if ($stf->user?->email)
                            <span class="text-xs font-medium text-stone-600 block truncate">{{ $stf->user->email }}</span>
                        @endif
                    </div>

                    <div class="pt-3 border-t-2 border-stone-200 flex items-center justify-between gap-1.5">
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                wire:click="openEditStaff({{ $stf->id }})"
                                class="px-2.5 py-1.5 rounded-lg border-2 border-black bg-white hover:bg-stone-100 font-display font-black text-[11px] uppercase shadow-[2px_2px_0px_0px_#000] active:translate-x-[1px] active:translate-y-[1px] transition-all cursor-pointer"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                wire:click="toggleStaffStatus({{ $stf->id }})"
                                class="px-2.5 py-1.5 rounded-lg border-2 border-black font-display font-black text-[11px] uppercase shadow-[2px_2px_0px_0px_#000] active:translate-x-[1px] active:translate-y-[1px] transition-all cursor-pointer {{ $stf->is_active ? 'bg-stone-100 text-stone-700' : 'bg-[#A7D7C5] text-black' }}"
                            >
                                {{ $stf->is_active ? 'Libur' : 'Aktif' }}
                            </button>
                        </div>

                        <button
                            type="button"
                            wire:click="deleteStaff({{ $stf->id }})"
                            wire:confirm="Arsipkan staf groomer {{ $stf->nickname }} dan nonaktifkan akses loginnya?"
                            class="p-1.5 rounded-lg border-2 border-black bg-white text-red-700 hover:bg-red-50 hover:border-red-700 shadow-[2px_2px_0px_0px_#000] active:translate-x-[1px] active:translate-y-[1px] transition-all cursor-pointer"
                            title="Arsipkan Staf"
                            aria-label="Arsipkan staf {{ $stf->nickname }}"
                        >
                            <x-lucide-trash-2 class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Section: Recent Transactions Ledger -->
    <div class="border-3 border-black rounded-2xl bg-white shadow-[6px_6px_0px_0px_#000] overflow-hidden">
        <div class="p-4 bg-[#FDFBF7] border-b-2 border-black flex items-center justify-between">
            <h2 class="font-display font-black text-base text-black uppercase tracking-wider flex items-center gap-2">
                <x-lucide-receipt class="w-4 h-4 text-[#2D6A4F]" />
                <span>Buku Kuitansi Pembayaran Terakhir</span>
            </h2>
            <span class="text-xs font-bold text-stone-700">{{ $recentTransactions->total() }} transaksi</span>
        </div>

        <div class="divide-y border-stone-200">
            @forelse ($recentTransactions as $tx)
                <div class="p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <strong class="font-mono font-bold text-black">{{ $tx->invoice_number }}</strong>
                            <span class="px-2 py-0.5 rounded border border-black text-[11px] font-black uppercase bg-[#A7D7C5]">
                                Lunas ({{ strtoupper($tx->payment_method) }})
                            </span>
                        </div>
                        <span class="text-xs font-medium text-stone-700 block mt-0.5">
                            Tiket #{{ $tx->appointment?->ticket_number ?? '-' }} &bull; Anabul: {{ $tx->appointment?->pet_name ?? '-' }} ({{ $tx->appointment?->customer_name ?? '-' }}) &bull; Groomer: {{ $tx->appointment?->staff?->nickname ?? 'Staf Terarsip' }}
                        </span>
                    </div>

                    <div class="text-right shrink-0">
                        <span class="font-display font-black text-sm text-black block">
                            Rp {{ number_format($tx->amount, 0, ',', '.') }}
                        </span>
                        <span class="text-xs text-stone-600 font-medium">
                            {{ $tx->paid_at?->format('d/m/Y H:i') }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-stone-600 font-bold">
                    Belum ada riwayat transaksi lunas.
                </div>
            @endforelse
        </div>

        @if ($recentTransactions->hasPages())
            <div class="p-4 border-t-2 border-black bg-[#FDFBF7]">
                {{ $recentTransactions->links() }}
            </div>
        @endif
    </div>

    @include('livewire.partials.owner-service-modals')
    @include('livewire.partials.owner-staff-modals')
</div>
