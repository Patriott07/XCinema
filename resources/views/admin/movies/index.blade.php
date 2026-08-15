@extends('layouts.admin')

@section('title', 'Kelola Film')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3" data-aos="fade-up">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Movies Catalog</h1>
            <p class="mt-1 text-sm text-gray-soft">Manage currently showing and upcoming films</p>
        </div>
        <a href="{{ route('admin.movies.create') }}" class="rounded-full bg-dark-green px-5 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90 active:scale-95">
            + Add Movie
        </a>
    </div>

    <div class="mb-6 flex items-center gap-3" data-aos="fade-up" data-aos-delay="60">
        <form method="GET" action="{{ route('admin.movies.index') }}" class="relative flex-1 sm:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-soft" />
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari film..."
                class="w-full rounded-full border border-stone-200 bg-white py-2.5 pl-11 pr-4 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
        </form>
        @if (request('search'))
            <a href="{{ route('admin.movies.index') }}" class="text-sm font-semibold text-gray-soft hover:text-dark-green">Reset</a>
        @endif
    </div>

    <div class="overflow-hidden rounded-3xl bg-white shadow-sm" data-aos="fade-up" data-aos-delay="120">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border-soft text-left text-[11px] font-bold uppercase tracking-wide text-gray-soft">
                        <th class="px-6 py-4">Movie</th>
                        <th class="px-6 py-4">Studio / Format</th>
                        <th class="px-6 py-4">Ticket Price</th>
                        <th class="px-6 py-4">Available Seats / Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-soft/60">
                    @foreach ($movies as $movie)
                        <tr class="transition hover:bg-ink/60">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-16 w-11 shrink-0 overflow-hidden rounded-xl bg-dark-green">
                                        @if ($movie->poster_url)
                                            <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="h-full w-full object-cover">
                                        @else
                                            <div class="grid h-full w-full place-items-center font-display text-sm font-bold text-lime-accent">
                                                {{ strtoupper(substr($movie->title, 0, 1)) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-dark-green">{{ $movie->title }}</p>
                                        <p class="text-xs text-gray-soft">{{ $movie->duration_minutes }} min · {{ $movie->showtimes_count }} showtimes</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="rounded-full bg-ink px-2.5 py-1 text-xs font-bold text-dark-green">{{ $movie->projection_type ?: '2D' }}</span>
                            </td>
                            <td class="px-6 py-4 font-semibold text-dark-green">
                                Rp {{ number_format($movie->base_price ?? ($movie->showtimes->min('price') ?? 0), 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $available = $movie->upcomingShowtimes->sum(fn ($s) => ($s->studio?->capacity ?? 0) - $s->seats_sold);
                                @endphp
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase
                                        {{ $movie->status === 'now_showing' ? 'bg-[#9FE870]/25 text-[#062F28]' : 'bg-stone-100 text-gray-soft' }}">
                                        {{ $movie->status === 'now_showing' ? 'Now Showing' : 'Upcoming' }}
                                    </span>
                                    @if ($movie->upcomingShowtimes->isNotEmpty())
                                        <span class="text-xs text-gray-soft">{{ $available > 0 ? number_format($available, 0, ',', '.') : 0 }} available</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('movies.show', $movie->slug) }}" target="_blank" title="Lihat detail"
                                        class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-ink hover:text-dark-green">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    <a href="{{ route('admin.movies.edit', $movie) }}" title="Edit"
                                        class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-ink hover:text-dark-green">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.movies.destroy', $movie) }}" onsubmit="return confirm('Hapus film ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus"
                                            class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-red-50 hover:text-red-600 active:scale-95">
                                            <x-icon name="trash-2" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    @if ($movies->isEmpty())
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <p class="font-display font-semibold text-dark-green">Belum ada film</p>
                                <p class="mt-1 text-sm text-gray-soft">Klik "+ Add Movie" untuk menambahkan film pertama.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endsection