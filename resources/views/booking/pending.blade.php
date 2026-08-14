@extends('layouts.app')

@section('title', 'Menunggu Pembayaran — ' . $booking->booking_code)

@section('content')
<div class="mx-auto max-w-2xl px-4 py-12 sm:px-6 lg:px-8 text-center">
    <div class="rounded-3xl bg-white p-8 sm:p-10 shadow-sm border border-gray-100">
        <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-yellow-100">
            <x-icon name="clock" class="h-12 w-12 text-yellow-600" />
        </div>

        <h1 class="font-display text-3xl font-bold text-dark-green">Menunggu Pembayaran</h1>
        <p class="mt-2 text-gray-600">Pemesanan Anda sedang diproses. Silakan selesaikan pembayaran.</p>

        <div class="mt-8 rounded-2xl bg-gray-50 p-6 text-left">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3 mb-3">
                <span class="font-display font-semibold text-dark-green">{{ $booking->booking_code }}</span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">MENUNGGU</span>
            </div>

            <dl class="space-y-3 text-sm mb-4">
                <div class="flex justify-between">
                    <dt class="text-gray-600">Film</dt>
                    <dd class="font-medium text-dark-green">{{ $booking->showtime->movie->title }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Studio</dt>
                    <dd class="font-medium text-dark-green">{{ $booking->showtime->studio->name }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Tanggal & Waktu</dt>
                    <dd class="font-medium text-dark-green">
                        {{ \Carbon\Carbon::parse($booking->showtime->show_date)->translatedFormat('l, d F Y') }} · {{ \Carbon\Carbon::parse($booking->showtime->start_time)->format('H:i') }} WIB
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-600">Kursi</dt>
                    <dd class="font-medium text-dark-green">
                        {{ $booking->bookingSeats->pluck('seat.label')->implode(', ') }}
                    </dd>
                </div>
                <div class="flex justify-between border-t border-gray-200 pt-3 font-display font-bold text-dark-green">
                    <dt>Total</dt>
                    <dd>Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</dd>
                </div>
            </dl>

            <div class="rounded-xl bg-yellow-50 border border-yellow-200 p-4">
                <p class="text-sm text-yellow-800">
                    <x-icon name="alert-triangle" class="h-4 w-4 inline mr-1" />
                    Pembayaran harus diselesaikan dalam waktu 15 menit sejak pesanan dibuat.
                    Jika melewati batas waktu, kursi akan dikembalikan dan pesanan dibatalkan otomatis.
                </p>
            </div>
        </div>

        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="{{ route('my-tickets') }}" class="w-full sm:w-auto rounded-full bg-[#062F28] px-6 py-3 font-semibold text-white transition hover:bg-[#0a4239]">
                Lihat Pemesanan Saya
            </a>
        </div>
    </div>
</div>
@endsection
