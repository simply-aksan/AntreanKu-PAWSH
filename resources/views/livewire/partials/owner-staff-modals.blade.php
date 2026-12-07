<!-- MODAL TAMBAH STAF GROOMER -->
@if ($showNewStaffModal)
    <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 backdrop-blur-xs p-4 sm:p-6 overflow-y-auto" @keydown.escape.window="$wire.set('showNewStaffModal', false)">
        <div class="border-3 border-black rounded-3xl bg-white max-w-lg w-full p-6 sm:p-8 shadow-[8px_8px_0px_0px_#000] my-auto max-h-[90vh] flex flex-col">
            <div class="flex items-center justify-between pb-3 border-b-2 border-black shrink-0">
                <h2 class="font-display font-black text-xl text-black">Tambah Staf Groomer Baru</h2>
                <button type="button" wire:click="$set('showNewStaffModal', false)" aria-label="Tutup modal tambah staf" class="w-9 h-9 rounded-lg border-2 border-black bg-white hover:bg-[#F28482] hover:text-black flex items-center justify-center font-black text-lg transition-all cursor-pointer shadow-[2px_2px_0px_0px_#000]">&times;</button>
            </div>

            <form wire:submit.prevent="createStaff" class="flex flex-col flex-1 min-h-0 pt-4">
                <div class="space-y-4 overflow-y-auto flex-1 pr-1 min-h-0">
                    <div class="space-y-1">
                        <label for="new-staff-name" class="block text-xs font-bold uppercase text-black">Nama Lengkap <span class="text-red-700">*</span></label>
                        <input id="new-staff-name" type="text" wire:model="new_staff_name" placeholder="Contoh: Maya Anggraini" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                        @error('new_staff_name') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="new-staff-nickname" class="block text-xs font-bold uppercase text-black">Nama Panggilan <span class="text-red-700">*</span></label>
                            <input id="new-staff-nickname" type="text" wire:model="new_staff_nickname" placeholder="Kak Maya" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                            @error('new_staff_nickname') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="new-staff-phone" class="block text-xs font-bold uppercase text-black">Nomor WhatsApp <span class="text-red-700">*</span></label>
                            <input id="new-staff-phone" type="tel" wire:model="new_staff_phone" placeholder="08123456789" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                            @error('new_staff_phone') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="new-staff-email" class="block text-xs font-bold uppercase text-black">Email Login (Opsional)</label>
                            <input id="new-staff-email" type="email" wire:model="new_staff_email" placeholder="maya.pawsh@gmail.com" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                            @error('new_staff_email') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="new-staff-password" class="block text-xs font-bold uppercase text-black">Kata Sandi Awal</label>
                            <input id="new-staff-password" type="password" wire:model="new_staff_password" placeholder="Kosong = 123aja" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                            @error('new_staff_password') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="new-staff-title" class="block text-xs font-bold uppercase text-black">Spesialisasi / Gelar <span class="text-red-700">*</span></label>
                        <input id="new-staff-title" type="text" wire:model="new_staff_title" placeholder="Spesialis Kucing Ras & Spa" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                        @error('new_staff_title') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="space-y-1">
                        <label for="new-staff-bio" class="block text-xs font-bold uppercase text-black">Biografi Singkat</label>
                        <textarea id="new-staff-bio" wire:model="new_staff_bio" rows="2" placeholder="Pengalaman dan keahlian groomer..." class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]"></textarea>
                    </div>

                    <div class="space-y-1">
                        <span class="block text-xs font-bold uppercase text-black">Warna Kartu Groomer</span>
                        <div class="flex gap-2">
                            @foreach (['#FFBA08', '#A7D7C5', '#BEE1E6', '#FAF0CA', '#2D6A4F'] as $c)
                                <button type="button" wire:click="$set('new_staff_badge_color', '{{ $c }}')" aria-label="Pilih warna {{ $c }}" class="w-9 h-9 rounded-lg border-2 border-black cursor-pointer {{ $new_staff_badge_color === $c ? 'ring-2 ring-black ring-offset-2' : '' }}" style="background-color: {{ $c }}"></button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t-2 border-black flex items-center justify-end gap-3 shrink-0">
                    <button type="button" wire:click="$set('showNewStaffModal', false)" class="px-4 py-2.5 rounded-xl border-2 border-black bg-white hover:bg-stone-50 text-xs font-bold uppercase cursor-pointer shadow-[2px_2px_0px_0px_#000]">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl border-2 border-black bg-[#2D6A4F] text-[#FAF0CA] font-display font-black text-xs uppercase shadow-[2px_2px_0px_0px_#000] hover:bg-[#FFBA08] hover:text-black cursor-pointer transition-all">
                        Simpan Staf Baru
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

<!-- MODAL EDIT STAF GROOMER -->
@if ($showEditStaffModal)
    <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 backdrop-blur-xs p-4 sm:p-6 overflow-y-auto" @keydown.escape.window="$wire.set('showEditStaffModal', false)">
        <div class="border-3 border-black rounded-3xl bg-white max-w-lg w-full p-6 sm:p-8 shadow-[8px_8px_0px_0px_#000] my-auto max-h-[90vh] flex flex-col">
            <div class="flex items-center justify-between pb-3 border-b-2 border-black shrink-0">
                <h2 class="font-display font-black text-xl text-black">Edit Profil Staf Groomer</h2>
                <button type="button" wire:click="$set('showEditStaffModal', false)" aria-label="Tutup modal edit staf" class="w-9 h-9 rounded-lg border-2 border-black bg-white hover:bg-[#F28482] hover:text-black flex items-center justify-center font-black text-lg transition-all cursor-pointer shadow-[2px_2px_0px_0px_#000]">&times;</button>
            </div>

            <form wire:submit.prevent="updateStaff" class="flex flex-col flex-1 min-h-0 pt-4">
                <div class="space-y-4 overflow-y-auto flex-1 pr-1 min-h-0">
                    <div class="space-y-1">
                        <label for="edit-staff-name" class="block text-xs font-bold uppercase text-black">Nama Lengkap <span class="text-red-700">*</span></label>
                        <input id="edit-staff-name" type="text" wire:model="edit_staff_name" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                        @error('edit_staff_name') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="edit-staff-nickname" class="block text-xs font-bold uppercase text-black">Nama Panggilan <span class="text-red-700">*</span></label>
                            <input id="edit-staff-nickname" type="text" wire:model="edit_staff_nickname" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                            @error('edit_staff_nickname') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="edit-staff-phone" class="block text-xs font-bold uppercase text-black">Nomor WhatsApp <span class="text-red-700">*</span></label>
                            <input id="edit-staff-phone" type="tel" wire:model="edit_staff_phone" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                            @error('edit_staff_phone') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="edit-staff-email" class="block text-xs font-bold uppercase text-black">Email Login</label>
                        <input id="edit-staff-email" type="email" wire:model="edit_staff_email" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                        @error('edit_staff_email') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="space-y-1">
                        <label for="edit-staff-title" class="block text-xs font-bold uppercase text-black">Spesialisasi <span class="text-red-700">*</span></label>
                        <input id="edit-staff-title" type="text" wire:model="edit_staff_title" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]">
                        @error('edit_staff_title') <span class="text-xs font-bold text-red-700 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="space-y-1">
                        <label for="edit-staff-bio" class="block text-xs font-bold uppercase text-black">Biografi Singkat</label>
                        <textarea id="edit-staff-bio" wire:model="edit_staff_bio" rows="2" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7]"></textarea>
                    </div>

                    <div class="space-y-1">
                        <span class="block text-xs font-bold uppercase text-black">Warna Kartu</span>
                        <div class="flex gap-2">
                            @foreach (['#FFBA08', '#A7D7C5', '#BEE1E6', '#FAF0CA', '#2D6A4F'] as $c)
                                <button type="button" wire:click="$set('edit_staff_badge_color', '{{ $c }}')" aria-label="Pilih warna {{ $c }}" class="w-9 h-9 rounded-lg border-2 border-black cursor-pointer {{ $edit_staff_badge_color === $c ? 'ring-2 ring-black ring-offset-2' : '' }}" style="background-color: {{ $c }}"></button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t-2 border-black flex items-center justify-end gap-3 shrink-0">
                    <button type="button" wire:click="$set('showEditStaffModal', false)" class="px-4 py-2.5 rounded-xl border-2 border-black bg-white hover:bg-stone-50 text-xs font-bold uppercase cursor-pointer shadow-[2px_2px_0px_0px_#000]">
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
