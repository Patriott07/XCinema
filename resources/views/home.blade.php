@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <section class="overflow-hidden rounded-3xl bg-dark-green">
        <div class="grid gap-8 p-8 sm:p-12 lg:grid-cols-[1.4fr_1fr] lg:items-center">
            <div class="flex flex-col gap-4">
                <span class="w-fit rounded-full bg-lime-accent px-3 py-1 text-xs font-bold text-dark-green">Now Showing</span>
                <h1 class="font-display text-4xl font-bold leading-tight text-white sm:text-5xl">
                    Pengalaman Nonton <span class="text-lime-accent">Real-Time</span> di Genggamanmu.
                </h1>
                <p class="max-w-lg text-white/80">
                    Pilih kursi favoritmu, bayar online, dan terima tiket digital langsung ke email — tanpa antre.
                </p>
                @auth
                    <a href="#now-showing" class="w-fit rounded-full bg-lime-accent px-6 py-3 font-semibold text-dark-green transition hover:brightness-95">
                        Pilih Film Sekarang
                    </a>
                @else
                    <a href="{{ route('register') }}" class="w-fit rounded-full bg-lime-accent px-6 py-3 font-semibold text-dark-green transition hover:brightness-95">
                        Daftar & Mulai Nonton
                    </a>
                @endauth
            </div>

            <div class="hidden justify-end lg:flex">
                <div class="rounded-3xl bg-white/5 p-6 ring-1 ring-white/10">
                    <div class="mb-3 flex items-center gap-2 text-sm font-semibold text-lime-accent">
                        <x-icon name="clapperboard" class="h-4 w-4" />
                        Featured
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        @foreach ($nowShowing->take(6) as $movie)
                            <a href="{{ route('movies.show', $movie->slug) }}" class="block">
                                <div class="aspect-[2/3] overflow-hidden rounded-xl bg-white/10">
                                    @if ($movie->poster_url)
                                        <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="grid h-full w-full place-items-center font-display text-xl font-bold text-lime-accent">
                                            {{ strtoupper(substr($movie->title, 0, 1)) }}
                                        </div>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="now-showing" class="mt-12 scroll-mt-24">
        <div class="mb-6 flex items-end justify-between">
            <div>
                <h2 class="font-display text-2xl font-bold text-dark-green sm:text-3xl">Now Showing</h2>
                <p class="mt-1 text-sm text-gray-soft">Film yang sedang tayang di bioskop kami.</p>
            </div>
        </div>

        @if ($nowShowing->isEmpty())
            <div class="rounded-3xl border border-dashed border-border-soft bg-white p-12 text-center">
                <p class="text-gray-soft">Belum ada film yang tayang. Silakan cek kembali nanti.</p>
            </div>
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-4">
                @foreach ($nowShowing as $movie)
                    <x-movie-card :movie="$movie" />
                @endforeach
            </div>
        @endif
    </section>

    @if ($upcoming->isNotEmpty())
        <section class="mt-12">
            <div class="mb-6">
                <h2 class="font-display text-2xl font-bold text-dark-green sm:text-3xl">Upcoming</h2>
                <p class="mt-1 text-sm text-gray-soft">Segera hadir di layar lebar.</p>
            </div>

            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-4">
                @foreach ($upcoming as $movie)
                    <x-movie-card :movie="$movie" />
                @endforeach
            </div>
        </section>
    @endif
@endsection