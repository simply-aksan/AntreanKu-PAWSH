<!-- AVATAR CUSTOMIZER / CROP & SIZE MODAL -->
<div
    x-show="showModal"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-[100] bg-black/70 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
>
    <div
        @click.away="showModal = false"
        class="max-w-md w-full bg-white border-3 border-black rounded-3xl p-6 shadow-[8px_8px_0px_0px_#121212] space-y-5 relative"
    >
        <div class="flex items-center justify-between border-b-2 border-black/10 pb-3">
            <div class="flex items-center gap-2">
                <x-lucide-crop class="w-5 h-5 text-[#2D6A4F] stroke-[2.5]" />
                <h2 class="font-display font-black text-lg text-black">Sesuaikan Ukuran Foto</h2>
            </div>
            <button
                type="button"
                @click="showModal = false"
                aria-label="Tutup editor foto"
                class="p-1.5 rounded-lg border-2 border-black hover:bg-stone-100 cursor-pointer"
            >
                <x-lucide-x class="w-4 h-4 stroke-[2.5]" />
            </button>
        </div>

        <div class="flex flex-col items-center gap-3">
            <p class="text-xs font-semibold text-stone-700 text-center">
                Geser gambar untuk mengatur posisi &amp; gunakan slider di bawah untuk mengatur ukuran/zoom.
            </p>

            <div
                class="w-64 h-64 rounded-3xl border-3 border-black overflow-hidden relative shadow-[4px_4px_0px_0px_#000] bg-[#FAF0CA] flex items-center justify-center cursor-move select-none touch-none"
                @mousedown="startDrag($event)"
                @mousemove="onDrag($event)"
                @mouseup="endDrag()"
                @mouseleave="endDrag()"
                @touchstart="startDrag($event)"
                @touchmove="onDrag($event)"
                @touchend="endDrag()"
            >
                <canvas x-ref="previewCanvas" width="400" height="400" class="w-full h-full object-cover pointer-events-none"></canvas>
                <div class="absolute inset-0 pointer-events-none rounded-3xl border-2 border-dashed border-black/40"></div>
            </div>
        </div>

        <div class="space-y-2 bg-[#FDFBF7] p-3.5 rounded-2xl border-2 border-black">
            <div class="flex items-center justify-between text-xs font-bold text-black">
                <label for="avatar-zoom-range" class="flex items-center gap-1.5 uppercase tracking-wider text-xs">
                    <x-lucide-zoom-in class="w-3.5 h-3.5 text-[#2D6A4F]" />
                    <span>Ukuran / Skala Foto</span>
                </label>
                <span class="font-mono font-black" x-text="zoom + '%'"></span>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" @click="changeZoom(-15)" aria-label="Perkecil ukuran foto" class="p-2 rounded-xl border-2 border-black bg-white hover:bg-[#FAF0CA] shadow-[1.5px_1.5px_0px_0px_#000] cursor-pointer" title="Perkecil Ukuran">
                    <x-lucide-minus class="w-4 h-4 stroke-[2.5]" />
                </button>

                <input id="avatar-zoom-range" type="range" min="50" max="250" step="5" x-model.number="zoom" @input="drawCanvas()" class="w-full accent-[#2D6A4F] cursor-pointer">

                <button type="button" @click="changeZoom(15)" aria-label="Perbesar ukuran foto" class="p-2 rounded-xl border-2 border-black bg-white hover:bg-[#FAF0CA] shadow-[1.5px_1.5px_0px_0px_#000] cursor-pointer" title="Perbesar Ukuran">
                    <x-lucide-plus class="w-4 h-4 stroke-[2.5]" />
                </button>

                <button type="button" @click="resetTransform()" aria-label="Reset posisi foto" class="p-2 rounded-xl border-2 border-black bg-white hover:bg-stone-100 shadow-[1.5px_1.5px_0px_0px_#000] cursor-pointer" title="Reset Ukuran & Posisi">
                    <x-lucide-rotate-ccw class="w-4 h-4 stroke-[2.5]" />
                </button>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <button type="button" @click="showModal = false" class="px-4 py-2.5 rounded-xl border-2 border-black bg-white hover:bg-stone-100 text-stone-800 font-display font-black text-xs uppercase tracking-wider shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                Batal
            </button>
            <button type="button" @click="applyAvatar()" class="px-5 py-2.5 rounded-xl border-2 border-black bg-[#FFBA08] hover:bg-[#2D6A4F] text-black hover:text-[#FAF0CA] font-display font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_0px_#000] flex items-center gap-1.5 cursor-pointer transition-all">
                <x-lucide-check class="w-4 h-4 stroke-[2.5]" />
                <span>Gunakan Foto Ini</span>
            </button>
        </div>
    </div>
</div>
