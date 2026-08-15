@extends('layouts.app')

@section('title', 'Tiket Saya')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-6 flex items-center justify-between" data-aos="fade-up">
        <div>
            <h1 class="font-display text-3xl font-bold text-dark-green">Tiket Saya</h1>
            <p class="mt-1 text-sm text-gray-500">Semua pemesanan tiket Anda.</p>
        </div>
    </div>

    @if($bookings->isEmpty())
        <div class="rounded-3xl border border-dashed border-border-soft bg-white p-12 text-center" data-aos="fade-up" data-aos-delay="80">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-dark-green/5">
                <x-icon name="ticket" class="h-8 w-8 text-dark-green/40" />
            </div>
            <p class="font-display text-xl font-bold text-dark-green">Belum ada tiket</p>
            <p class="mt-1 text-sm text-gray-500">Pesan film favorit Anda dan tiket akan tampil di sini.</p>
            <a href="{{ route('home') }}#now-showing" class="mt-6 inline-block rounded-full bg-lime-accent px-6 py-3 text-sm font-bold text-dark-green transition hover:brightness-95">
                Cari Film
            </a>
        </div>
    @else
        <div class="space-y-4">
            @foreach($bookings as $booking)
                @php
                    $badge = match ($booking->status) {
                        'paid' => ['LUNAS', 'bg-[#9FE870]/20 text-[#062F28]'],
                        'pending' => ['MENUNGGU', 'bg-yellow-100 text-yellow-700'],
                        'expired' => ['KEDALUWARSA', 'bg-red-100 text-red-600'],
                        'cancelled' => ['DI BATALKAN', 'bg-gray-100 text-gray-500'],
                        default => [strtoupper($booking->status), 'bg-gray-100 text-gray-500'],
                    };
                @endphp
                <div class="flex flex-col gap-4 rounded-3xl border border-gray-100 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md sm:flex-row sm:items-center sm:justify-between" data-aos="fade-up">
                    <div class="flex min-w-0 items-start gap-4">
                        <img
                            src="{{ $booking->showtime->movie->poster_url ?? asset('images/placeholder-movie.jpg') }}"
                            alt="{{ $booking->showtime->movie->title }}"
                            class="h-24 w-16 shrink-0 rounded-xl object-cover"
                        >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-display text-lg font-bold text-dark-green">{{ $booking->showtime->movie->title }}</h2>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badge[1] }}">{{ $badge[0] }}</span>
                            </div>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $booking->showtime->studio->name }} &middot;
                                {{ \Carbon\Carbon::parse($booking->showtime->show_date)->translatedFormat('l, d F Y') }} &middot;
                                {{ \Carbon\Carbon::parse($booking->showtime->start_time)->format('H:i') }} WIB
                            </p>
                            <p class="mt-1 text-sm text-dark-green">
                                Kursi: <span class="font-semibold">{{ $booking->bookingSeats->pluck('seat.label')->implode(', ') }}</span>
                            </p>
                            @if ($booking->bookingSnacks->isNotEmpty())
                                <p class="mt-1 text-sm text-gray-500">
                                    Makanan: <span class="font-semibold">{{ $booking->bookingSnacks->map(fn ($s) => $s->snack_name . ' ×' . $s->quantity)->implode(', ') }}</span>
                                </p>
                            @endif
                            @if ($booking->food_pickup_code)
                                <p class="mt-1 text-xs font-mono text-gray-400">
                                    Kode ambil: <span class="font-bold text-dark-green">{{ $booking->food_pickup_code }}</span>
                                </p>
                            @endif
                            <p class="mt-1 text-xs font-mono text-gray-400">{{ $booking->booking_code }}</p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <div class="text-right">
                            <p class="text-xs text-gray-400">Total</p>
                            <p class="font-display text-base font-bold text-dark-green">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</p>
                        </div>
                        @if($booking->isPaid())
                            <a href="{{ route('booking.ticket', $booking->booking_code) }}"
                               class="rounded-full border border-[#062F28] px-4 py-2 text-sm font-semibold text-[#062F28] transition hover:bg-[#062F28] hover:text-white">
                                Unduh PDF
                            </a>
                        @elseif($booking->status === 'pending')
                            <a href="{{ route('booking.pending', $booking->booking_code) }}"
                               class="rounded-full bg-[#062F28] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0a4239]">
                                Lihat
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection