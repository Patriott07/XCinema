@extends('layouts.app')

@section('title', 'Pembayaran Berhasil — ' . $booking->booking_code)

@section('content')
<div class="mx-auto max-w-2xl px-4 py-12 sm:px-6 lg:px-8 text-center">
    <div class="rounded-3xl bg-white p-8 sm:p-10 shadow-sm border border-gray-100" data-aos="zoom-in">
        <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-[#9FE870]/10">
            <x-icon name="check-circle" class="h-12 w-12 text-[#9FE870]" />
        </div>

        <h1 class="font-display text-3xl font-bold text-dark-green">Pembayaran Berhasil!</h1>
        <p class="mt-2 text-gray-600">Terima kasih telah memesan tiket di E-Cinema.</p>

        <div class="mt-8 rounded-2xl bg-gray-50 p-6 text-left">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3 mb-3">
                <span class="font-display font-semibold text-dark-green">{{ $booking->booking_code }}</span>
                @if ($booking->isPaid())
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-[#9FE870]/20 text-[#062F28]">LUNAS</span>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">MENUNGGU</span>
                @endif
            </div>

            <dl class="space-y-3 text-sm">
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

                @if ($booking->bookingSnacks->isNotEmpty())
                    <div class="border-t border-gray-200 pt-3">
                        <dt class="text-gray-600 mb-2">Makanan & Minuman</dt>
                        <dd class="space-y-1">
                            @foreach ($booking->bookingSnacks as $snack)
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-dark-green">{{ $snack->snack_name }} × {{ $snack->quantity }}</span>
                                    <span class="text-gray-500">Rp {{ number_format($snack->price_at_purchase * $snack->quantity, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </dd>
                    </div>
                @endif

                @if ($booking->food_pickup_code)
                    <div class="mt-4 rounded-xl border border-dashed border-[#062F28]/30 bg-[#9FE870]/10 px-4 py-3">
                        <p class="text-xs text-gray-600">Kode ambil makanan di kounter:</p>
                        <p class="font-mono text-lg font-bold tracking-widest text-dark-green">{{ $booking->food_pickup_code }}</p>
                    </div>
                @endif

                <div class="flex justify-between border-t border-gray-200 pt-3 font-display font-bold text-dark-green">
                    <dt>Total Dibayar</dt>
                    <dd>Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </div>

        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="{{ route('home') }}" class="w-full sm:w-auto rounded-full bg-[#062F28] px-6 py-3 font-semibold text-white transition hover:bg-[#0a4239]">
                Kembali ke Beranda
            </a>
            @if ($booking->isPaid())
                <a href="{{ route('booking.ticket', $booking->booking_code) }}"
                   class="w-full sm:w-auto rounded-full border border-gray-300 px-6 py-3 font-semibold text-gray-600 transition hover:bg-gray-50">
                    Unduh Tiket (PDF)
                </a>
                <button type="button" onclick="window.print()"
                   class="w-full sm:w-auto rounded-full border border-[#062F28] px-6 py-3 font-semibold text-[#062F28] transition hover:bg-[#062F28] hover:text-white">
                    Cetak Tiket
                </button>
            @endif
        </div>

        <p class="mt-6 text-xs text-gray-500">
            Tiket juga telah dikirim ke email <strong>{{ $booking->customer_email }}</strong>.
            Tunjukkan kode booking <strong>{{ $booking->booking_code }}</strong> di loket bioskop.
        </p>
    </div>
</div>
@endsection

@push('scripts')
<script>
    sessionStorage.removeItem('selectedSeats');
    sessionStorage.removeItem('selectedSeatLabels');
</script>
@endpush
