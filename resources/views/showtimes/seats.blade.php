@extends('layouts.app')

@section('title', 'Pilih Kursi — ' . $showtime->movie->title)

@section('content')
    <div class="mx-auto max-w-3xl">
        <nav class="mb-6 flex items-center gap-2 text-sm text-gray-soft">
            <a href="{{ route('movies.show', $showtime->movie->slug) }}" class="hover:text-dark-green">{{ $showtime->movie->title }}</a>
            <x-icon name="chevron-right" class="h-4 w-4" />
            <span class="font-semibold text-dark-green">Pilih Kursi</span>
        </nav>

        <div class="rounded-3xl border border-border-soft bg-white p-6 sm:p-8">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="font-display text-2xl font-bold text-dark-green">{{ $showtime->movie->title }}</h1>
                    <p class="mt-1 text-sm text-gray-soft">
                        {{ $showtime->studio->name }} · {{ $showtime->show_date->format('d M Y') }} · {{ \Carbon\Carbon::parse($showtime->start_time)->format('H:i') }} WIB
                    </p>
                </div>
                <p class="font-display text-lg font-bold text-dark-green">Rp {{ number_format($showtime->price, 0, ',', '.') }} <span class="text-xs font-medium text-gray-soft">/ kursi</span></p>
            </div>

            <div class="mb-8 flex items-center justify-center gap-6 text-xs">
                <span class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded bg-lime-accent"></span> Tersedia</span>
                <span class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded bg-yellow-300"></span> Diproses</span>
                <span class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded bg-red-400"></span> Terjual</span>
                <span class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded border-2 border-dark-green bg-dark-green/30"></span> Pilihanmu</span>
            </div>

            <div class="mb-10 rounded-2xl bg-dark-green/5 py-2 text-center text-sm font-semibold tracking-[0.3em] text-gray-soft">
                LAYAR
            </div>

            <div
                x-data="seatPicker(@js($seats), @js($showtime->price), @js(auth()->check()))"
                class="space-y-2"
            >
                <template x-for="(row, rowIndex) in rows" :key="rowIndex">
                    <div class="flex items-center justify-center gap-1.5 sm:gap-2">
                        <span class="w-5 text-center text-xs font-bold text-gray-soft" x-text="String.fromCharCode(64 + Number(rowIndex))"></span>
                        <template x-for="seat in row" :key="seat.id">
                            <button
                                type="button"
                                :disabled="seat.status === 'sold' || seat.status === 'locked'"
                                @click="toggle(seat)"
                                :title="seat.label"
                                class="h-7 w-7 rounded-lg text-[10px] font-bold transition sm:h-9 sm:w-9 sm:text-xs"
                                :class="{
                                    'bg-lime-accent text-dark-green hover:brightness-95 cursor-pointer': seat.status === 'available' && !selected[seat.id],
                                    'bg-yellow-300 text-dark-green/50 cursor-not-allowed': seat.status === 'locked',
                                    'bg-red-400 text-white/70 cursor-not-allowed': seat.status === 'sold',
                                    'bg-dark-green text-lime-accent ring-2 ring-lime-accent scale-110 cursor-pointer': selected[seat.id]
                                }"
                                x-text="seat.label"
                            ></button>
                        </template>
                        <span class="w-5 text-center text-xs font-bold text-gray-soft" x-text="String.fromCharCode(64 + Number(rowIndex))"></span>
                    </div>
                </template>

                <div class="mt-8 rounded-2xl bg-dark-green p-5 text-white">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs text-white/60">Kursi dipilih</p>
                            <p class="font-display text-lg font-bold text-lime-accent" x-text="selectedCount + ' kursi'"></p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-white/60">Total</p>
                            <p class="font-display text-xl font-bold text-lime-accent" x-text="'Rp ' + formatRupiah(total)"></p>
                        </div>
                        <a
                            :href="selectedCount > 0 ? '{{ route('showtimes.seats', $showtime) }}' : '#'"
                            :class="selectedCount > 0 ? 'bg-lime-accent text-dark-green hover:brightness-95' : 'bg-white/10 text-white/40 cursor-not-allowed'"
                            class="rounded-full px-6 py-3 font-semibold transition"
                        >
                            Lanjut ke Pembayaran
                        </a>
                    </div>
                </div>

                <p x-show="!isLoggedIn" class="mt-3 text-center text-sm text-gray-soft">
                    <a href="{{ route('login') }}" class="font-semibold text-dark-green underline decoration-lime-accent decoration-2 underline-offset-4">Masuk</a> untuk mengunci kursi dan melanjutkan pembayaran.
                </p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function seatPicker(seats, price, isLoggedIn) {
        return {
            rows: Object.values(seats),
            price,
            isLoggedIn,
            selected: {},
            get selectedCount() {
                return Object.keys(this.selected).filter((id) => this.selected[id]).length;
            },
            get total() {
                return this.selectedCount * this.price;
            },
            toggle(seat) {
                if (seat.status !== 'available') return;
                if (!this.isLoggedIn) {
                    window.location.href = '{{ route('login') }}';
                    return;
                }
                this.selected = { ...this.selected, [seat.id]: !this.selected[seat.id] };
            },
            formatRupiah(value) {
                return new Intl.NumberFormat('id-ID').format(value);
            },
        };
    }
</script>
@endpush