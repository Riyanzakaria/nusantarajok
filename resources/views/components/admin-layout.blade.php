<!DOCTYPE html>
<html lang="id" class="scroll-smooth dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Panel Internal — Bengkel Jok Nusantara' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="antialiased min-h-screen flex flex-col"
    style="background-color: oklch(0.12 0.018 55); color: oklch(0.93 0.012 75);"
    x-data="{ mobileMenuOpen: false }"
    @keydown.escape.window="mobileMenuOpen = false"
>
    {{-- Internal Admin/Technician Header (tanpa navbar publik, footer publik, dan widget WA) --}}
    <header
        class="fixed top-0 w-full z-[200] border-b py-3"
        style="background: oklch(0.10 0.015 55 / 0.96); backdrop-filter: blur(16px); border-color: oklch(0.22 0.02 55);"
    >
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 flex items-center justify-between gap-4" aria-label="Navigasi Panel Internal">
            <div class="flex items-center gap-4 min-w-0">
                <a href="{{ route('dashboard.index') }}" class="flex items-center gap-2.5 shrink-0" aria-label="Dashboard Bengkel Jok Nusantara">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Nusantara Jok" class="h-10 sm:h-11 w-auto rounded-md" style="object-fit: contain;">
                    <span class="hidden sm:inline font-display font-700 text-sm tracking-tight" style="color: oklch(0.93 0.012 75);">Panel Internal</span>
                </a>

                {{-- Desktop quick links --}}
                <div class="hidden md:flex items-center gap-1 pl-4" style="border-left: 1px solid oklch(0.22 0.02 55);">
                    <a href="{{ route('dashboard.index') }}"
                       class="px-3 py-1.5 text-xs font-sans font-700 uppercase tracking-wider transition-colors"
                       style="{{ request()->routeIs('dashboard.index') ? 'background: oklch(0.67 0.13 66 / 0.14); color: oklch(0.75 0.11 67); border: 1px solid oklch(0.67 0.13 66 / 0.4);' : 'color: oklch(0.68 0.022 65); border: 1px solid transparent;' }}">
                        Dashboard
                    </a>
                    @auth
                        @if(Auth::user()->isAdmin())
                            <a href="{{ route('dashboard.leads.index') }}"
                               class="px-3 py-1.5 text-xs font-sans font-700 uppercase tracking-wider transition-colors"
                               style="{{ request()->routeIs('dashboard.leads.*') ? 'background: oklch(0.67 0.13 66 / 0.14); color: oklch(0.75 0.11 67); border: 1px solid oklch(0.67 0.13 66 / 0.4);' : 'color: oklch(0.68 0.022 65); border: 1px solid transparent;' }}">
                                Leads
                            </a>
                            <a href="{{ route('admin.orders.index') }}"
                               class="px-3 py-1.5 text-xs font-sans font-700 uppercase tracking-wider transition-colors"
                               style="{{ request()->routeIs('admin.orders.*') ? 'background: oklch(0.67 0.13 66 / 0.14); color: oklch(0.75 0.11 67); border: 1px solid oklch(0.67 0.13 66 / 0.4);' : 'color: oklch(0.68 0.022 65); border: 1px solid transparent;' }}">
                                Pesanan Online
                            </a>
                            <a href="{{ route('admin.schedule.index') }}"
                               class="px-3 py-1.5 text-xs font-sans font-700 uppercase tracking-wider transition-colors"
                               style="{{ request()->routeIs('admin.schedule.*') ? 'background: oklch(0.67 0.13 66 / 0.14); color: oklch(0.75 0.11 67); border: 1px solid oklch(0.67 0.13 66 / 0.4);' : 'color: oklch(0.68 0.022 65); border: 1px solid transparent;' }}">
                                Jadwal
                            </a>
                            <a href="{{ route('dashboard.work-orders.history') }}"
                               class="px-3 py-1.5 text-xs font-sans font-700 uppercase tracking-wider transition-colors"
                               style="{{ request()->routeIs('dashboard.work-orders.history') ? 'background: oklch(0.67 0.13 66 / 0.14); color: oklch(0.75 0.11 67); border: 1px solid oklch(0.67 0.13 66 / 0.4);' : 'color: oklch(0.68 0.022 65); border: 1px solid transparent;' }}">
                                Riwayat
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            {{-- Right controls --}}
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('home') }}" target="_blank" rel="noopener"
                   class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-sans font-600 transition-colors"
                   style="color: oklch(0.68 0.022 65); border: 1px solid oklch(0.28 0.025 55);"
                   title="Buka situs publik di tab baru">
                    Lihat Situs
                </a>

                @auth
                <div class="flex items-center gap-3 pl-3" style="border-left: 1px solid oklch(0.28 0.025 55);">
                    <div class="hidden sm:flex flex-col items-end leading-tight">
                        <span class="text-xs font-sans font-700" style="color: oklch(0.93 0.012 75);">{{ Auth::user()->name }}</span>
                        <span class="text-[0.65rem] font-sans uppercase tracking-wider" style="color: oklch(0.55 0.020 62);">
                            {{ Auth::user()->isAdmin() ? 'Admin' : 'Teknisi' }}
                        </span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="touch-target px-3 h-9 flex items-center justify-center gap-1.5 text-xs font-sans font-700 uppercase tracking-wider transition-colors duration-200"
                            style="color: oklch(0.72 0.025 68); border: 1px solid oklch(0.28 0.025 55);"
                            title="Keluar"
                            aria-label="Keluar">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
                @endauth

                {{-- Mobile Menu Toggle --}}
                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen.toString()"
                    class="md:hidden touch-target w-9 h-9 flex items-center justify-center transition-colors duration-200"
                    style="color: oklch(0.72 0.025 68); border: 1px solid oklch(0.28 0.025 55);"
                    aria-label="Buka menu panel internal"
                >
                    <svg x-show="!mobileMenuOpen" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </nav>

        {{-- Mobile Internal Navigation Drawer --}}
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="md:hidden"
            style="background: oklch(0.10 0.015 55 / 0.98); border-top: 1px solid oklch(0.22 0.02 55);"
        >
            <nav class="max-w-7xl mx-auto px-4 py-4 flex flex-col gap-1">
                <a href="{{ route('dashboard.index') }}" @click="mobileMenuOpen = false"
                   class="px-4 py-3 text-sm font-sans font-700"
                   style="color: {{ request()->routeIs('dashboard.index') ? 'oklch(0.75 0.11 67)' : 'oklch(0.78 0.02 68)' }}; border-bottom: 1px solid oklch(0.18 0.02 55);">
                    Dashboard Work Order
                </a>
                @auth
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('dashboard.leads.index') }}" @click="mobileMenuOpen = false"
                           class="px-4 py-3 text-sm font-sans font-700"
                           style="color: {{ request()->routeIs('dashboard.leads.*') ? 'oklch(0.75 0.11 67)' : 'oklch(0.78 0.02 68)' }}; border-bottom: 1px solid oklch(0.18 0.02 55);">
                            Prospek (Leads)
                        </a>
                        <a href="{{ route('admin.orders.index') }}" @click="mobileMenuOpen = false"
                           class="px-4 py-3 text-sm font-sans font-700"
                           style="color: {{ request()->routeIs('admin.orders.*') ? 'oklch(0.75 0.11 67)' : 'oklch(0.78 0.02 68)' }}; border-bottom: 1px solid oklch(0.18 0.02 55);">
                            Pesanan Online
                        </a>
                        <a href="{{ route('admin.schedule.index') }}" @click="mobileMenuOpen = false"
                           class="px-4 py-3 text-sm font-sans font-700"
                           style="color: {{ request()->routeIs('admin.schedule.*') ? 'oklch(0.75 0.11 67)' : 'oklch(0.78 0.02 68)' }}; border-bottom: 1px solid oklch(0.18 0.02 55);">
                            Jadwal Slot
                        </a>
                        <a href="{{ route('dashboard.work-orders.history') }}" @click="mobileMenuOpen = false"
                           class="px-4 py-3 text-sm font-sans font-700"
                           style="color: {{ request()->routeIs('dashboard.work-orders.history') ? 'oklch(0.75 0.11 67)' : 'oklch(0.78 0.02 68)' }}; border-bottom: 1px solid oklch(0.18 0.02 55);">
                            Riwayat &amp; Analisis
                        </a>
                    @endif
                @endauth
                <a href="{{ route('home') }}" target="_blank" rel="noopener" @click="mobileMenuOpen = false"
                   class="px-4 py-3 text-xs font-sans uppercase tracking-wider"
                   style="color: oklch(0.55 0.020 62);">
                    Buka Situs Publik ↗
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-grow w-full">
        {{ $slot }}
    </main>

    @stack('scripts')
</body>
</html>
