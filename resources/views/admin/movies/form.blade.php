@extends('layouts.admin')

@section('title', $movie ? 'Edit Film — '.$movie->title : 'Tambah Film')

@section('content')
    <div class="mx-auto max-w-3xl" data-aos="fade-up">
        <div class="mb-6 flex items-center gap-2 text-sm text-gray-soft">
            <a href="{{ route('admin.movies.index') }}" class="flex items-center gap-1.5 transition hover:text-dark-green">
                <x-icon name="chevron-left" class="h-4 w-4" />
                Kembali ke Movies
            </a>
        </div>

        <div class="rounded-3xl bg-white p-6 shadow-sm sm:p-8">
            <h1 class="font-display text-xl font-bold text-dark-green">{{ $movie ? 'Edit Movie' : 'Add New Movie' }}</h1>
            <p class="mt-1 text-sm text-gray-soft">{{ $movie ? 'Perbarui detail film '.$movie->title : 'Tambahkan film baru ke katalog.' }}</p>

            <form method="POST" action="{{ $movie ? route('admin.movies.update', $movie) : route('admin.movies.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf
                @if ($movie)
                    @method('PUT')
                @endif

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Movie Title *</label>
                        <input type="text" name="title" required value="{{ old('title', $movie?->title ?? '') }}"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('title')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Age Rating</label>
                        <select name="rating" class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent">
                            @foreach (['SU', '13+', '17+', '21+'] as $opt)
                                <option value="{{ $opt }}" @selected(old('rating', $movie?->rating ?? 'SU') === $opt)>{{ $opt }}</option>
                            @endforeach
                        </select>
                        @error('rating')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Duration (Minutes) *</label>
                        <input type="number" name="duration_minutes" required min="1" value="{{ old('duration_minutes', $movie?->duration_minutes ?? '') }}"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('duration_minutes')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Base Ticket Price (Rp)</label>
                        <input type="number" name="base_price" min="1000" step="1000" value="{{ old('base_price', $movie?->base_price ?? '') }}"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('base_price')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Projection Type</label>
                        <select name="projection_type" class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent">
                            @foreach (['2D', '3D', 'IMAX'] as $opt)
                                <option value="{{ $opt }}" @selected(old('projection_type', $movie?->projection_type ?? '2D') === $opt)>{{ $opt }}</option>
                            @endforeach
                        </select>
                        @error('projection_type')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Status</label>
                        <select name="status" class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent">
                            <option value="now_showing" @selected(old('status', $movie?->status ?? 'now_showing') === 'now_showing')>Now Showing</option>
                            <option value="upcoming" @selected(old('status', $movie?->status ?? 'now_showing') === 'upcoming')>Upcoming</option>
                        </select>
                        @error('status')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Release Date *</label>
                        <input type="date" name="release_date" required value="{{ old('release_date', $movie?->release_date?->format('Y-m-d') ?? '') }}"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('release_date')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Synopsis</label>
                        <textarea name="synopsis" rows="4" class="w-full resize-none rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20">{{ old('synopsis', $movie?->synopsis ?? '') }}</textarea>
                        @error('synopsis')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Poster Image</label>
                        <div class="flex items-start gap-4">
                            @if ($movie?->poster_url)
                                <img src="{{ $movie->poster_url }}" alt="Poster" class="h-32 w-24 shrink-0 rounded-xl border border-border-soft object-cover">
                            @endif
                            <div class="w-full">
                                <input type="file" name="poster" accept="image/*"
                                    class="w-full rounded-2xl border border-dashed border-stone-300 px-4 py-3 text-sm text-gray-soft file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-dark-green" />
                                <input type="url" name="poster_url" placeholder="...atau tempel URL poster (https://)" value="{{ old('poster_url', $movie?->poster_url ?? '') }}"
                                    class="mt-2 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                            </div>
                        </div>
                        @error('poster')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                        @error('poster_url')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Video Trailer</label>
                        <p class="mb-2 text-[11px] text-gray-soft">Pilih salah satu: tempel link YouTube, atau upload file video (mp4/webm/ogg, maks 20 MB).</p>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <input type="url" name="trailer_url" placeholder="Link YouTube (https://youtube.com/watch?v=...)"
                                    value="{{ old('trailer_url', $movie?->trailer_url ?? '') }}"
                                    class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                                @error('trailer_url')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <input type="file" name="trailer_file" accept="video/*"
                                    class="w-full rounded-2xl border border-dashed border-stone-300 px-4 py-2.5 text-sm text-gray-soft file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-dark-green" />
                                @error('trailer_file')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        @if ($movie?->trailer_file)
                            <div class="mt-3 flex items-center justify-between rounded-2xl bg-ink px-4 py-3">
                                <span class="flex items-center gap-2 text-sm font-semibold text-dark-green">
                                    <x-icon name="video" class="h-4 w-4" />
                                    {{ basename($movie->trailer_file) }}
                                </span>
                                <label class="flex items-center gap-2 text-xs font-semibold text-red-500">
                                    <input type="checkbox" name="remove_trailer" value="1" class="h-4 w-4 accent-red-500">
                                    Hapus file
                                </label>
                            </div>
                        @endif
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Gallery Images</label>
                        <input type="file" name="gallery_images[]" accept="image/*" multiple
                            class="w-full rounded-2xl border border-dashed border-stone-300 px-4 py-3 text-sm text-gray-soft file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-dark-green" />
                        @error('gallery_images.*')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror

                        @if ($movie?->galleries->isNotEmpty())
                            <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-5">
                                @foreach ($movie->galleries as $gallery)
                                    <div class="group relative aspect-[4/3] overflow-hidden rounded-xl border border-border-soft">
                                        <img src="{{ $gallery->image_url }}" alt="" class="h-full w-full object-cover">
                                        <label class="absolute inset-x-0 bottom-0 flex items-center justify-center gap-1 bg-black/60 py-1 text-[10px] font-bold text-white opacity-0 transition group-hover:opacity-100">
                                            <input type="checkbox" name="remove_gallery[]" value="{{ $gallery->id }}" class="h-3 w-3 accent-red-500">
                                            Hapus
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-border-soft pt-5">
                    <a href="{{ route('admin.movies.index') }}" class="rounded-full border border-stone-200 px-5 py-2.5 text-sm font-semibold text-gray-soft transition hover:bg-ink">
                        Cancel
                    </a>
                    <button type="submit" class="rounded-full bg-dark-green px-6 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90 active:scale-95">
                        Save Movie
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection