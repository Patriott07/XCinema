@extends('layouts.app')

@section('title', $movie->title)

@section('content')
    <div class="grid gap-8 lg:grid-cols-[280px_1fr]">
        <div class="mx-auto w-56 lg:w-full">
            <div class="relative aspect-[2/3] overflow-hidden rounded-3xl bg-dark-green shadow-lg shadow-dark-green/10">
                @if ($movie->poster_url)
                    <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="h-full w-full object-cover">
                @else
                    <div class="grid h-full w-full place-items-center p-8 text-center">
                        <span class="font-display text-6xl font-bold text-lime-accent">
                            {{ strtoupper(substr($movie->title, 0, 1)) }}
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-lime-accent px-3 py-1 text-xs font-bold text-dark-green">
                    {{ $movie->status === 'now_showing' ? 'Now Showing' : 'Segera Tayang' }}
                </span>
                <span class="rounded-full border border-border-soft bg-white px-3 py-1 text-xs font-semibold text-dark-green">
                    {{ $movie->rating ?? 'SU' }}
                </span>
                <span class="rounded-full border border-border-soft bg-white px-3 py-1 text-xs font-semibold text-dark-green">
                    {{ $movie->duration_minutes }} menit
                </span>
                <span class="rounded-full border border-border-soft bg-white px-3 py-1 text-xs font-semibold text-dark-green">
                    Rilis {{ $movie->release_date->format('d M Y') }}
                </span>
            </div>

            <h1 class="mt-4 font-display text-3xl font-bold text-dark-green sm:text-4xl">{{ $movie->title }}</h1>

            <div class="mt-4 max-w-2xl space-y-2">
                <h2 class="text-sm font-bold uppercase tracking-wide text-gray-soft">Sinopsis</h2>
                <p class="text-dark-green/80">{{ $movie->synopsis ?: 'Sinopsis belum tersedia untuk film ini.' }}</p>
            </div>

            <div class="mt-8">
                <h2 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-soft">Pilih Jadwal Tayang</h2>

                @if ($movie->showtimes->isEmpty())
                    <div class="rounded-3xl border border-dashed border-border-soft bg-white p-10 text-center">
                        <p class="text-gray-soft">Belum ada jadwal tayang untuk film ini.</p>
                    </div>
                @else
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($movie->showtimes as $showtime)
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-border-soft bg-white p-4">
                                <div>
                                    <p class="text-sm font-bold text-dark-green">{{ $showtime->studio->name }}</p>
                                    <p class="text-xs text-gray-soft">
                                        {{ $showtime->show_date->format('d M Y') }} · {{ \Carbon\Carbon::parse($showtime->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($showtime->end_time)->format('H:i') }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="font-display text-base font-bold text-dark-green">Rp {{ number_format($showtime->price, 0, ',', '.') }}</p>
                                    <a href="{{ route('showtimes.seats', $showtime) }}"
                                        class="mt-1 inline-flex items-center gap-1 rounded-full bg-dark-green px-4 py-1.5 text-xs font-semibold text-lime-accent transition hover:bg-[#0a4239]">
                                        Pilih Kursi <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection