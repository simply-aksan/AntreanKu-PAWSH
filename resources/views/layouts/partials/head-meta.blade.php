<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

@php
    $pageTitle = $title ?? 'PAWSH! Pet Grooming & Studio - AntreanKu';
    $pageDescription = $description ?? 'Sistem reservasi dan manajemen antrean grooming hewan cerdas berbasis waktu oleh AntreanKu untuk PAWSH! Pet Care & Grooming Studio. Anti double-booking dengan e-tiket live tracking.';
    $ogImage = asset('assets/PAWSH_logo.svg');
@endphp

<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDescription }}">

<!-- OpenGraph & Social Metadata -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="AntreanKu - PAWSH! Pet Studio">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $pageDescription }}">

<!-- Favicon: Authentic PAWSH! Lightweight Vector Logo -->
<link rel="icon" type="image/svg+xml" href="{{ asset('assets/PAWSH_logo.svg') }}">

<!-- Google Fonts: Space Grotesk (Headings) & Plus Jakarta Sans (Body) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700;900&display=swap" rel="stylesheet">

@if (request()->routeIs('home'))
    <!-- 3D Model Viewer by Google (loaded only on homepage with SRI verification) -->
    <link rel="preconnect" href="https://ajax.googleapis.com" crossorigin>
    <script
        type="module"
        src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"
        integrity="sha384-dTfziYIWhArUYCl9L5LccPae3g+d++QNISHOhKZGPfOr5/d6fUVmAfHRww9GMQZQ"
        crossorigin="anonymous"
        defer
    ></script>
@endif

@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
