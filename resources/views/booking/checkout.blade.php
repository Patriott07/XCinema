@extends('layouts.app')

@section('title', 'Pembayaran — ' . ($showtime->movie->title ?? ''))

@php
    $clientKey = config('midtrans.client_key');
    $midtransConfigured = !empty(config('midtrans.server_key')) && !empty($clientKey);
@endphp

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
    <nav class="mb-6 flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('booking.seats', $showtime->id) }}" class="hover:text-dark-green flex items-center gap-1.5">
            <x-icon name="chevron-left" class="h-4 w-4" />
            Kembali pilih kursi
        </a>
    </nav>

    <div class="space-y-6">
        <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100">
            <div class="flex items-start gap-4">
                <img
                    src="{{ $showtime->movie->poster_url ?? asset('images/placeholder-movie.jpg') }}"
                    alt="{{ $showtime->movie->title }}"
                    class="h-28 w-20 rounded-xl object-cover shrink-0"
                >
                <div class="flex-1 min-w-0">
                    <h1 class="font-display text-xl font-bold text-dark-green">{{ $showtime->movie->title }}</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $showtime->studio->name }} &middot; Reguler 2D
                    </p>
                    <p class="mt-0.5 text-sm text-gray-500">
                        {{ \Carbon\Carbon::parse($showtime->show_date)->translatedFormat('l, d F Y') }} &middot; {{ \Carbon\Carbon::parse($showtime->start_time)->format('H:i') }} WIB
                    </p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($seats as $seat)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#9FE870]/20 text-[#062F28]">{{ $seat->label }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100">
                <h2 class="font-display font-semibold text-dark-green">Detail Pembayaran</h2>

                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-600">Harga tiket</dt>
                        <dd class="font-medium text-dark-green">{{ number_format($showtime->price, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-600">Jumlah kursi</dt>
                        <dd class="font-medium text-dark-green">{{ $seats->count() }} kursi</dd>
                    </div>
                    <div class="flex justify-between border-t border-gray-100 pt-3">
                        <dt class="text-gray-600">Subtotal</dt>
                        <dd class="font-medium text-dark-green">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>

                    @if ($discount > 0)
                        <div class="flex justify-between text-green-600">
                            <dt class="flex items-center gap-1.5">
                                <x-icon name="tag" class="h-4 w-4" />
                                Diskon Member (10%)
                            </dt>
                            <dd class="font-medium">- Rp {{ number_format($discount, 0, ',', '.') }}</dd>
                        </div>
                    @endif

                    <div class="flex justify-between text-lg font-display font-bold text-dark-green border-t border-gray-100 pt-3">
                        <dt>Total Bayar</dt>
                        <dd>Rp {{ number_format($total, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100">
                <h2 class="font-display font-semibold text-dark-green">Data Pemesan</h2>

                <form method="POST" action="{{ route('booking.checkout.process', $showtime->id) }}" id="checkoutForm" x-data="checkoutHandler()" @submit.prevent="handleSubmit">
                    @csrf
                    <template x-for="seatId in seatIds" :key="seatId">
                        <input type="hidden" name="seat_ids[]" :value="seatId">
                    </template>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                            <input type="text" name="name" required
                                :value="userName"
                                class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green focus:border-[#9FE870] focus:ring-2 focus:ring-[#9FE870]/20 outline-none transition" />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Email</label>
                            <input type="email" name="email" required
                                :value="userEmail"
                                class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green focus:border-[#9FE870] focus:ring-2 focus:ring-[#9FE870]/20 outline-none transition" />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nomor Telepon</label>
                            <input type="tel" name="phone" required
                                :value="userPhone"
                                class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green focus:border-[#9FE870] focus:ring-2 focus:ring-[#9FE870]/20 outline-none transition" />
                        </div>
                    </div>

                    <div class="mt-6">
                        <button type="submit"
                            id="payBtn"
                            :disabled="processing"
                            class="w-full rounded-full bg-[#062F28] px-6 py-3.5 text-base font-semibold text-white transition hover:bg-[#0a4239] disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                        >
                            <span x-show="!processing">Bayar Sekarang</span>
                            <span x-show="processing" class="flex items-center gap-2">
                                <svg class="animate-spin h-5 w-5" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                Memproses...
                            </span>
                        </button>

                        @if (!$midtransConfigured)
                            <p class="mt-3 text-center text-xs text-gray-500 bg-yellow-50 rounded-xl px-3 py-2">
                                Mode demo: Midtrans belum dikonfigurasi. Pemesanan akan disimulasikan sebagai pembayaran berhasil.
                            </p>
                        @endif
                    </div>

                    <p class="mt-4 text-center text-xs text-gray-500">
                        Dengan menekan "Bayar Sekarang", Anda menyetujui
                        <a href="#" class="text-dark-green underline">Syarat & Ketentuan</a> dan
                        <a href="#" class="text-dark-green underline">Kebijakan Privasi</a>.
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ $clientKey }}"></script>
<script>
    function checkoutHandler() {
        return {
            seatIds: @json($seats->pluck('id')->toArray()),
            userName: '{{ Auth::user()->name }}',
            userEmail: '{{ Auth::user()->email }}',
            userPhone: '{{ Auth::user()->phone }}',
            processing: false,
            action: '{{ route('booking.checkout.process', $showtime->id) }}',
            csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',

            async handleSubmit() {
                if (this.processing) return;
                this.processing = true;

                const form = document.getElementById('checkoutForm');

                try {
                    const res = await fetch(this.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrf,
                            'Accept': 'application/json',
                        },
                        body: new FormData(form),
                    });

                    const data = await res.json();

                    if (!res.ok || !data.success) {
                        alert(data.message || 'Gagal memproses pemesanan. Silakan coba lagi.');
                        this.processing = false;
                        return;
                    }

                    const bookingCode = data.data.booking_code;
                    const snapToken = data.data.snap_token;

                    if (!data.data.midtrans_configured || String(snapToken).startsWith('mock-')) {
                        alert('Pesanan berhasil dibuat. Anda akan dialihkan ke halaman sukses (mode demo).');
                        await this.confirmBooking(bookingCode);
                        return;
                    }

                    if (typeof window.snap === 'undefined') {
                        alert('Midtrans Snap gagal dimuat. Silakan refresh halaman.');
                        this.processing = false;
                        return;
                    }

                    window.snap.pay(snapToken, {
                        onSuccess: () => {
                            this.confirmBooking(bookingCode);
                        },
                        onPending: () => {
                            window.location.href = '/booking/pending/' + bookingCode;
                        },
                        onError: (result) => {
                            alert('Pembayaran gagal: ' + (result?.status_message || 'Silakan coba lagi.'));
                            this.processing = false;
                        },
                        onClose: () => {
                            alert('Modal pembayaran ditutup. Silakan selesaikan pembayaran sebelum batas waktu berakhir.');
                            this.processing = false;
                        },
                    });
                } catch (e) {
                    alert('Terjadi kesalahan jaringan. Silakan coba lagi.');
                    this.processing = false;
                }
            },

            async confirmBooking(code) {
                try {
                    await fetch('/booking/confirm/' + code, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrf,
                            'Accept': 'application/json',
                        },
                    });
                } catch (e) {}
                sessionStorage.removeItem('selectedSeats');
                sessionStorage.removeItem('selectedSeatLabels');
                window.location.href = '/booking/success/' + code;
            },
        };
    }
</script>
@endpush
