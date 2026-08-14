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

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased bg-ink text-dark-green min-h-screen">
    <header class="sticky top-0 z-40 border-b border-border-soft/80 bg-white/80 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ url('/') }}" class="flex items-center gap-2">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-dark-green font-display text-lg font-bold text-lime-accent">E</span>
                <span class="font-display text-xl font-bold tracking-tight">E-Cinema</span>
            </a>

            <nav class="flex items-center gap-2">
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">Dashboard</a>
                    @endif
                    <a href="/" class="rounded-xl px-4 py-2 text-sm font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">Tiket Saya</a>
                    {{-- <a href="{{ route('my-tickets') }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">Tiket Saya</a> --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-xl bg-dark-green px-4 py-2 text-sm font-semibold text-lime-accent transition hover:opacity-90">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-xl bg-lime-accent px-4 py-2 text-sm font-bold text-dark-green transition hover:brightness-95">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto px-4 py-8 @yield('main_class', 'max-w-6xl')">
        @if(session('status'))
            <div class="mb-6 rounded-2xl border border-lime-accent bg-lime-accent/15 px-4 py-3 text-sm font-medium text-dark-green">
                {{ session('status') }}
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="border-t border-border-soft bg-white">
        <div class="mx-auto max-w-6xl px-4 py-8 text-center text-sm text-gray-soft">
            © {{ date('Y') }} E-Cinema — Pemesanan tiket bioskop real-time.
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
