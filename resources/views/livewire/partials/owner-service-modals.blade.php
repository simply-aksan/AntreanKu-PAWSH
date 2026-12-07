<!-- MODAL TAMBAH LAYANAN -->
@if ($showNewServiceModal)
    <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 backdrop-blur-xs p-4 sm:p-6 overflow-y-auto" @keydown.escape.window="$wire.set('showNewServiceModal', false)">
        <div class="border-3 border-black rounded-3xl bg-white max-w-lg w-full p-6 sm:p-8 shadow-[8px_8px_0px_0px_#000] my-auto max-h-[90vh] flex flex-col">
            <div class="flex items-center justify-between pb-3 border-b-2 border-black shrink-0">
                <h2 class="font-display font-black text-xl text-black">Tambah Layanan Grooming</h2>
                <button type="button" wire:click="$set('showNewServiceModal', false)" aria-label="Tutup modal tambah layanan" class="w-9 h-9 rounded-lg border-2 border-black bg-white hover:bg-[#F28482] hover:text-black flex items-center justify-center font-black text-lg transition-all cursor-pointer shadow-[2px_2px_0px_0px_#000]">&times;</button>
            </div>

            <form wire:submit.prevent="createService" class="flex flex-col flex-1 min-h-0 pt-4">
                <div class="space-y-4 overflow-y-auto flex-1 pr-1 min-h-0">
                    <div class="space-y-1">
                        <label for="new-srv-name" class="block text-xs font-bold uppercase text-black">Nama Layanan <span class="text-red-700">*</span></label>
                        <input id="new-srv-name" type="text" wire:model="new_name" placeholder="Contoh: Styling Bulu Khusus" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                        @error('new_name') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="space-y-1">
                        <label for="new-srv-desc" class="block text-xs font-bold uppercase text-black">Deskripsi Singkat</label>
                        <textarea id="new-srv-desc" wire:model="new_description" rows="2" placeholder="Penjelasan paket perawatan..." class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="new-srv-price" class="block text-xs font-bold uppercase text-black">Tarif (Rp) <span class="text-red-700">*</span></label>
                            <input id="new-srv-price" type="number" wire:model="new_price" class="w-full text-xs font-bold px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                            @error('new_price') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="new-srv-duration" class="block text-xs font-bold uppercase text-black">Durasi (Menit)</label>
                            <input id="new-srv-duration" type="number" step="15" wire:model="new_duration" class="w-full text-xs font-bold px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                            @error('new_duration') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="space-y-1">
                        <span class="block text-xs font-bold uppercase text-black">Pilihan Ikon Kartu</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($allowedIcons as $iconKey)
                                <button type="button" wire:click="$set('new_icon', '{{ $iconKey }}')" class="px-2.5 py-2 rounded-lg border-2 border-black text-xs font-bold uppercase cursor-pointer {{ $new_icon === $iconKey ? 'bg-[#FFBA08] shadow-[2px_2px_0px_0px_#000]' : 'bg-white hover:bg-stone-100' }}">
                                    {{ $iconKey }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-1">
                        <span class="block text-xs font-bold uppercase text-black">Pilihan Warna Badge</span>
                        <div class="flex gap-2">
                            @foreach (['#FFBA08', '#A7D7C5', '#BEE1E6', '#FAF0CA', '#2D6A4F'] as $c)
                                <button type="button" wire:click="$set('new_badge_color', '{{ $c }}')" aria-label="Pilih warna {{ $c }}" class="w-9 h-9 rounded-lg border-2 border-black cursor-pointer {{ $new_badge_color === $c ? 'ring-2 ring-black ring-offset-2' : '' }}" style="background-color: {{ $c }}"></button>
                            @endforeach
                        </div>
                        @error('new_badge_color') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t-2 border-black flex items-center justify-end gap-3 shrink-0">
                    <button type="button" wire:click="$set('showNewServiceModal', false)" class="px-4 py-2.5 rounded-xl border-2 border-black bg-white hover:bg-stone-50 text-xs font-bold uppercase cursor-pointer shadow-[2px_2px_0px_0px_#000]">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase shadow-[2px_2px_0px_0px_#000] hover:bg-[#2D6A4F] hover:text-[#FAF0CA] cursor-pointer transition-all">
                        Simpan Layanan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

<!-- MODAL EDIT LAYANAN -->
@if ($showEditServiceModal)
    <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 backdrop-blur-xs p-4 sm:p-6 overflow-y-auto" @keydown.escape.window="$wire.set('showEditServiceModal', false)">
        <div class="border-3 border-black rounded-3xl bg-white max-w-lg w-full p-6 sm:p-8 shadow-[8px_8px_0px_0px_#000] my-auto max-h-[90vh] flex flex-col">
            <div class="flex items-center justify-between pb-3 border-b-2 border-black shrink-0">
                <h2 class="font-display font-black text-xl text-black">Edit Data Layanan</h2>
                <button type="button" wire:click="$set('showEditServiceModal', false)" aria-label="Tutup modal edit layanan" class="w-9 h-9 rounded-lg border-2 border-black bg-white hover:bg-[#F28482] hover:text-black flex items-center justify-center font-black text-lg transition-all cursor-pointer shadow-[2px_2px_0px_0px_#000]">&times;</button>
            </div>

            <form wire:submit.prevent="updateService" class="flex flex-col flex-1 min-h-0 pt-4">
                <div class="space-y-4 overflow-y-auto flex-1 pr-1 min-h-0">
                    <div class="space-y-1">
                        <label for="edit-srv-name" class="block text-xs font-bold uppercase text-black">Nama Layanan <span class="text-red-700">*</span></label>
                        <input id="edit-srv-name" type="text" wire:model="edit_name" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                        @error('edit_name') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="space-y-1">
                        <label for="edit-srv-desc" class="block text-xs font-bold uppercase text-black">Deskripsi Singkat</label>
                        <textarea id="edit-srv-desc" wire:model="edit_description" rows="2" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="edit-srv-price" class="block text-xs font-bold uppercase text-black">Tarif (Rp) <span class="text-red-700">*</span></label>
                            <input id="edit-srv-price" type="number" wire:model="edit_price" class="w-full text-xs font-bold px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                            @error('edit_price') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="edit-srv-duration" class="block text-xs font-bold uppercase text-black">Durasi (Menit)</label>
                            <input id="edit-srv-duration" type="number" step="15" wire:model="edit_duration" class="w-full text-xs font-bold px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <span class="block text-xs font-bold uppercase text-black">Pilihan Ikon Kartu</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($allowedIcons as $iconKey)
                                <button type="button" wire:click="$set('edit_icon', '{{ $iconKey }}')" class="px-2.5 py-2 rounded-lg border-2 border-black text-xs font-bold uppercase cursor-pointer {{ $edit_icon === $iconKey ? 'bg-[#FFBA08] shadow-[2px_2px_0px_0px_#000]' : 'bg-white hover:bg-stone-100' }}">
                                    {{ $iconKey }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-1">
                        <span class="block text-xs font-bold uppercase text-black">Warna Badge</span>
                        <div class="flex gap-2">
                            @foreach (['#FFBA08', '#A7D7C5', '#BEE1E6', '#FAF0CA', '#2D6A4F'] as $c)
                                <button type="button" wire:click="$set('edit_badge_color', '{{ $c }}')" aria-label="Pilih warna {{ $c }}" class="w-9 h-9 rounded-lg border-2 border-black cursor-pointer {{ $edit_badge_color === $c ? 'ring-2 ring-black ring-offset-2' : '' }}" style="background-color: {{ $c }}"></button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t-2 border-black flex items-center justify-end gap-3 shrink-0">
                    <button type="button" wire:click="$set('showEditServiceModal', false)" class="px-4 py-2.5 rounded-xl border-2 border-black bg-white hover:bg-stone-50 text-xs font-bold uppercase cursor-pointer shadow-[2px_2px_0px_0px_#000]">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase shadow-[2px_2px_0px_0px_#000] hover:bg-[#2D6A4F] hover:text-[#FAF0CA] cursor-pointer transition-all">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
