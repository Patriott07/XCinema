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

    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-ink font-sans text-dark-green antialiased">

    @php
    $pendingCount = \App\Models\Booking::where('status', \App\Models\Booking::STATUS_PENDING)->count();
@endphp

    <div x-data="{ sidebarOpen: false }" class="flex min-h-screen gap-4 p-4 lg:p-5">

        <aside class="sticky top-4 hidden h-fit w-[270px] shrink-0 self-start lg:block">
            <x-admin-sidebar />
        </aside>

        <div x-cloak x-show="sidebarOpen" x-transition.opacity
            class="fixed inset-0 z-50 bg-black/40 backdrop-blur-sm lg:hidden" @click="sidebarOpen = false"></div>
        <aside x-cloak x-show="sidebarOpen" x-transition
            class="fixed inset-y-0 left-0 z-50 w-[290px] overflow-y-auto bg-white p-3 lg:hidden" @click.outside="sidebarOpen = false">
            <x-admin-sidebar />
        </aside>

        <div class="flex min-w-0 flex-1 flex-col gap-4">
            <x-admin-topbar :pending-count="$pendingCount" />

            <main class="mx-auto w-full max-w-7xl flex-1">
                @if (session('status'))
                    <div class="mb-4 rounded-2xl border border-lime-accent bg-lime-accent/15 px-4 py-3 text-sm font-medium text-dark-green">
                        {{ session('status') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-600">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>

            <footer class="px-2 pb-2 text-center text-xs text-gray-soft">
                E-Cinema Admin Console · {{ now()->format('Y') }}
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>