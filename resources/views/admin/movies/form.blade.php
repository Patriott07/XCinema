@extends('layouts.admin')

@section('title', $movie ? 'Edit Film' : 'Tambah Film')

@section('breadcrumb', $movie ? 'Perbarui detail film ' . $movie->title . '.' : 'Tambahkan film baru ke katalog.')

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-center gap-2 text-sm text-gray-500">
            <a href="{{ route('admin.movies.index') }}" class="flex items-center gap-1.5 hover:text-dark-green">
                <x-icon name="chevron-left" class="h-4 w-4" />
                Kembali
            </a>
        </div>

        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="font-display text-xl font-bold text-dark-green">{{ $movie ? 'Edit Film' : 'Tambah Film' }}</h1>

            <form method="POST" action="{{ $movie ? route('admin.movies.update', $movie) : route('admin.movies.store') }}" class="mt-6 space-y-5">
                @csrf
                @if ($movie)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-medium text-gray-700">Judul Film</label>
                    <input type="text" name="title" required value="{{ old('title', $movie->title ?? '') }}"
                        class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    @error('title')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Sinopsis</label>
                    <textarea name="synopsis" rows="4"
                        class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20">{{ old('synopsis', $movie->synopsis ?? '') }}</textarea>
                    @error('synopsis')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Durasi (menit)</label>
                        <input type="number" name="duration_minutes" min="1" required value="{{ old('duration_minutes', $movie->duration_minutes ?? '') }}"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('duration_minutes')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Rating</label>
                        <select name="rating"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20">
                            @foreach (['SU', '13+', '17+', '21+'] as $rating)
                                <option value="{{ $rating }}" @selected(old('rating', $movie->rating ?? '') === $rating)>{{ $rating }}</option>
                            @endforeach
                        </select>
                        @error('rating')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status</label>
                        <select name="status"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20">
                            <option value="now_showing" @selected(old('status', $movie->status ?? '') === 'now_showing')>Now Showing</option>
                            <option value="upcoming" @selected(old('status', $movie->status ?? '') === 'upcoming')>Upcoming</option>
                        </select>
                        @error('status')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tanggal Rilis</label>
                        <input type="date" name="release_date" required value="{{ old('release_date', $movie?->release_date?->format('Y-m-d') ?? '') }}"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('release_date')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">URL Poster</label>
                    <input type="url" name="poster_url" value="{{ old('poster_url', $movie->poster_url ?? '') }}" placeholder="https://..."
                        class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    @error('poster_url')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.movies.index') }}" class="rounded-full border border-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50">Batal</a>
                    <button type="submit" class="rounded-full bg-dark-green px-6 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
                        {{ $movie ? 'Simpan Perubahan' : 'Tambah Film' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
