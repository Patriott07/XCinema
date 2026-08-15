@extends('layouts.admin')

@section('title', 'Kelola Jadwal Tayang')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3" data-aos="fade-up">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Showtimes & Studios</h1>
            <p class="mt-1 text-sm text-gray-soft">Atur jadwal pemutaran film di setiap studio</p>
        </div>
        <a href="{{ route('admin.showtimes.create') }}" class="rounded-full bg-dark-green px-5 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
            + Tambah Jadwal
        </a>
    </div>

    <div class="overflow-hidden rounded-3xl bg-white shadow-sm" data-aos="fade-up" data-aos-delay="100">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border-soft text-left text-[11px] font-bold uppercase tracking-wide text-gray-soft">
                        <th class="px-6 py-4">Movie</th>
                        <th class="px-6 py-4">Studio</th>
                        <th class="px-6 py-4">Date</th>
                        <th class="px-6 py-4">Time</th>
                        <th class="px-6 py-4">Price</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-soft/60">
                    @foreach ($showtimes as $showtime)
                        <tr class="transition hover:bg-ink/60">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-12 w-9 shrink-0 overflow-hidden rounded-lg bg-dark-green">
                                        @if ($showtime->movie->poster_url)
                                            <img src="{{ $showtime->movie->poster_url }}" alt="" class="h-full w-full object-cover">
                                        @endif
                                    </div>
                                    <p class="font-semibold text-dark-green">{{ $showtime->movie->title }}</p>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-soft">{{ $showtime->studio->name }}</td>
                            <td class="px-6 py-4 text-gray-soft">{{ \Carbon\Carbon::parse($showtime->show_date)->translatedFormat('D, d M Y') }}</td>
                            <td class="px-6 py-4">
                                <span class="rounded-full bg-ink px-2.5 py-1 text-xs font-bold text-dark-green">
                                    {{ \Carbon\Carbon::parse($showtime->start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($showtime->end_time)->format('H:i') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-semibold text-dark-green">Rp {{ number_format($showtime->price, 0, ',', '.') }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.showtimes.edit', $showtime) }}" title="Edit"
                                        class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-ink hover:text-dark-green">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.showtimes.destroy', $showtime) }}" onsubmit="return confirm('Hapus jadwal ini?')">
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

                    @if ($showtimes->isEmpty())
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <p class="font-display font-semibold text-dark-green">Belum ada jadwal</p>
                                <p class="mt-1 text-sm text-gray-soft">Tambahkan jadwal tayang pertama Anda.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endsection