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

            @if ($movie->hasTrailer())
                <div class="mt-8" data-aos="fade-up">
                    <h2 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-soft">Trailer</h2>
                    <div class="overflow-hidden rounded-3xl border border-border-soft bg-white shadow-sm">
                        <div class="aspect-video w-full">
                            @if ($movie->trailerEmbedUrl())
                                <iframe
                                    src="{{ $movie->trailerEmbedUrl() }}"
                                    title="{{ $movie->title }} — Trailer"
                                    class="h-full w-full"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen
                                ></iframe>
                            @else
                                <video src="{{ $movie->trailerVideoUrl() }}" controls preload="metadata"
                                    class="h-full w-full bg-black" poster="{{ $movie->poster_url }}">
                                    Browser Anda tidak mendukung pemutar video.
                                </video>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if ($movie->galleries->isNotEmpty())
                <div class="mt-8" data-aos="fade-up">
                    <h2 class="mb-4 text-sm font-bold uppercase tracking-wide text-gray-soft">Galeri Foto</h2>
                    <div x-data="{ lightbox: null }">
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($movie->galleries as $gallery)
                                <button type="button" @click="lightbox = '{{ $gallery->image_url }}'"
                                    class="group aspect-[4/3] overflow-hidden rounded-2xl border border-border-soft bg-white">
                                    <img src="{{ $gallery->image_url }}" alt="{{ $gallery->caption ?: $movie->title }}"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                        loading="lazy">
                                </button>
                            @endforeach
                        </div>

                        <template x-teleport="body">
                            <div x-show="lightbox" x-transition.opacity x-cloak
                                class="fixed inset-0 z-[70] flex items-center justify-center bg-black/80 p-6"
                                @keydown.escape.window="lightbox = null">
                                <button type="button" @click="lightbox = null"
                                    class="absolute right-5 top-5 grid h-10 w-10 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20">
                                    <x-icon name="x" class="h-5 w-5" />
                                </button>
                                <figure x-show="lightbox" x-transition class="max-h-full">
                                    <img :src="lightbox" alt="Galeri {{ $movie->title }}" class="max-h-[80vh] rounded-2xl object-contain">
                                </figure>
                            </div>
                        </template>
                    </div>
                </div>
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