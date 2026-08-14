@extends('layouts.admin')

@section('title', 'Kelola Jadwal Tayang')

@section('breadcrumb', 'Atur jadwal pemutaran film di setiap studio.')

@section('content')
    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Jadwal Tayang</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $showtimes->count() }} jadwal terdaftar.</p>
        </div>
        <a href="{{ route('admin.showtimes.create') }}" class="w-fit rounded-full bg-dark-green px-5 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
            Tambah Jadwal
        </a>
    </div>

    <div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400">
                        <th class="px-6 py-3">Film</th>
                        <th class="px-6 py-3">Studio</th>
                        <th class="px-6 py-3">Tanggal</th>
                        <th class="px-6 py-3">Waktu</th>
                        <th class="px-6 py-3">Harga</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($showtimes as $showtime)
                        <tr class="transition hover:bg-gray-50/60">
                            <td class="px-6 py-4 font-semibold text-dark-green">{{ $showtime->movie->title }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $showtime->studio->name }}</td>
                            <td class="px-6 py-4 text-gray-500">{{ \Carbon\Carbon::parse($showtime->show_date)->translatedFormat('D, d M Y') }}</td>
                            <td class="px-6 py-4 text-gray-500">{{ \Carbon\Carbon::parse($showtime->start_time)->format('H:i') }} — {{ \Carbon\Carbon::parse($showtime->end_time)->format('H:i') }}</td>
                            <td class="px-6 py-4 font-medium text-dark-green">Rp {{ number_format($showtime->price, 0, ',', '.') }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.showtimes.edit', $showtime) }}" class="rounded-full border border-gray-200 px-3.5 py-1.5 text-xs font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">Edit</a>
                                    <form method="POST" action="{{ route('admin.showtimes.destroy', $showtime) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-full border border-red-100 px-3.5 py-1.5 text-xs font-semibold text-red-500 transition hover:bg-red-500 hover:text-white">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if ($showtimes->isEmpty())
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <p class="font-display font-semibold text-dark-green">Belum ada jadwal</p>
                                <p class="mt-1 text-sm text-gray-500">Tambahkan jadwal tayang pertama Anda.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endsection
