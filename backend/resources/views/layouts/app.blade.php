<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ZooLens') · ZooLens</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        paper: '#FAF9F6',
                        forest: { DEFAULT: '#14532D', dark: '#0F3F22' },
                    },
                },
            },
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
        .safe-bottom { padding-bottom: env(safe-area-inset-bottom); }
        :focus-visible { outline: 2px solid #14532D; outline-offset: 2px; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition-duration: 0.01ms !important; animation-duration: 0.01ms !important; scroll-behavior: auto !important; }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-paper text-stone-800 antialiased">

@php
    $navItems = [
        ['label' => 'Scanner', 'url' => url('/'),        'active' => request()->is('/'),         'icon' => 'camera'],
        ['label' => 'Safari',  'url' => url('/safari'),  'active' => request()->is('safari*'),   'icon' => 'medal'],
        ['label' => 'History', 'url' => url('/history'), 'active' => request()->is('history*'),  'icon' => 'clock-rotate-left'],
    ];
    if (config('zoolens.demo_mode')) {
        $navItems[] = ['label' => 'Demo', 'url' => url('/demo'), 'active' => request()->is('demo*'), 'icon' => 'flask'];
    }
@endphp

{{-- ===== NAVBAR ===== --}}
<header class="sticky top-0 z-40 border-b border-stone-200 bg-paper">
    <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 md:grid md:grid-cols-[1fr_auto_1fr]" aria-label="Navigasi utama">
        <a href="{{ url('/') }}" class="justify-self-start text-2xl font-extrabold tracking-tight text-forest">Zoo<span class="text-amber-700">Lens</span></a>

        {{-- Menu desktop: pill di tengah --}}
        <div class="hidden items-center gap-1 rounded-full border border-stone-200 bg-white p-1 md:flex">
            @foreach ($navItems as $item)
                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                   class="rounded-full px-4 py-1.5 text-sm font-medium transition
                          {{ $item['active'] ? 'bg-stone-600 text-white' : 'text-stone-600 hover:text-stone-900' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>

        {{-- Akun (desktop) --}}
        <div class="hidden items-center justify-end gap-3 md:flex">
            @auth
                <span class="max-w-[10rem] truncate text-sm text-stone-500">Hai, {{ auth()->user()->name }}</span>
                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-full border border-stone-300 px-4 py-1.5 text-sm font-semibold text-stone-800 transition hover:border-stone-900">
                        Logout
                    </button>
                </form>
            @else
                <a href="{{ url('/login') }}"
                   class="rounded-full bg-forest px-5 py-1.5 text-sm font-semibold text-white transition hover:bg-forest-dark">
                    Login
                </a>
            @endauth
        </div>

        {{-- Mobile toggle --}}
        <button id="navToggle" type="button" aria-label="Buka menu" aria-expanded="false"
                class="grid h-10 w-10 place-items-center rounded-full border border-stone-200 bg-white text-stone-800 hover:border-stone-900 md:hidden">
            <svg id="iconOpen" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg id="iconClose" class="hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </nav>

    {{-- Mobile menu --}}
    <div id="mobileMenu" class="hidden border-t border-stone-200 bg-paper md:hidden">
        <div class="mx-auto max-w-6xl space-y-1 px-4 py-3">
            @foreach ($navItems as $item)
                <a href="{{ $item['url'] }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-3 text-base font-semibold
                          {{ $item['active'] ? 'bg-stone-600 text-white' : 'text-stone-700 hover:bg-stone-100' }}">
                    <i class="fa-solid fa-{{ $item['icon'] }} w-5 text-center {{ $item['active'] ? 'text-white' : 'text-stone-400' }}" aria-hidden="true"></i> {{ $item['label'] }}
                </a>
            @endforeach
            <div class="pt-2">
                @auth
                    <form method="POST" action="{{ url('/logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-full border border-stone-300 px-3 py-3 text-base font-semibold text-stone-800">
                            Logout
                        </button>
                    </form>
                @else
                    <a href="{{ url('/login') }}" class="block rounded-full bg-forest px-3 py-3 text-center text-base font-semibold text-white">Login</a>
                @endauth
            </div>
        </div>
    </div>
</header>

{{-- ===== FLASH MESSAGE ===== --}}
@if (session('status') || session('error'))
    <div class="mx-auto mt-4 w-full max-w-6xl px-4 sm:px-6">
        <div class="rounded-lg border px-4 py-3 text-sm font-medium
                    {{ session('error') ? 'border-red-200 bg-red-50 text-red-700' : 'border-stone-300 border-l-4 border-l-forest bg-white text-stone-800' }}">
            {{ session('error') ?? session('status') }}
        </div>
    </div>
@endif

{{-- ===== CONTENT ===== --}}
<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 sm:py-12">
    @yield('content')
</main>

{{-- ===== FOOTER ===== --}}
<footer class="safe-bottom border-t border-stone-200 bg-paper">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-center text-sm text-stone-500 sm:flex-row sm:px-6 sm:text-left">
        <p><span class="font-extrabold text-forest">Zoo<span class="text-amber-700">Lens</span></span> &nbsp;Deteksi satwa interaktif &amp; edukasi kebun binatang berbasis AI.</p>
        <p>&copy; {{ date('Y') }} Kelompok 10 · Informatika, Universitas Kristen Petra</p>
    </div>
</footer>

<script>
    (function () {
        const btn = document.getElementById('navToggle');
        const menu = document.getElementById('mobileMenu');
        const iOpen = document.getElementById('iconOpen');
        const iClose = document.getElementById('iconClose');
        btn.addEventListener('click', function () {
            const open = menu.classList.toggle('hidden') === false;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            iOpen.classList.toggle('hidden', open);
            iClose.classList.toggle('hidden', !open);
        });
    })();
</script>
@stack('scripts')
</body>
</html>