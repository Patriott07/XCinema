@extends('layouts.admin')

@section('title', 'Kelola Film')

@section('breadcrumb', 'Daftar film yang tersedia di bioskop.')

@section('content')
    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Film</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $movies->count() }} film terdaftar.</p>
        </div>
        <a href="{{ route('admin.movies.create') }}" class="w-fit rounded-full bg-dark-green px-5 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
            Tambah Film
        </a>
    </div>

    <div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400">
                        <th class="px-6 py-3">Film</th>
                        <th class="px-6 py-3">Durasi</th>
                        <th class="px-6 py-3">Rating</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Jadwal</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($movies as $movie)
                        <tr class="transition hover:bg-gray-50/60">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-12 w-9 shrink-0 place-items-center overflow-hidden rounded-lg bg-gray-100 font-display text-sm font-bold text-dark-green">
                                        @if ($movie->poster_url)
                                            <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="h-full w-full object-cover">
                                        @else
                                            {{ strtoupper(substr($movie->title, 0, 1)) }}
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-dark-green">{{ $movie->title }}</p>
                                        <p class="font-mono text-xs text-gray-400">{{ $movie->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-600">{{ $movie->duration_minutes }} menit</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center rounded-full bg-dark-green px-2.5 py-0.5 text-xs font-bold text-lime-accent">{{ $movie->rating }}</span>
                            </td>
                            <td class="px-6 py-4">
                                @if ($movie->status === 'now_showing')
                                    <span class="inline-flex items-center rounded-full bg-lime-accent/20 px-2.5 py-0.5 text-xs font-bold text-dark-green">Now Showing</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-bold text-gray-500">Upcoming</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-500">{{ $movie->showtimes_count }} jadwal</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.movies.edit', $movie) }}" class="rounded-full border border-gray-200 px-3.5 py-1.5 text-xs font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">Edit</a>
                                    <form method="POST" action="{{ route('admin.movies.destroy', $movie) }}" onsubmit="return confirm('Hapus film {{ $movie->title }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-full border border-red-100 px-3.5 py-1.5 text-xs font-semibold text-red-500 transition hover:bg-red-500 hover:text-white">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if ($movies->isEmpty())
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <p class="font-display font-semibold text-dark-green">Belum ada film</p>
                                <p class="mt-1 text-sm text-gray-500">Tambahkan film pertama Anda.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endsection
