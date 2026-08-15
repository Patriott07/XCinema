@extends('layouts.app')

@section('title', $movie->title)

@section('content')
    <div class="grid gap-8 lg:grid-cols-[280px_1fr]"
        x-data="movieMedia(@js($movie->trailerEmbedUrl() ?? $movie->trailerVideoUrl()), @js($movie->galleries->pluck('image_url')->values()))">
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

            @if ($movie->hasTrailer())
                <div class="mt-8" data-aos="fade-up">
                    <button type="button" @click="trailerOpen = true"
                        class="group inline-flex items-center gap-3 rounded-full bg-dark-green px-6 py-3 text-sm font-bold text-lime-accent transition hover:bg-[#0a4239] active:scale-95">
                        <span class="grid h-9 w-9 place-items-center rounded-full bg-lime-accent text-dark-green transition group-hover:scale-110">
                            <x-icon name="play" class="ml-0.5 h-4 w-4 fill-current" />
                        </span>
                        Lihat Trailer
                    </button>
                </div>
            @endif

            @if ($movie->galleries->isNotEmpty())
                <div class="mt-8" data-aos="fade-up">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-sm font-bold uppercase tracking-wide text-gray-soft">Galeri Foto</h2>
                        <span class="text-xs font-semibold text-gray-soft">
                            <span x-text="galleryImages.length"></span> foto · geser untuk lihat lainnya
                        </span>
                    </div>

                    <div class="no-scrollbar -mx-1 flex gap-3 overflow-x-auto px-1 pb-2 snap-x">
                        <template x-for="(image, index) in galleryImages" :key="index">
                            <button type="button" @click="openAlbum(index)"
                                class="group relative aspect-[4/3] w-56 shrink-0 snap-start overflow-hidden rounded-2xl border border-border-soft bg-white transition duration-200 hover:-translate-y-1 hover:shadow-md active:scale-[0.98]">
                                <img :src="image" :alt="'Galeri {{ $movie->title }} ' + (index + 1)"
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                    loading="lazy">
                                <span class="absolute inset-0 grid place-items-center bg-black/0 transition group-hover:bg-black/20">
                                    <x-icon name="zoom-in" class="h-6 w-6 text-white opacity-0 transition group-hover:opacity-100" />
                                </span>
                            </button>
                        </template>
                    </div>
                </div>
            @endif

            @if ($movie->galleries->isNotEmpty())
                <template x-teleport="body">
                    <div x-show="albumOpen" x-cloak x-transition.opacity
                        class="fixed inset-0 z-[90] flex items-center justify-center bg-black/85 p-4"
                        @keydown.escape.window="albumOpen = false"
                        @keydown.arrow-right.window="next()"
                        @keydown.arrow-left.window="prev()">
                        <button type="button" @click="albumOpen = false"
                            class="absolute right-5 top-5 z-10 grid h-11 w-11 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/25 active:scale-95">
                            <x-icon name="x" class="h-5 w-5" />
                        </button>

                        <button type="button" @click="prev()" :disabled="albumIndex === 0"
                            class="absolute left-3 z-10 grid h-12 w-12 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/25 active:scale-95 disabled:opacity-30 sm:left-6">
                            <x-icon name="chevron-left" class="h-6 w-6" />
                        </button>

                        <figure x-show="albumOpen" x-transition class="flex max-h-full flex-col items-center">
                            <img :src="galleryImages[albumIndex]" alt="Galeri {{ $movie->title }}"
                                class="max-h-[78vh] max-w-full rounded-2xl object-contain shadow-2xl">
                            <figcaption class="mt-4 text-sm font-semibold text-white/80">
                                <span x-text="albumIndex + 1"></span> / <span x-text="galleryImages.length"></span>
                            </figcaption>
                        </figure>

                        <button type="button" @click="next()" :disabled="albumIndex === galleryImages.length - 1"
                            class="absolute right-3 z-10 grid h-12 w-12 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/25 active:scale-95 disabled:opacity-30 sm:right-6">
                            <x-icon name="chevron-right" class="h-6 w-6" />
                        </button>
                    </div>
                </template>
            @endif

            @if ($movie->hasTrailer())
                <template x-teleport="body">
                    <div x-show="trailerOpen" x-cloak x-transition.opacity
                        class="fixed inset-0 z-[80] flex items-center justify-center bg-black/85 p-4 sm:p-8"
                        @keydown.escape.window="trailerOpen = false">
                        <button type="button" @click="trailerOpen = false"
                            class="absolute right-5 top-5 z-10 grid h-11 w-11 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/25 active:scale-95">
                            <x-icon name="x" class="h-5 w-5" />
                        </button>
                        <div x-show="trailerOpen" x-transition class="w-full max-w-4xl overflow-hidden rounded-3xl bg-black shadow-2xl">
                            <div class="aspect-video w-full">
                                @if ($movie->trailerEmbedUrl())
                                    <iframe :src="trailerSrc" title="{{ $movie->title }} — Trailer"
                                        class="h-full w-full"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen></iframe>
                                @else
                                    <video :src="trailerSrc" controls autoplay preload="none"
                                        class="h-full w-full bg-black" poster="{{ $movie->poster_url }}"></video>
                                @endif
                            </div>
                        </div>
                    </div>
                </template>
            @endif

            <div class="mt-8">
                <h2 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-soft">Pilih Jadwal Tayang</h2>

                @if ($showtimes->isEmpty())
                    <div class="rounded-3xl border border-dashed border-border-soft bg-white p-10 text-center">
                        <p class="text-gray-soft">Belum ada jadwal tayang untuk film ini dalam 7 hari ke depan.</p>
                    </div>
                @else
                    <div
                        x-data="dayFilter(@js($week), @js($showtimes->map(fn ($s) => [
                            'date' => $s->show_date->format('Y-m-d'),
                            'studio' => $s->studio->name,
                            'dateText' => $s->show_date->format('d M Y'),
                            'timeRange' => \Carbon\Carbon::parse($s->start_time)->format('H:i') . ' - ' . \Carbon\Carbon::parse($s->end_time)->format('H:i'),
                            'price' => $s->price,
                            'url' => route('showtimes.seats', $s),
                        ])->values()))"
                    >
                        <div class="mb-4 flex gap-2 overflow-x-auto pb-2 sm:grid sm:grid-cols-7 sm:overflow-visible">
                            <template x-for="day in days" :key="day.date">
                                <button
                                    type="button"
                                    @click="selected = day.date"
                                    class="group flex min-w-[64px] flex-1 flex-col items-center rounded-2xl border px-2 py-4 transition"
                                    :class="selected === day.date
                                        ? 'border-dark-green bg-dark-green text-white'
                                        : 'border-border-soft bg-white text-dark-green hover:border-dark-green/30'"
                                >
                                    <span class="text-[9px] font-bold uppercase tracking-wide"
                                        :class="selected === day.date ? 'text-lime-accent' : 'text-gray-soft'"
                                        x-text="day.day"></span>
                                    <span class="mt-0.5 text-sm font-bold" x-text="day.date_label"></span>
                                    <span class="mt-0.5 text-[10px] font-medium"
                                        :class="selected === day.date ? 'text-white/70' : 'text-gray-soft'"
                                        x-text="day.count + ' tayang'"></span>
                                </button>
                            </template>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <template x-for="showtime in filtered" :key="showtime.date + showtime.studio + showtime.timeRange">
                                <div class="flex items-center justify-between gap-3 rounded-2xl border border-border-soft bg-white p-4">
                                    <div>
                                        <p class="text-sm font-bold text-dark-green" x-text="showtime.studio"></p>
                                        <p class="text-xs text-gray-soft" x-text="showtime.dateText + ' · ' + showtime.timeRange"></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-display text-base font-bold text-dark-green" x-text="'Rp ' + formatRupiah(showtime.price)"></p>
                                        <a :href="showtime.url"
                                            class="mt-1 inline-flex items-center gap-1 rounded-full bg-dark-green px-4 py-1.5 text-xs font-semibold text-lime-accent transition hover:bg-[#0a4239]">
                                            Pilih Kursi <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                        </a>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <p x-show="filtered.length === 0" class="mt-4 rounded-2xl border border-dashed border-border-soft bg-white p-6 text-center text-sm text-gray-soft">
                            Tidak ada jadwal pada hari ini. Silakan pilih hari lain.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function movieMedia(baseTrailer, images) {
        return {
            baseTrailer,
            galleryImages: images || [],
            trailerOpen: false,
            albumOpen: false,
            albumIndex: 0,

            get trailerSrc() {
                if (!this.trailerOpen || !this.baseTrailer) return '';
                const sep = this.baseTrailer.includes('?') ? '&' : '?';
                return this.baseTrailer + sep + 'autoplay=1';
            },

            openAlbum(index) {
                this.albumIndex = index;
                this.albumOpen = true;
            },
            next() {
                if (this.albumIndex < this.galleryImages.length - 1) this.albumIndex++;
            },
            prev() {
                if (this.albumIndex > 0) this.albumIndex--;
            },
        };
    }

    function dayFilter(days, showtimes) {
        const dateKey = (date) => {
            const [y, m, d] = date.split('-');
            return `${y}-${m}-${d}`;
        };

        return {
            days,
            showtimes,
            selected: days.find((d) => d.active)?.date ?? days[0]?.date,
            get filtered() {
                return this.showtimes.filter((s) => dateKey(s.date) === this.selected);
            },
            formatRupiah(value) {
                return new Intl.NumberFormat('id-ID').format(value);
            },
        };
    }
</script>
@endpush