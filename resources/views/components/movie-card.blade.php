@props([
    'movie' => null,
])

<article class="group flex flex-col overflow-hidden rounded-3xl border border-border-soft bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg hover:shadow-dark-green/5 active:scale-[0.98]" data-aos="fade-up">
    <a href="{{ route('movies.show', $movie->slug) }}" class="block">
        <div class="relative aspect-[2/3] overflow-hidden bg-dark-green">
            @if ($movie->poster_url)
                <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @else
                <div class="grid h-full w-full place-items-center p-6">
                    <span class="grid h-16 w-16 place-items-center rounded-2xl bg-white/10 font-display text-2xl font-bold text-lime-accent">
                        {{ strtoupper(substr($movie->title, 0, 1)) }}
                    </span>
                </div>
            @endif

            <span class="absolute right-3 top-3 rounded-full bg-dark-green/90 px-2.5 py-1 text-xs font-bold text-lime-accent backdrop-blur">
                {{ $movie->rating ?? 'SU' }}
            </span>

            @if ($movie->status === 'upcoming')
                <span class="absolute left-3 top-3 rounded-full bg-lime-accent px-2.5 py-1 text-xs font-bold text-dark-green">
                    Segera Tayang
                </span>
            @endif
        </div>

        <div class="flex flex-1 flex-col gap-1 p-4">
            <h3 class="font-display text-lg font-bold text-dark-green transition group-hover:text-[#0a4239]">
                {{ $movie->title }}
            </h3>
            <p class="text-xs text-gray-soft">
                {{ $movie->duration_minutes }} menit
            </p>
            <p class="mt-2 line-clamp-2 text-sm text-gray-soft">
                {{ $movie->synopsis }}
            </p>
        </div>
    </a>
</article>
