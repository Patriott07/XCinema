<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title') — E-Cinema</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased bg-ink text-dark-green min-h-screen">
    <div class="grid min-h-screen lg:grid-cols-2">
        <main class="flex flex-col justify-center px-6 py-10 sm:px-12 lg:px-16 xl:px-24">
            @yield('content')
        </main>

        <x-auth-showcase :featured-movies="$featuredMovies ?? collect()" />
    </div>

    @stack('scripts')
</body>
</html>