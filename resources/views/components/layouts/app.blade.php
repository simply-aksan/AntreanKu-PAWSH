<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('layouts.partials.head-meta', [
        'title' => $title ?? null,
        'description' => $description ?? null,
    ])
</head>
<body class="bg-[#FDFBF7] bg-grid-soft text-[#121212] font-sans antialiased min-h-screen flex flex-col selection:bg-[#2D6A4F] selection:text-[#FFBA08] relative overflow-x-hidden">

    <!-- Background Decorative Pet Watermarks (Persisted across SPA navigations) -->
    @persist('bg-watermarks')
        <div class="fixed inset-0 pointer-events-none select-none z-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -top-6 -left-6 w-36 h-36 text-[#2D6A4F]/10 rotate-12"><x-lucide-paw-print class="w-full h-full" /></div>
            <div class="absolute top-1/3 -left-4 w-24 h-24 text-[#FFBA08]/15 -rotate-45"><x-lucide-bone class="w-full h-full" /></div>
            <div class="absolute top-24 -right-8 w-40 h-40 text-[#2D6A4F]/10 rotate-[-15deg]"><x-lucide-dog class="w-full h-full" /></div>
            <div class="absolute top-2/3 -left-6 w-32 h-32 text-[#2D6A4F]/10 rotate-12"><x-lucide-cat class="w-full h-full" /></div>
            <div class="absolute bottom-20 -right-6 w-36 h-36 text-[#FFBA08]/15 rotate-12"><x-lucide-paw-print class="w-full h-full" /></div>
            <div class="absolute bottom-6 left-1/4 w-20 h-20 text-[#A7D7C5]/20 rotate-45"><x-lucide-bone class="w-full h-full" /></div>
            <div class="absolute top-1/2 right-12 w-16 h-16 text-[#A7D7C5]/25 rotate-45"><x-lucide-sparkles class="w-full h-full" /></div>
        </div>
    @endpersist

    @include('layouts.partials.navbar')

    @include('layouts.partials.floating-toasts')

    <!-- Main Page Content (Extra bottom padding prevents floating AI pill overlap on mobile) -->
    <main class="relative flex-grow pb-24 sm:pb-12">
        {{ $slot }}
    </main>

    @include('layouts.partials.footer')

    <!-- AI Pet Care & Grooming Consultant Modal (Persisted across SPA navigations) -->
    @persist('ai-consultant')
        <livewire:ai-consultant-modal />
    @endpersist

    @livewireScripts
</body>
</html>
