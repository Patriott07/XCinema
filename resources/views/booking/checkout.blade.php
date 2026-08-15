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

    <div class="space-y-6" x-data="snackPicker(@js($snacks), @js($subtotal), @js($discount))">
        <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100" data-aos="fade-up">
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

        <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100" data-aos="fade-up" data-aos-delay="80">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-lime-accent/20">
                        <x-icon name="popcorn" class="h-5 w-5 text-dark-green" />
                    </span>
                    <div>
                        <h2 class="font-display font-semibold text-dark-green">Pesan Makanan & Minuman</h2>
                        <p class="text-xs text-gray-500">Opsional — tambah sekarang, ambil di kounter saat nonton.</p>
                    </div>
                </div>
                <span x-show="selectedSnackCount > 0"
                    class="shrink-0 rounded-full bg-[#062F28] px-3 py-1 text-xs font-bold text-lime-accent"
                    x-text="selectedSnackCount + ' item'">
                </span>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
                <template x-for="snack in snacks" :key="snack.id">
                    <div class="flex flex-col rounded-2xl border border-gray-100 bg-gray-50 p-3 transition hover:border-lime-accent/60">
                        <div class="relative h-28 w-full overflow-hidden rounded-xl bg-gray-100">
                            <img x-show="snack.image_url" :src="snack.image_url" x-on:error="snack.image_url = null"
                                :alt="snack.name" class="h-full w-full object-cover">
                            <div x-show="!snack.image_url" class="grid h-full w-full place-items-center text-3xl"
                                x-text="snack.emoji || '🍴'"></div>
                        </div>
                        <p class="mt-2 text-sm font-semibold text-dark-green" x-text="snack.name"></p>
                        <p class="mt-0.5 text-xs text-gray-500" x-text="snack.description"></p>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-sm font-bold text-dark-green" x-text="formatRupiah(snack.price)"></span>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="remove(snack.id)" :disabled="(qty[snack.id] || 0) === 0"
                                    class="grid h-7 w-7 place-items-center rounded-full border border-gray-300 text-dark-green transition hover:bg-gray-100 disabled:opacity-40">
                                    −
                                </button>
                                <span class="w-5 text-center text-sm font-bold text-dark-green" x-text="qty[snack.id] || 0"></span>
                                <button type="button" @click="add(snack.id)"
                                    class="grid h-7 w-7 place-items-center rounded-full bg-[#062F28] text-lime-accent transition hover:opacity-90">
                                    +
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div x-show="selectedSnackCount > 0"
                class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gray-50 px-4 py-3 text-sm">
                <span class="text-gray-500" x-text="snackText"></span>
                <span class="font-bold text-dark-green" x-text="formatRupiah(snackTotal)"></span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100" data-aos="fade-up" data-aos-delay="160">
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
                        <dt class="text-gray-600">Subtotal tiket</dt>
                        <dd class="font-medium text-dark-green">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-600">Makanan & minuman</dt>
                        <dd class="font-medium text-dark-green" x-text="formatRupiah(snackTotal)"></dd>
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
                        <dd x-text="formatRupiah(grandTotal)"></dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100" data-aos="fade-up" data-aos-delay="240">
                <h2 class="font-display font-semibold text-dark-green">Data Pemesan</h2>

                <form method="POST" action="{{ route('booking.checkout.process', $showtime->id) }}" id="checkoutForm" x-data="checkoutHandler()" @submit.prevent="handleSubmit">
                    @csrf
                    <template x-for="seatId in seatIds" :key="seatId">
                        <input type="hidden" name="seat_ids[]" :value="seatId">
                    </template>
                    <template x-for="(item, index) in snackItems" :key="item.snack_id">
                        <div>
                            <input type="hidden" :name="'snack_items[' + index + '][snack_id]'" :value="item.snack_id">
                            <input type="hidden" :name="'snack_items[' + index + '][qty]'" :value="item.qty">
                        </div>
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
    function snackPicker(snacks, seatSubtotal, discount) {
        return {
            snacks,
            seatSubtotal,
            discount,
            qty: {},

            get snackItems() {
                return this.snacks
                    .filter(s => (this.qty[s.id] || 0) > 0)
                    .map(s => ({ snack_id: s.id, qty: this.qty[s.id] }));
            },
            get selectedSnackCount() {
                return this.snackItems.length;
            },
            get snackTotal() {
                return this.snacks.reduce(
                    (sum, s) => sum + (this.qty[s.id] || 0) * s.price,
                    0
                );
            },
            get grandTotal() {
                return this.seatSubtotal + this.snackTotal - this.discount;
            },
            get snackText() {
                return this.snackItems
                    .map(item => {
                        const s = this.snacks.find(x => x.id === item.snack_id);
                        return (s ? s.name : 'Item') + ' x' + item.qty;
                    })
                    .join(', ');
            },

            add(id) {
                this.qty[id] = (this.qty[id] || 0) + 1;
            },
            remove(id) {
                this.qty[id] = Math.max(0, (this.qty[id] || 0) - 1);
            },
            formatRupiah(v) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(v);
            },
        };
    }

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
