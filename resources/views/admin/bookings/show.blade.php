@extends('layouts.admin')

@section('title', 'Detail Pemesanan — ' . $booking->booking_code)

@section('breadcrumb', 'Detail lengkap pemesanan ' . $booking->booking_code . '.')

@section('content')
    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between" data-aos="fade-up">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-1.5 text-sm text-gray-500 hover:text-dark-green">
                <x-icon name="chevron-left" class="h-4 w-4" />
                Kembali
            </a>
        </div>
        @if ($booking->status === 'pending')
            <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan pemesanan {{ $booking->booking_code }}?')">
                @csrf
                <button type="submit" class="rounded-full border border-red-100 px-5 py-2 text-sm font-semibold text-red-500 transition hover:bg-red-500 hover:text-white">
                    Batalkan Pemesanan
                </button>
            </form>
        @endif
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.bookings.edit', $booking) }}" class="flex items-center gap-2 rounded-full border border-stone-200 bg-white px-5 py-2 text-sm font-semibold text-dark-green transition hover:bg-ink">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit
            </a>
            <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" onsubmit="return confirm('Hapus pemesanan {{ $booking->booking_code }}?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="flex items-center gap-2 rounded-full border border-red-100 bg-white px-5 py-2 text-sm font-semibold text-red-500 transition hover:bg-red-500 hover:text-white">
                    <x-icon name="trash-2" class="h-4 w-4" />
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-display font-semibold text-dark-green">Detail Tiket</h2>
                    @php
                        $badge = match ($booking->status) {
                            'paid' => 'bg-lime-accent/20 text-dark-green',
                            'pending' => 'bg-yellow-100 text-yellow-700',
                            'expired' => 'bg-red-100 text-red-600',
                            'cancelled' => 'bg-gray-100 text-gray-500',
                            default => 'bg-gray-100 text-gray-500',
                        };
                    @endphp
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold {{ $badge }}">{{ strtoupper($booking->status) }}</span>
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Kode Booking</dt>
                        <dd class="font-mono font-medium text-dark-green">{{ $booking->booking_code }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Film</dt>
                        <dd class="font-medium text-dark-green">{{ $booking->showtime->movie->title }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Studio</dt>
                        <dd class="font-medium text-dark-green">{{ $booking->showtime->studio->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Waktu Tayang</dt>
                        <dd class="font-medium text-dark-green">
                            {{ \Carbon\Carbon::parse($booking->showtime->show_date)->translatedFormat('l, d F Y') }} · {{ $booking->showtime->start_time }} WIB
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">Kursi</dt>
                        <dd class="font-medium text-dark-green">{{ $booking->bookingSeats->pluck('seat_label')->implode(', ') ?: '—' }}</dd>
                    </div>
                    @if ($booking->bookingSnacks->isNotEmpty())
                        <div class="border-t border-gray-100 pt-3">
                            <dt class="text-gray-500 mb-1">Makanan & Minuman</dt>
                            <dd class="space-y-1">
                                @foreach ($booking->bookingSnacks as $snack)
                                    <div class="flex justify-between text-sm">
                                        <span>{{ $snack->snack_name }} × {{ $snack->quantity }}</span>
                                        <span>Rp {{ number_format($snack->price_at_purchase * $snack->quantity, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                    @if ($booking->food_pickup_code)
                        <div class="flex justify-between gap-4 border-t border-gray-100 pt-3">
                            <dt class="text-gray-500">Kode Ambil Makanan</dt>
                            <dd class="font-mono font-bold text-dark-green">{{ $booking->food_pickup_code }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4 border-t border-gray-100 pt-3">
                        <dt class="text-gray-500">Diskon Member</dt>
                        <dd class="font-medium text-green-600">- Rp {{ number_format($booking->discount_amount, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 font-display text-base font-bold">
                        <dt class="text-dark-green">Total</dt>
                        <dd class="text-dark-green">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <h2 class="font-display font-semibold text-dark-green">Data Pemesan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-gray-400">Nama</dt>
                        <dd class="font-medium text-dark-green">{{ $booking->customer_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Email</dt>
                        <dd class="font-medium text-dark-green">{{ $booking->customer_email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Telepon</dt>
                        <dd class="font-medium text-dark-green">{{ $booking->customer_phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Akun</dt>
                        <dd class="font-medium text-dark-green">{{ $booking->user->name }} ({{ $booking->user->email }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Dibuat</dt>
                        <dd class="font-medium text-dark-green">{{ $booking->created_at->translatedFormat('d F Y H:i') }} WIB</dd>
                    </div>
                    @if ($booking->paid_at)
                        <div>
                            <dt class="text-xs text-gray-400">Dibayar</dt>
                            <dd class="font-medium text-dark-green">{{ $booking->paid_at->translatedFormat('d F Y H:i') }} WIB</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
@endsection
