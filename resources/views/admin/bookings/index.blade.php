@extends('layouts.admin')

@section('title', 'Kelola Pemesanan')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3" data-aos="fade-up">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Bookings & Tickets</h1>
            <p class="mt-1 text-sm text-gray-soft">{{ $bookings->total() }} pemesanan · pantau dan kelola seluruh order tiket</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.bookings.export', request()->only(['status', 'search'])) }}"
                class="flex items-center gap-2 rounded-full border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-dark-green transition hover:bg-ink">
                <x-icon name="download" class="h-4 w-4" />
                Export CSV
            </a>
            <a href="{{ route('admin.bookings.create') }}" class="rounded-full bg-dark-green px-5 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
                + New Booking
            </a>
        </div>
    </div>

    <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between" data-aos="fade-up" data-aos-delay="60">
        <div class="flex gap-1 overflow-x-auto rounded-full border border-border-soft bg-white p-1">
            <a href="{{ route('admin.bookings.index') }}" class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition {{ blank($status) ? 'bg-[#9FE870] text-[#062F28]' : 'text-gray-soft hover:text-dark-green' }}">Semua</a>
            @foreach (['paid' => 'Lunas', 'pending' => 'Menunggu', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan'] as $key => $label)
                <a href="{{ route('admin.bookings.index', ['status' => $key]) }}" class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-[#9FE870] text-[#062F28]' : 'text-gray-soft hover:text-dark-green' }}">{{ $label }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.bookings.index') }}" class="relative w-full lg:w-auto lg:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-soft" />
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode, nama, email..."
                class="w-full rounded-full border border-stone-200 bg-white py-2.5 pl-11 pr-4 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
        </form>
    </div>

    <div class="overflow-hidden rounded-3xl bg-white shadow-sm" data-aos="fade-up" data-aos-delay="120">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border-soft text-left text-[11px] font-bold uppercase tracking-wide text-gray-soft">
                        <th class="px-6 py-4">Invoice</th>
                        <th class="px-6 py-4">Customer</th>
                        <th class="px-6 py-4">Movie</th>
                        <th class="px-6 py-4">Schedule</th>
                        <th class="px-6 py-4">Amount</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-soft/60">
                    @foreach ($bookings as $booking)
                        <tr class="transition hover:bg-ink/60">
                            <td class="px-6 py-4 font-mono text-xs text-gray-soft">{{ $booking->booking_code }}</td>
                            <td class="px-6 py-4">
                                <p class="font-semibold text-dark-green">{{ $booking->customer_name }}</p>
                                <p class="text-xs text-gray-soft">{{ $booking->customer_email }}</p>
                            </td>
                            <td class="px-6 py-4 text-dark-green">{{ $booking->showtime->movie->title }}</td>
                            <td class="px-6 py-4 text-gray-soft">
                                {{ \Carbon\Carbon::parse($booking->showtime->show_date)->translatedFormat('d M') }} · {{ $booking->showtime->start_time }}<br>
                                <span class="text-xs text-gray-soft">{{ $booking->showtime->studio->name }}</span>
                            </td>
                            <td class="px-6 py-4 font-semibold text-dark-green">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $badge = match ($booking->status) {
                                        'paid' => 'bg-[#9FE870]/25 text-[#062F28]',
                                        'pending' => 'bg-yellow-100 text-yellow-700',
                                        'expired' => 'bg-red-100 text-red-600',
                                        'cancelled' => 'bg-stone-100 text-gray-soft',
                                        default => 'bg-stone-100 text-gray-soft',
                                    };
                                @endphp
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $badge }}">{{ $booking->status }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.bookings.show', $booking) }}" title="Detail"
                                        class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-ink hover:text-dark-green">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    <a href="{{ route('admin.bookings.edit', $booking) }}" title="Edit"
                                        class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-ink hover:text-dark-green">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" onsubmit="return confirm('Hapus pemesanan {{ $booking->booking_code }}?')">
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

                    @if ($bookings->isEmpty())
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <p class="font-display font-semibold text-dark-green">Tidak ada pemesanan</p>
                                <p class="mt-1 text-sm text-gray-soft">Coba ubah filter atau kata kunci pencarian.</p>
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