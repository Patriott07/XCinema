@extends('layouts.admin')

@section('title', 'Kelola Pemesanan')

@section('breadcrumb', 'Pantau dan kelola seluruh pemesanan tiket.')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-dark-green">Pemesanan</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $bookings->total() }} pemesanan.</p>
    </div>

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.bookings.index') }}" class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex gap-1 overflow-x-auto rounded-full border border-gray-200 bg-white p-1">
                <a href="{{ route('admin.bookings.index') }}" class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition {{ blank($status) ? 'bg-dark-green text-lime-accent' : 'text-gray-500 hover:text-dark-green' }}">Semua</a>
                @foreach (['paid' => 'Lunas', 'pending' => 'Menunggu', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan'] as $key => $label)
                    <a href="{{ route('admin.bookings.index', ['status' => $key]) }}" class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-dark-green text-lime-accent' : 'text-gray-500 hover:text-dark-green' }}">{{ $label }}</a>
                @endforeach
            </div>

            <div class="flex flex-1 items-center gap-2 sm:justify-end">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode, nama, email..."
                    class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20 sm:max-w-xs" />
                <button type="submit" class="rounded-xl bg-dark-green px-4 py-2 text-sm font-semibold text-lime-accent transition hover:opacity-90">Cari</button>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400">
                        <th class="px-6 py-3">Kode</th>
                        <th class="px-6 py-3">Pelanggan</th>
                        <th class="px-6 py-3">Film</th>
                        <th class="px-6 py-3">Waktu</th>
                        <th class="px-6 py-3">Total</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($bookings as $booking)
                        <tr class="transition hover:bg-gray-50/60">
                            <td class="px-6 py-4 font-mono text-xs text-gray-500">{{ $booking->booking_code }}</td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-dark-green">{{ $booking->customer_name }}</p>
                                <p class="text-xs text-gray-400">{{ $booking->customer_email }}</p>
                            </td>
                            <td class="px-6 py-4 text-gray-600">{{ $booking->showtime->movie->title }}</td>
                            <td class="px-6 py-4 text-gray-500">
                                {{ \Carbon\Carbon::parse($booking->showtime->show_date)->translatedFormat('d M') }} · {{ $booking->showtime->start_time }}<br>
                                <span class="text-xs text-gray-400">{{ $booking->showtime->studio->name }}</span>
                            </td>
                            <td class="px-6 py-4 font-medium text-dark-green">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $badge = match ($booking->status) {
                                        'paid' => 'bg-lime-accent/20 text-dark-green',
                                        'pending' => 'bg-yellow-100 text-yellow-700',
                                        'expired' => 'bg-red-100 text-red-600',
                                        'cancelled' => 'bg-gray-100 text-gray-500',
                                        default => 'bg-gray-100 text-gray-500',
                                    };
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badge }}">{{ strtoupper($booking->status) }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.bookings.show', $booking) }}" class="rounded-full border border-gray-200 px-3.5 py-1.5 text-xs font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">Detail</a>
                            </td>
                        </tr>
                    @endforeach

                    @if ($bookings->isEmpty())
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <p class="font-display font-semibold text-dark-green">Tidak ada pemesanan</p>
                                <p class="mt-1 text-sm text-gray-500">Coba ubah filter atau kata kunci pencarian.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $bookings->links() }}
    </div>
@endsection
