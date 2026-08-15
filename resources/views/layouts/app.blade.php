<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name')) — E-Cinema</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        @media print {
            header,
            footer,
            nav,
            .no-print {
                display: none !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                max-width: none !important;
            }
            body {
                background: #fff !important;
            }
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased bg-ink text-dark-green min-h-screen flex flex-col">
    <header class="sticky top-0 z-40 border-b border-border-soft/80 bg-white/80 backdrop-blur-md" x-data="{ mobileOpen: false }">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ url('/') }}" class="flex items-center gap-2">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-dark-green font-display text-lg font-bold text-lime-accent">E</span>
                <span class="font-display text-xl font-bold tracking-tight">E-Cinema</span>
            </a>

            <nav class="hidden items-center gap-1 lg:flex">
                <a href="{{ route('home') }}" class="rounded-xl px-3 py-2 text-sm font-semibold text-dark-green/70 transition hover:bg-dark-green/5 hover:text-dark-green {{ request()->routeIs('home') ? 'text-dark-green bg-dark-green/5' : '' }}">Beranda</a>
                <a href="{{ route('home') }}#now-showing" class="rounded-xl px-3 py-2 text-sm font-semibold text-dark-green/70 transition hover:bg-dark-green/5 hover:text-dark-green">Now Showing</a>
                <a href="{{ route('home') }}#upcoming" class="rounded-xl px-3 py-2 text-sm font-semibold text-dark-green/70 transition hover:bg-dark-green/5 hover:text-dark-green">Upcoming</a>
                <a href="{{ route('home') }}#snacks" class="rounded-xl px-3 py-2 text-sm font-semibold text-dark-green/70 transition hover:bg-dark-green/5 hover:text-dark-green">F&amp;B</a>
                @auth
                    <a href="{{ route('my-tickets') }}" class="rounded-xl px-3 py-2 text-sm font-semibold text-dark-green/70 transition hover:bg-dark-green/5 hover:text-dark-green {{ request()->routeIs('my-tickets') ? 'text-dark-green bg-dark-green/5' : '' }}">Tiket Saya</a>
                    <a href="{{ route('profile.edit') }}" class="rounded-xl px-3 py-2 text-sm font-semibold text-dark-green/70 transition hover:bg-dark-green/5 hover:text-dark-green {{ request()->routeIs('profile.edit') ? 'text-dark-green bg-dark-green/5' : '' }}">Profil</a>
                @endauth
            </nav>

            <nav class="hidden items-center gap-2 lg:flex">
                @auth
                    @if(auth()->user()->isFnbStaff())
                        <a href="{{ route('fnb.dashboard') }}" class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent {{ request()->routeIs('fnb.*') ? 'bg-dark-green text-lime-accent' : '' }}">
                            <x-icon name="popcorn" class="h-4 w-4" />
                            Loket F&amp;B
                        </a>
                    @endif
                    <div class="hidden sm:flex items-center gap-2 rounded-xl border border-border-soft bg-white px-3 py-1.5">
                        <span class="grid h-6 w-6 place-items-center rounded-full bg-lime-accent text-[10px] font-bold text-dark-green">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="text-sm font-semibold text-dark-green">{{ auth()->user()->name }}</span>
                    </div>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="rounded-xl px-3 py-2 text-sm font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">Dashboard</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-xl bg-dark-green px-4 py-2 text-sm font-semibold text-lime-accent transition hover:opacity-90 active:scale-95">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl px-3 py-2 text-sm font-semibold text-dark-green transition hover:bg-dark-green/5">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-xl bg-lime-accent px-4 py-2 text-sm font-bold text-dark-green transition hover:brightness-95 active:scale-95">Daftar</a>
                @endauth
            </nav>

            <button type="button" @click="mobileOpen = !mobileOpen" aria-label="Menu" class="grid h-10 w-10 place-items-center rounded-xl border border-border-soft bg-white text-dark-green transition hover:bg-ink lg:hidden">
                <x-icon name="menu" class="h-5 w-5" x-show="!mobileOpen" />
                <x-icon name="x" class="h-5 w-5" x-show="mobileOpen" x-cloak />
            </button>
        </div>

        <div x-show="mobileOpen" x-cloak x-transition class="border-t border-border-soft bg-white px-4 py-4 lg:hidden">
            <nav class="flex flex-col gap-1">
                <a href="{{ route('home') }}" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-dark-green/70 transition hover:bg-ink hover:text-dark-green">Beranda</a>
                <a href="{{ route('home') }}#now-showing" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-dark-green/70 transition hover:bg-ink hover:text-dark-green">Now Showing</a>
                <a href="{{ route('home') }}#upcoming" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-dark-green/70 transition hover:bg-ink hover:text-dark-green">Upcoming</a>
                <a href="{{ route('home') }}#snacks" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-dark-green/70 transition hover:bg-ink hover:text-dark-green">F&amp;B</a>
                @auth
                    <a href="{{ route('my-tickets') }}" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-dark-green/70 transition hover:bg-ink hover:text-dark-green">Tiket Saya</a>
                    <a href="{{ route('profile.edit') }}" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-dark-green/70 transition hover:bg-ink hover:text-dark-green">Profil</a>
                    @if(auth()->user()->isFnbStaff())
                        <a href="{{ route('fnb.dashboard') }}" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-dark-green/70 transition hover:bg-ink hover:text-dark-green">Loket F&amp;B</a>
                    @endif
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" @click="mobileOpen = false" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-dark-green/70 transition hover:bg-ink hover:text-dark-green">Dashboard Admin</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-border-soft pt-2 mt-2">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-dark-green px-3 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">Keluar</button>
                    </form>
                @else
                    <div class="mt-2 flex items-center gap-2 border-t border-border-soft pt-3">
                        <a href="{{ route('login') }}" @click="mobileOpen = false" class="flex-1 rounded-xl border border-border-soft px-3 py-2.5 text-center text-sm font-semibold text-dark-green transition hover:bg-ink">Masuk</a>
                        <a href="{{ route('register') }}" @click="mobileOpen = false" class="flex-1 rounded-xl bg-lime-accent px-3 py-2.5 text-center text-sm font-bold text-dark-green transition hover:brightness-95">Daftar</a>
                    </div>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full px-4 py-8 @yield('main_class', 'max-w-6xl')">
        @if(session('status'))
            <div class="mb-6 rounded-2xl border border-lime-accent bg-lime-accent/15 px-4 py-3 text-sm font-medium text-dark-green">
                {{ session('status') }}
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="mt-auto border-t border-border-soft bg-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="grid h-8 w-8 place-items-center rounded-xl bg-dark-green font-display text-base font-bold text-lime-accent">E</span>
                    <span class="font-display text-lg font-bold tracking-tight">E-Cinema</span>
                </div>
                <p class="mt-3 max-w-xs text-sm text-gray-500">
                    Pemesanan tiket bioskop real-time: pilih kursi, bayar online, dan terima tiket digital langsung ke email Anda.
                </p>
            </div>

            <div>
                <h3 class="text-sm font-bold uppercase tracking-wide text-dark-green">Jelajah</h3>
                <ul class="mt-3 space-y-2 text-sm text-gray-500">
                    <li><a href="{{ route('home') }}" class="transition hover:text-dark-green">Beranda</a></li>
                    <li><a href="{{ route('home') }}#now-showing" class="transition hover:text-dark-green">Film Tayang</a></li>
                    @auth
                        <li><a href="{{ route('my-tickets') }}" class="transition hover:text-dark-green">Tiket Saya</a></li>
                    @endauth
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-bold uppercase tracking-wide text-dark-green">Layanan</h3>
                <ul class="mt-3 space-y-2 text-sm text-gray-500">
                    <li><a href="{{ route('home') }}" class="transition hover:text-dark-green">Cara Memesan</a></li>
                    <li><a href="{{ route('login') }}" class="transition hover:text-dark-green">Masuk Akun</a></li>
                    @guest
                        <li><a href="{{ route('register') }}" class="transition hover:text-dark-green">Daftar Akun</a></li>
                    @endguest
                </ul>
            </div>
        </div>

        <div class="border-t border-border-soft">
            <div class="mx-auto max-w-6xl px-4 py-5 text-center text-xs text-gray-400">
                © {{ date('Y') }} E-Cinema — Pemesanan tiket bioskop real-time.
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
