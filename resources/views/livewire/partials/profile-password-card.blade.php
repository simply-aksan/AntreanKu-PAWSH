<!-- Section 2: Keamanan Akun & Ubah Kata Sandi -->
<div class="border-3 border-black rounded-3xl bg-white p-6 sm:p-8 shadow-[6px_6px_0px_0px_#121212] space-y-6">
    <div class="flex items-center justify-between border-b-2 border-black/10 pb-4">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-[#FAF0CA] border-2 border-black flex items-center justify-center shadow-[1.5px_1.5px_0px_0px_#000]">
                <x-lucide-shield-alert class="w-4 h-4 text-black stroke-[2.5]" />
            </div>
            <div>
                <h2 class="font-display font-black text-lg text-black">Keamanan &amp; Kata Sandi</h2>
                <p class="text-xs text-stone-600 font-medium">Ubah kata sandi untuk mengamankan akses akun Anda.</p>
            </div>
        </div>
    </div>

    <form wire:submit.prevent="updatePassword" class="space-y-4">
        <div class="space-y-1.5">
            <label for="profile-current-password" class="block font-bold uppercase tracking-wider text-black text-xs">
                Kata Sandi Saat Ini <span class="text-red-700">*</span>
            </label>
            <input
                id="profile-current-password"
                type="password"
                wire:model="current_password"
                class="w-full text-sm font-semibold px-4 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7] shadow-[2px_2px_0px_0px_#000] focus:shadow-[4px_4px_0px_0px_#000] focus:outline-hidden"
                placeholder="Ketik kata sandi saat ini..."
            >
            @error('current_password')
                <span class="text-xs font-bold text-red-700 block">{{ $message }}</span>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="profile-new-password" class="block font-bold uppercase tracking-wider text-black text-xs">
                    Kata Sandi Baru <span class="text-red-700">*</span>
                </label>
                <input
                    id="profile-new-password"
                    type="password"
                    wire:model="new_password"
                    class="w-full text-sm font-semibold px-4 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7] shadow-[2px_2px_0px_0px_#000] focus:shadow-[4px_4px_0px_0px_#000] focus:outline-hidden"
                    placeholder="Minimal 6 karakter..."
                >
                @error('new_password')
                    <span class="text-xs font-bold text-red-700 block">{{ $message }}</span>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="profile-new-password-confirm" class="block font-bold uppercase tracking-wider text-black text-xs">
                    Konfirmasi Kata Sandi Baru <span class="text-red-700">*</span>
                </label>
                <input
                    id="profile-new-password-confirm"
                    type="password"
                    wire:model="new_password_confirmation"
                    class="w-full text-sm font-semibold px-4 py-2.5 rounded-xl border-2 border-black bg-[#FDFBF7] shadow-[2px_2px_0px_0px_#000] focus:shadow-[4px_4px_0px_0px_#000] focus:outline-hidden"
                    placeholder="Ulangi kata sandi baru..."
                >
                @error('new_password_confirmation')
                    <span class="text-xs font-bold text-red-700 block">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="flex items-center justify-end pt-2">
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="px-5 py-2.5 rounded-xl border-2 border-black bg-[#FFBA08] text-black font-display font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_0px_#000] hover:bg-[#2D6A4F] hover:text-[#FAF0CA] hover:translate-x-[-1px] hover:translate-y-[-1px] active:translate-x-[1px] active:translate-y-[1px] cursor-pointer flex items-center gap-2 transition-all disabled:opacity-50"
            >
                <x-lucide-lock class="w-4 h-4 stroke-[2.5]" />
                <span wire:loading.remove wire:target="updatePassword">Ubah Kata Sandi</span>
                <span wire:loading wire:target="updatePassword">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
