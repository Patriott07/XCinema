@extends('layouts.admin')

@section('title', $showtime ? 'Edit Jadwal Tayang' : 'Tambah Jadwal Tayang')

@section('breadcrumb', 'Jadwalkan film di studio pada tanggal tertentu.')

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-center gap-2 text-sm text-gray-500">
            <a href="{{ route('admin.showtimes.index') }}" class="flex items-center gap-1.5 hover:text-dark-green">
                <x-icon name="chevron-left" class="h-4 w-4" />
                Kembali
            </a>
        </div>

        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="font-display text-xl font-bold text-dark-green">{{ $showtime ? 'Edit Jadwal Tayang' : 'Tambah Jadwal Tayang' }}</h1>

            <form method="POST" action="{{ $showtime ? route('admin.showtimes.update', $showtime) : route('admin.showtimes.store') }}" class="mt-6 space-y-5">
                @csrf
                @if ($showtime)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-medium text-gray-700">Film</label>
                    <select name="movie_id" required
                        class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20">
                        <option value="">Pilih film...</option>
                        @foreach ($movies as $movie)
                            <option value="{{ $movie->id }}" @selected(old('movie_id', $showtime->movie_id ?? '') == $movie->id)>{{ $movie->title }}</option>
                        @endforeach
                    </select>
                    @error('movie_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Studio</label>
                    <select name="studio_id" required
                        class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20">
                        <option value="">Pilih studio...</option>
                        @foreach ($studios as $studio)
                            <option value="{{ $studio->id }}" @selected(old('studio_id', $showtime->studio_id ?? '') == $studio->id)>{{ $studio->name }}</option>
                        @endforeach
                    </select>
                    @error('studio_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Tanggal Tayang</label>
                    <input type="date" name="show_date" required value="{{ old('show_date', $showtime?->show_date?->format('Y-m-d') ?? '') }}"
                        class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    @error('show_date')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Jam Mulai</label>
                        <input type="time" name="start_time" required value="{{ old('start_time', $showtime->start_time ?? '') }}"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('start_time')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Jam Selesai</label>
                        <input type="time" name="end_time" required value="{{ old('end_time', $showtime->end_time ?? '') }}"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('end_time')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>

                @error('overlap')
                    <p class="rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-600">{{ $message }}</p>
                @enderror

                <div>
                    <label class="block text-sm font-medium text-gray-700">Harga Tiket (Rp)</label>
                    <input type="number" name="price" min="1" required value="{{ old('price', $showtime->price ?? '') }}"
                        class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    @error('price')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.showtimes.index') }}" class="rounded-full border border-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50">Batal</a>
                    <button type="submit" class="rounded-full bg-dark-green px-6 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
                        {{ $showtime ? 'Simpan Perubahan' : 'Tambah Jadwal' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
