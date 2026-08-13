<aside
    class="relative hidden overflow-hidden bg-dark-green text-white lg:flex lg:flex-col lg:justify-between lg:p-10 xl:p-14"
    x-data="showcaseCarousel(@js($featuredMovies->map(fn ($m) => [
        'title' => $m->title,
        'meta' => $m->duration_minutes . ' min',
        'rating' => $m->rating ?? 'SU',
        'poster' => $m->poster_url ?: 'https://picsum.photos/seed/' . urlencode($m->title) . '/400/600',
    ])->values()))"
    x-init="start()"
>
    <div class="absolute inset-0 opacity-[0.06]" style="background-image: radial-gradient(#9FE870 1px, transparent 1px); background-size: 24px 24px;"></div>

    <div class="relative flex items-center justify-between">
        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-xs font-semibold tracking-wide backdrop-blur">
            <x-icon name="clapperboard" class="h-4 w-4 text-lime-accent" />
            Premiere Cinema Experience
        </span>
        <span class="text-xs font-medium text-white/50">{{ date('Y') }}</span>
    </div>

    <div class="relative mt-16 space-y-6">
        <div class="inline-flex items-center gap-2 rounded-full bg-lime-accent px-4 py-1.5 text-xs font-bold text-dark-green">
            <x-icon name="trophy" class="h-4 w-4" />
            100,000+ Happy Moviegoers
        </div>

        <h2 class="font-display text-4xl font-bold leading-tight xl:text-5xl">
            Experience blockbuster movies in
            <span class="text-lime-accent">IMAX</span> &amp; The Premiere.
        </h2>

        <p class="max-w-md text-white/70">
            Pilih kursi, bayar online, dan terima tiket digital langsung ke emailmu dalam hitungan detik.
        </p>
    </div>

    <div class="relative mt-14">
        <div class="mb-3 flex items-center justify-between">
            <p class="text-sm font-semibold text-white/80">Featured this week</p>
            <div class="flex gap-2">
                <button type="button" @click="prev()" aria-label="Poster sebelumnya"
                    class="grid h-8 w-8 place-items-center rounded-full border border-white/20 text-white/70 transition hover:border-lime-accent hover:text-lime-accent">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                </button>
                <button type="button" @click="next()" aria-label="Poster berikutnya"
                    class="grid h-8 w-8 place-items-center rounded-full border border-white/20 text-white/70 transition hover:border-lime-accent hover:text-lime-accent">
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </button>
            </div>
        </div>

        <div class="flex gap-4 overflow-hidden" x-show="true">
            <template x-for="(film, i) in films" :key="film.title">
                <div
                    class="w-36 shrink-0 snap-start rounded-2xl bg-white/5 p-3 ring-1 ring-white/10 transition duration-500"
                    :class="{ 'ring-2 ring-lime-accent scale-[1.02]': i === active }"
                >
                    <div class="relative aspect-[2/3] w-full overflow-hidden rounded-xl bg-dark-green">
                        <img :src="film.poster" :alt="film.title" class="h-full w-full object-cover">
                        <span class="absolute right-2 top-2 rounded-full bg-dark-green/90 px-2 py-0.5 text-[10px] font-bold text-lime-accent"
                            x-text="film.rating"></span>
                    </div>
                    <p class="mt-2 truncate text-sm font-semibold" x-text="film.title"></p>
                    <p class="text-xs text-white/50" x-text="film.meta"></p>
                </div>
            </template>
        </div>
    </div>
</aside>

@push('scripts')
<script>
    function showcaseCarousel(films) {
        return {
            films,
            active: 0,
            timer: null,
            start() {
                this.timer = setInterval(() => this.next(), 4000);
            },
            next() {
                this.active = (this.active + 1) % this.films.length;
            },
            prev() {
                this.active = (this.active - 1 + this.films.length) % this.films.length;
            },
            destroyed() {
                clearInterval(this.timer);
            },
        };
    }
</script>
@endpush