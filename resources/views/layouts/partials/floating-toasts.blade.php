<!-- Global Floating Toast Notifications -->
<div
    x-data="{
        toasts: [],
        nextId: 1,
        init() {
            const initial = @js(array_values(array_filter([
                session('success') ? ['type' => 'success', 'message' => session('success')] : null,
                session('warning') ? ['type' => 'warning', 'message' => session('warning')] : null,
                session('error') ? ['type' => 'error', 'message' => session('error')] : null,
                session('profile_success') ? ['type' => 'success', 'message' => session('profile_success')] : null,
                session('password_success') ? ['type' => 'success', 'message' => session('password_success')] : null,
            ])));
            initial.forEach(t => this.addToast(t));
        },
        addToast(detail) {
            const payload = Array.isArray(detail) ? detail[0] : detail;
            if (!payload || !payload.message) return;
            const id = this.nextId++;
            const toast = {
                id,
                type: payload.type || 'success',
                message: payload.message,
                paused: false,
                remaining: 5000,
                timer: null
            };
            this.toasts.push(toast);
            this.startTimer(toast);
        },
        startTimer(toast) {
            clearTimeout(toast.timer);
            toast.startedAt = Date.now();
            toast.timer = setTimeout(() => this.removeToast(toast.id), toast.remaining);
        },
        pauseTimer(toast) {
            toast.paused = true;
            clearTimeout(toast.timer);
            toast.remaining = Math.max(800, toast.remaining - (Date.now() - (toast.startedAt || Date.now())));
        },
        resumeTimer(toast) {
            toast.paused = false;
            this.startTimer(toast);
        },
        removeToast(id) {
            const target = this.toasts.find(t => t.id === id);
            if (target) clearTimeout(target.timer);
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    @toast.window="addToast($event.detail)"
    class="fixed top-24 right-4 sm:right-6 z-50 w-[calc(100vw-2rem)] max-w-sm space-y-3 pointer-events-none print:hidden"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="true"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-x-8 opacity-0"
            x-transition:enter-end="translate-x-0 opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0 opacity-100"
            x-transition:leave-end="translate-x-8 opacity-0"
            @mouseenter="pauseTimer(toast)"
            @mouseleave="resumeTimer(toast)"
            :class="{
                'bg-[#A7D7C5]': toast.type === 'success',
                'bg-[#FFBA08]': toast.type === 'warning',
                'bg-[#F28482]': toast.type === 'error'
            }"
            class="pointer-events-auto border-2 border-black rounded-2xl p-3.5 sm:p-4 shadow-[4px_4px_0px_0px_#121212] flex items-start gap-3"
            role="status"
        >
            <div
                :class="{
                    'text-[#A7D7C5]': toast.type === 'success',
                    'text-[#FFBA08]': toast.type === 'warning',
                    'text-[#F28482]': toast.type === 'error'
                }"
                class="w-8 h-8 rounded-lg bg-black flex items-center justify-center shrink-0 mt-0.5"
            >
                <template x-if="toast.type === 'success'">
                    <x-lucide-check class="w-4 h-4 stroke-[2.5]" />
                </template>
                <template x-if="toast.type === 'warning'">
                    <x-lucide-info class="w-4 h-4 stroke-[2.5]" />
                </template>
                <template x-if="toast.type === 'error'">
                    <x-lucide-alert-triangle class="w-4 h-4 stroke-[2.5]" />
                </template>
            </div>

            <p x-text="toast.message" class="font-bold text-xs sm:text-sm text-black leading-snug flex-1 pt-0.5"></p>

            <button
                type="button"
                @click="removeToast(toast.id)"
                class="p-1.5 rounded-lg border border-transparent hover:border-black hover:bg-black/10 text-black shrink-0 cursor-pointer transition-colors"
                aria-label="Tutup notifikasi"
            >
                <x-lucide-x class="w-4 h-4 stroke-[2.5]" />
            </button>
        </div>
    </template>
</div>
