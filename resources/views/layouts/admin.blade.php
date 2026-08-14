<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin') — E-Cinema</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-ink font-sans text-dark-green antialiased">
    @php
        $nav = [
            ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
            ['route' => 'admin.movies.index', 'label' => 'Film', 'icon' => 'clapperboard'],
            ['route' => 'admin.showtimes.index', 'label' => 'Jadwal Tayang', 'icon' => 'calendar'],
            ['route' => 'admin.snacks.index', 'label' => 'Menu Snack', 'icon' => 'popcorn'],
            ['route' => 'admin.bookings.index', 'label' => 'Pemesanan', 'icon' => 'ticket'],
            ['route' => 'admin.users.index', 'label' => 'Pengguna', 'icon' => 'users'],
        ];
        $isActive = fn (string $route) => request()->routeIs($route.'*');
    @endphp

    <div class="flex min-h-screen">
        <aside class="sticky top-0 hidden h-screen w-64 shrink-0 flex-col bg-dark-green lg:flex">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-5 py-5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-lime-accent font-display text-lg font-bold text-dark-green">E</span>
                <span class="font-display text-lg font-bold tracking-tight text-white">E-Cinema <span class="text-lime-accent">Admin</span></span>
            </a>

            <nav class="flex-1 space-y-1 px-3 py-2">
                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $isActive($item['route']) ? 'bg-lime-accent text-dark-green' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">
                        <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-white/10 p-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-white/70 transition hover:bg-white/10 hover:text-white">
                    <x-icon name="external-link" class="h-4 w-4" />
                    Lihat Situs
                </a>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-border-soft bg-white/80 backdrop-blur-md">
                <div class="flex items-center justify-between gap-4 px-4 py-3 lg:px-8">
                    <div class="min-w-0">
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 lg:hidden">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-dark-green font-display text-sm font-bold text-lime-accent">E</span>
                        </a>
                        <p class="hidden truncate text-sm text-gray-500 lg:block">
                            @yield('breadcrumb', 'Kelola bioskop Anda di sini.')
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="hidden items-center gap-2 rounded-xl border border-border-soft bg-white px-3 py-1.5 sm:flex">
                            <span class="grid h-6 w-6 place-items-center rounded-full bg-lime-accent text-[10px] font-bold text-dark-green">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="text-sm font-semibold text-dark-green">{{ auth()->user()->name }}</span>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-xl border border-border-soft px-4 py-2 text-sm font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>

                <nav class="flex gap-1 overflow-x-auto border-t border-border-soft/60 px-3 py-2 lg:hidden">
                    @foreach ($nav as $item)
                        <a href="{{ route($item['route']) }}"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-sm font-semibold {{ $isActive($item['route']) ? 'bg-dark-green text-lime-accent' : 'text-dark-green/70' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if(session('status'))
                    <div class="mb-6 rounded-2xl border border-lime-accent bg-lime-accent/15 px-4 py-3 text-sm font-medium text-dark-green">
                        {{ session('status') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-600">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
