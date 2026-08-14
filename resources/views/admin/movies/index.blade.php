@extends('layouts.admin')

@section('title', 'Kelola Film')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Movies Catalog</h1>
            <p class="mt-1 text-sm text-gray-soft">Manage currently showing and upcoming films</p>
        </div>
        <button type="button" @click="resetForCreate()"
            class="rounded-full bg-dark-green px-5 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
            + Add Movie
        </button>
    </div>

    <div class="mb-6 flex items-center gap-3">
        <form method="GET" action="{{ route('admin.movies.index') }}" class="relative flex-1 sm:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-soft" />
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari film..."
                class="w-full rounded-full border border-stone-200 bg-white py-2.5 pl-11 pr-4 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
        </form>
        @if (request('search'))
            <a href="{{ route('admin.movies.index') }}" class="text-sm font-semibold text-gray-soft hover:text-dark-green">Reset</a>
        @endif
    </div>

    <div class="overflow-hidden rounded-3xl bg-white shadow-sm" x-data="movieModal(@js($openModal), @js($editingMovie))">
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
                                    <button type="button" @click="editMovie(@js($movie->load('galleries')->only(['id','title','slug','synopsis','poster_url','trailer_url','projection_type','base_price','duration_minutes','rating','status','release_date','galleries'])))"
                                        title="Edit" class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-ink hover:text-dark-green">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </button>
                                    <form method="POST" action="{{ route('admin.movies.destroy', $movie) }}" onsubmit="return confirm('Hapus film ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus"
                                            class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-red-50 hover:text-red-600">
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

        {{-- ======= Add / Edit Movie Modal ======= --}}
        <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-4 backdrop-blur-sm sm:items-center">
            <div x-show="open" x-transition @click.outside="open = false" @keydown.escape.window="open = false"
                class="my-8 w-full max-w-lg rounded-3xl bg-white p-8 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-xl font-bold text-dark-green" x-text="editing ? 'Edit Movie' : 'Add New Movie'"></h2>
                    <button type="button" @click="open = false" class="grid h-9 w-9 place-items-center rounded-full bg-ink text-gray-soft transition hover:text-dark-green">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="POST" enctype="multipart/form-data" :action="editing ? '/admin/movies/' + editing : '{{ route('admin.movies.store') }}'" class="mt-6 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" :value="editing ? 'PUT' : 'POST'">

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Movie Title</label>
                            <input type="text" name="title" required x-model="form.title" @input="if (!form.slug) form.slug = slugify($event.target.value)"
                                class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Slug</label>
                            <div class="flex gap-2">
                                <input type="text" name="slug" x-model="form.slug"
                                    class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                                <button type="button" @click="form.slug = slugify(form.title)"
                                    class="shrink-0 rounded-2xl border border-border-soft px-4 text-xs font-semibold text-gray-soft transition hover:bg-ink hover:text-dark-green">
                                    Auto
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Age Rating</label>
                            <select name="rating" x-model="form.rating" class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent">
                                <option value="SU">SU</option>
                                <option value="13+">13+</option>
                                <option value="17+">17+</option>
                                <option value="21+">21+</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Duration (Minutes)</label>
                            <input type="number" name="duration_minutes" required min="1" x-model="form.duration_minutes"
                                class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Base Ticket Price (Rp)</label>
                            <input type="number" name="base_price" min="1000" step="1000" x-model="form.base_price"
                                class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Projection Type</label>
                            <select name="projection_type" x-model="form.projection_type" class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent">
                                <option value="2D">2D</option>
                                <option value="3D">3D</option>
                                <option value="IMAX">IMAX</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Status</label>
                            <select name="status" x-model="form.status" class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent">
                                <option value="now_showing">Now Showing</option>
                                <option value="upcoming">Upcoming</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Release Date</label>
                            <input type="date" name="release_date" required x-model="form.release_date"
                                class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Synopsis</label>
                            <textarea name="synopsis" rows="3" x-model="form.synopsis"
                                class="w-full resize-none rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20"></textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Poster Image</label>
                            <div class="flex items-center gap-3">
                                <div x-show="form.poster_preview" class="h-20 w-14 shrink-0 overflow-hidden rounded-xl bg-ink">
                                    <img :src="form.poster_preview" class="h-full w-full object-cover" x-cloak>
                                </div>
                                <div class="w-full">
                                    <input type="file" name="poster" accept="image/*" @change="previewFile($event, 'poster_preview')"
                                        class="w-full rounded-2xl border border-dashed border-stone-300 px-4 py-3 text-sm text-gray-soft file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-dark-green" />
                                    <input type="url" name="poster_url" placeholder="...atau tempel URL poster (https://)"
                                        x-model="form.poster_url" class="mt-2 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                                </div>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Video Trailer (YouTube URL)</label>
                            <input type="url" name="trailer_url" placeholder="https://www.youtube.com/watch?v=..." x-model="form.trailer_url"
                                class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                            <p class="mt-1 text-[11px] text-gray-soft">Mendukung link youtube.com, youtu.be, atau URL embed.</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Gallery Images</label>
                            <input type="file" name="gallery_images[]" accept="image/*" multiple
                                class="w-full rounded-2xl border border-dashed border-stone-300 px-4 py-3 text-sm text-gray-soft file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-dark-green" />

                            <div x-show="existingGalleries.length" x-cloak class="mt-3 grid grid-cols-3 gap-2">
                                <template x-for="gallery in existingGalleries" :key="gallery.id">
                                    <div class="group relative aspect-[4/3] overflow-hidden rounded-xl border border-border-soft">
                                        <img :src="gallery.image_url" :class="removeGallery.includes(gallery.id) ? 'opacity-30 grayscale' : ''" class="h-full w-full object-cover">
                                        <button type="button" @click="toggleRemove(gallery.id)"
                                            class="absolute inset-0 grid place-items-center bg-black/50 opacity-0 transition group-hover:opacity-100">
                                            <span x-text="removeGallery.includes(gallery.id) ? 'Urungkan' : 'Hapus'" class="rounded-full bg-white px-3 py-1 text-[11px] font-bold text-dark-green"></span>
                                        </button>
                                        <input type="hidden" name="remove_gallery[]" :value="gallery.id" x-show="removeGallery.includes(gallery.id)">
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" @click="open = false" class="rounded-full border border-stone-200 px-5 py-2.5 text-sm font-semibold text-gray-soft transition hover:bg-ink">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-full bg-dark-green px-6 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
                            Save Movie
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function movieModal(openModal, editingMovie) {
        const emptyForm = () => ({
            title: '',
            slug: '',
            rating: 'SU',
            duration_minutes: 120,
            base_price: '',
            projection_type: '2D',
            status: 'now_showing',
            release_date: '',
            synopsis: '',
            poster_url: '',
            trailer_url: '',
            poster_preview: '',
        });

        const toForm = (m) => ({
            title: m.title ?? '',
            slug: m.slug ?? '',
            rating: m.rating ?? 'SU',
            duration_minutes: m.duration_minutes ?? 120,
            base_price: m.base_price ?? '',
            projection_type: m.projection_type ?? '2D',
            status: m.status ?? 'now_showing',
            release_date: m.release_date ? m.release_date.split('T')[0] : '',
            synopsis: m.synopsis ?? '',
            poster_url: m.poster_url ?? '',
            trailer_url: m.trailer_url ?? '',
            poster_preview: m.poster_url ?? '',
        });

        return {
            open: openModal === 'create' || openModal === 'edit',
            editing: editingMovie ? editingMovie.id : null,
            form: emptyForm(),
            existingGalleries: editingMovie ? editingMovie.galleries : [],
            removeGallery: [],

            resetForCreate() {
                this.editing = null;
                this.form = emptyForm();
                this.existingGalleries = [];
                this.removeGallery = [];
                this.open = true;
            },

            editMovie(movie) {
                this.editing = movie.id;
                this.form = toForm(movie);
                this.existingGalleries = movie.galleries ?? [];
                this.removeGallery = [];
                this.open = true;
            },

            toggleRemove(id) {
                const idx = this.removeGallery.indexOf(id);
                idx === -1 ? this.removeGallery.push(id) : this.removeGallery.splice(idx, 1);
            },

            previewFile(event, key) {
                const file = event.target.files[0];
                if (file) {
                    this.form[key] = URL.createObjectURL(file);
                }
            },

            slugify(value) {
                return value.toLowerCase().trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-')
                    .replace(/^-|-$/g, '');
            },
        };
    }
</script>
@endpush