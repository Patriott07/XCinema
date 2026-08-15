@extends('layouts.admin')

@section('title', $booking ? 'Edit Pemesanan' : 'Tambah Pemesanan')

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="mb-6 flex items-center gap-2 text-sm text-gray-soft" data-aos="fade-up">
            <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-1.5 transition hover:text-dark-green">
                <x-icon name="chevron-left" class="h-4 w-4" />
                Kembali ke Bookings
            </a>
        </div>

        <div class="rounded-3xl bg-white p-6 shadow-sm sm:p-8" data-aos="fade-up" data-aos-delay="80"
            x-data="bookingForm(@js($showtimes->map(fn ($s) => ['id' => $s->id, 'label' => $s->movie->title.' · '.$s->studio->name.' · '.\Carbon\Carbon::parse($s->show_date)->translatedFormat('d M').' '.$s->start_time, 'price' => $s->price])->values()), {{ $booking ? $booking->showtime_id : 'null' }}, {{ $booking ? $booking->bookingSeats->pluck('seat_id')->toJson() : '[]' }})">

            <h1 class="font-display text-xl font-bold text-dark-green">{{ $booking ? 'Edit Pemesanan '.$booking->booking_code : 'Tambah Pemesanan Manual' }}</h1>
            <p class="mt-1 text-sm text-gray-soft">Pesan tiket atas nama pelanggan langsung dari dashboard.</p>

            <form method="POST" action="{{ $booking ? route('admin.bookings.update', $booking) : route('admin.bookings.store') }}" class="mt-6 space-y-5">
                @csrf
                @if ($booking)
                    @method('PUT')
                @endif

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Showtime</label>
                    <select name="showtime_id" required x-model="showtime_id" @change="loadSeats()"
                        class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20">
                        <option value="">Pilih jadwal tayang...</option>
                        @foreach ($showtimes as $s)
                            <option value="{{ $s->id }}" @selected(old('showtime_id', $booking?->showtime_id) == $s->id)>
                                {{ $s->movie->title }} · {{ $s->studio->name }} · {{ \Carbon\Carbon::parse($s->show_date)->translatedFormat('d M Y') }} · {{ $s->start_time }} (Rp {{ number_format($s->price, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                    @error('showtime_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div x-show="seats.length">
                    <div class="mb-1.5 flex items-center justify-between">
                        <label class="text-xs font-bold uppercase tracking-wide text-gray-soft">Pilih Kursi</label>
                        <span class="text-xs font-semibold text-dark-green">
                            <span x-text="selected.length"></span> kursi · Total <span class="font-display" x-text="formatRupiah(total)"></span>
                        </span>
                    </div>
                    <div class="grid grid-cols-6 gap-2 sm:grid-cols-8">
                        <template x-for="seat in seats" :key="seat.id">
                            <button type="button" @click="toggleSeat(seat)"
                                :disabled="seat.taken && !isCurrent(seat)"
                                :class="selected.includes(seat.id)
                                    ? 'bg-dark-green text-lime-accent'
                                    : (seat.taken ? 'bg-stone-100 text-gray-300 cursor-not-allowed' : 'bg-ink text-dark-green hover:bg-lime-accent')"
                                class="rounded-lg py-2 text-xs font-bold transition">
                                <span x-text="seat.label"></span>
                            </button>
                        </template>
                    </div>
                    <p class="mt-2 text-[11px] text-gray-soft">Kursi abu-abu sudah dipesan.</p>
                    <template x-for="seat in selectedSeats" :key="'h'+seat">
                        <input type="hidden" name="seats[]" :value="seat">
                    </template>
                    @error('seats')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Nama Pelanggan</label>
                        <input type="text" name="customer_name" required value="{{ old('customer_name', $booking?->customer_name ?? '') }}"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('customer_name')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Telepon</label>
                        <input type="text" name="customer_phone" required value="{{ old('customer_phone', $booking?->customer_phone ?? '') }}"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('customer_phone')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Email</label>
                        <input type="email" name="customer_email" required value="{{ old('customer_email', $booking?->customer_email ?? '') }}"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('customer_email')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Status Pembayaran</label>
                        <select name="status" x-model="status" class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent">
                            <option value="paid" @selected(old('status', $booking?->status ?? '') === 'paid')>Lunas (Paid)</option>
                            <option value="pending" @selected(old('status', $booking?->status ?? '') === 'pending')>Menunggu (Pending)</option>
                        </select>
                        @error('status')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="status === 'paid'">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Tanggal Dibayar</label>
                        <input type="datetime-local" name="paid_at" value="{{ old('paid_at', $booking?->paid_at?->format('Y-m-d\TH:i') ?? '') }}"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.bookings.index') }}" class="rounded-full border border-stone-200 px-5 py-2.5 text-sm font-semibold text-gray-soft transition hover:bg-ink">Batal</a>
                    <button type="submit" class="rounded-full bg-dark-green px-6 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
                        {{ $booking ? 'Simpan Perubahan' : 'Buat Pemesanan' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function bookingForm(showtimes, initialShowtimeId, initialSeats) {
        return {
            showtimes,
            showtime_id: initialShowtimeId || '',
            status: 'paid',
            seats: [],
            selected: initialSeats || [],
            csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',

            init() {
                if (this.showtime_id) {
                    this.loadSeats();
                }
            },

            async loadSeats() {
                if (!this.showtime_id) {
                    this.seats = [];
                    this.selected = [];
                    return;
                }

                const res = await fetch('/admin/bookings/seat-map?showtime_id=' + this.showtime_id, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                this.seats = data.seats || [];
                this.selected = this.selected.filter((id) => this.seats.some((s) => s.id === id));
            },

            toggleSeat(seat) {
                if (seat.taken && !this.isCurrent(seat)) return;
                const idx = this.selected.indexOf(seat.id);
                idx === -1 ? this.selected.push(seat.id) : this.selected.splice(idx, 1);
            },

            isCurrent(seat) {
                return this.selected.includes(seat.id);
            },

            get selectedSeats() {
                return this.selected;
            },

            get total() {
                return this.selected.length * this.currentPrice;
            },

            get currentPrice() {
                return this.showtimes.find((s) => s.id === this.showtime_id)?.price ?? 0;
            },

            formatRupiah(value) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
            },
        };
    }
</script>
@endpush