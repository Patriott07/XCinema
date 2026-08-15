@extends('layouts.app')

@section('title', 'Pilih Kursi — ' . $showtime->movie->title)
@section('main_class', 'max-w-7xl')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <nav class="mb-6 flex items-center gap-2 text-sm text-gray-500" data-aos="fade-up">
        <a href="{{ route('movies.show', $showtime->movie->slug) }}" class="hover:text-dark-green flex items-center gap-1.5">
            <x-icon name="chevron-left" class="h-4 w-4" />
            Kembali ke detail film
        </a>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-8" data-aos="fade-up" data-aos-delay="60">
            <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100">
                <x-seat-legend />
                <br>
                <x-screen-indicator />

                <div
                    x-data="seatBooking(@js($seats), @js($showtime->price), @js(auth()->check()), @js(route('api.showtimes.lock', $showtime)), @js(route('api.showtimes.release', $showtime)))"
                    class="space-y-2"
                >
                    <template x-for="(row, rowIndex) in rows" :key="rowIndex">
                        <div class="flex items-center justify-end gap-1.5">
                            <span class="w-7 text-center text-xs font-bold text-gray-500 select-none" x-text="String.fromCharCode(64 + Number(row.key))"></span>

                            <template x-for="(cell, cellIndex) in row.cells" :key="cellIndex">
                                <div class="flex shrink-0 items-center justify-center">
                                    <div
                                        x-show="cell.aisle"
                                        class="flex h-9 w-7 items-center justify-center"
                                        :title="'Jalan masuk'"
                                    >
                                        <span class="h-6 w-0.5 rounded-full bg-[#D7D9CE]"></span>
                                    </div>
                                    <button
                                        x-show="!cell.aisle && cell.seat"
                                        type="button"
                                        :disabled="!cell.seat || cell.seat.status === 'sold' || cell.seat.status === 'locked'
                                            || (cell.seat.status === 'available' && !isLoggedIn)"
                                        @click="toggle(cell.seat)"
                                        :title="cell.seat ? cell.seat.label + ' - ' + seatStatusText(cell.seat.status) : ''"
                                        class="h-9 w-9 rounded-lg text-[10px] font-bold transition-all duration-200 select-none"
                                        :class="{
                                            'bg-white border border-border-soft text-dark-green hover:bg-lime-accent/30 hover:border-lime-accent cursor-pointer': cell.seat && cell.seat.status === 'available' && !selected[cell.seat.id] && isLoggedIn,
                                            'bg-lime-accent border-2 border-dark-green text-dark-green scale-110 shadow-lg cursor-pointer': cell.seat && selected[cell.seat.id],
                                            'bg-[#E9E9E1] border border-dashed border-[#CFCFC5] text-gray-soft cursor-not-allowed': cell.seat && cell.seat.status === 'locked',
                                            'bg-dark-green text-lime-accent/70 cursor-not-allowed': cell.seat && cell.seat.status === 'sold',
                                            'bg-white/60 border border-border-soft text-gray-300 cursor-not-allowed': cell.seat && cell.seat.status === 'available' && !isLoggedIn,
                                        }"
                                        x-text="cell.seat ? cell.seat.label : ''"
                                    ></button>
                                    <div x-show="!cell.aisle && !cell.seat" class="h-9 w-9"></div>
                                </div>
                            </template>

                            <span class="w-7 text-center text-xs font-bold text-gray-500 select-none" x-text="String.fromCharCode(64 + Number(row.key))"></span>
                        </div>
                    </template>

                    <p x-show="!isLoggedIn" class="mt-6 text-center text-sm text-gray-500">
                        <a href="{{ route('login') }}" class="font-semibold text-dark-green underline decoration-lime-accent decoration-2 underline-offset-4">Masuk</a> untuk memilih dan mengunci kursi.
                    </p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-4" data-aos="fade-up" data-aos-delay="160">
            <x-order-summary-card :showtime="$showtime" :checkout-url="route('booking.checkout', $showtime)" />
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // PENTING: `Alpine.reactive` baru tersedia setelah bundle JS (Vite module)
    // selesai dimuat — module script berjalan SETELAH inline script di parsing.
    // Karena itu store dibuat secara LAZY di dalam init() komponen, bukan saat
    // script ini dibaca (jika dibuat di sini, `Alpine` masih undefined dan throw).
    window.SeatStore = null;

    function createSeatStore() {
        // Source of truth: semua state kursi & harga hidup di satu store reaktif.
        // Grid pengguna dan kartu ringkasan membaca store ini secara reaktif,
        // sehingga perubahan selalu tampil realtime di kedua sisi tanpa sinkron manual.
        return Alpine.reactive({
            rows: [],
            selected: {},
            selectedIds: [],
            selectedLabels: [],
            price: 0,
            isLoggedIn: false,
            lockUrl: '',
            releaseUrl: '',
            pendingLocks: new Set(),

            get selectedCount() {
                return this.selectedIds.length;
            },

            get subtotal() {
                return this.selectedCount * this.price;
            },

            init(seats, price, isLoggedIn, lockUrl, releaseUrl) {
                this.price = price;
                this.isLoggedIn = isLoggedIn;
                this.lockUrl = lockUrl;
                this.releaseUrl = releaseUrl;
                this.buildRows(seats);
                this.restoreSelection();
                this.syncDerived();
            },

            buildRows(seatMap) {
                const rows = Object.keys(seatMap).map(Number).sort((a, b) => b - a);
                const maxCol = rows.reduce((max, rowKey) => {
                    const cols = Object.keys(seatMap[rowKey]).map(Number);
                    return Math.max(max, ...cols);
                }, 0);

                // Kolom setelahnya akan diberi gap "jalan masuk" (aisle).
                const aisles = this.aisleColumns(maxCol);

                this.rows = rows.map(rowKey => {
                    const row = seatMap[rowKey];
                    const cells = [];
                    for (let c = 1; c <= maxCol; c++) {
                        cells.push({ seat: row[c] || null });
                        if (aisles.includes(c)) cells.push({ aisle: true });
                    }
                    return { key: rowKey, cells };
                });
            },

            // Posisi kolom yang setelahnya diberi aisle (jalan antar blok kursi).
            // Disesuaikan dengan jumlah kolom studio (15 → blok 4 | 7 | 4).
            aisleColumns(total) {
                if (total === 15) return [4, 11];
                if (total === 8) return [3, 5];
                return [Math.ceil(total / 3), Math.ceil((total * 2) / 3)];
            },

            restoreSelection() {
                const stored = sessionStorage.getItem('selectedSeats');
                if (stored) {
                    try {
                        const data = JSON.parse(stored);
                        const available = new Set(
                            this.rows.flatMap(r => r.cells)
                                .filter(c => c.seat && c.seat.status === 'available')
                                .map(c => String(c.seat.id))
                        );
                        if (data.ids) data.ids.forEach(id => {
                            if (available.has(String(id))) this.selected[id] = true;
                        });
                    } catch (e) {}
                }
            },

            seatStatusText(status) {
                const map = { available: 'Tersedia', locked: 'Dibooking', sold: 'Terisi' };
                return map[status] || status;
            },

            async toggle(seat) {
                if (!this.isLoggedIn) {
                    window.location.href = '/login';
                    return;
                }
                if (seat.status !== 'available') return;

                const seatId = seat.id;
                if (this.selected[seatId]) {
                    await this.releaseSeat(seatId);
                    this.selected = { ...this.selected, [seatId]: false };
                } else {
                    const ok = await this.lockSeat(seatId);
                    if (ok) this.selected = { ...this.selected, [seatId]: true };
                }
                this.syncDerived();
            },

            async lockSeat(seatId) {
                if (this.pendingLocks.has(seatId)) return false;
                this.pendingLocks.add(seatId);
                try {
                    const res = await fetch(this.lockUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ seat_ids: [seatId] }),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        alert(data.message || 'Gagal mengunci kursi');
                        return false;
                    }
                    return true;
                } catch (e) {
                    alert('Terjadi kesalahan jaringan');
                    return false;
                } finally {
                    this.pendingLocks.delete(seatId);
                }
            },

            async releaseSeat(seatId) {
                try {
                    await fetch(this.releaseUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ seat_ids: [seatId] }),
                    });
                } catch (e) {}
            },

            async clearAll() {
                const ids = this.selectedIds;
                if (ids.length === 0) return;
                try {
                    await fetch(this.releaseUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ seat_ids: ids }),
                    });
                } catch (e) {}
                const cleared = {};
                Object.keys(this.selected).forEach(id => { cleared[id] = false; });
                this.selected = cleared;
                this.syncDerived();
            },

            syncDerived() {
                const ids = Object.keys(this.selected).filter(id => this.selected[id]);
                this.selectedIds = ids;
                this.selectedLabels = ids.map(id => {
                    const cell = this.rows.flatMap(r => r.cells).find(c => c && c.seat && c.seat.id == id);
                    return cell?.seat?.label || '';
                }).filter(Boolean);
                sessionStorage.setItem('selectedSeats', JSON.stringify({ ids, labels: this.selectedLabels }));
            },
        });
    }

    // Buat store sekali saja (aman dipanggil dari komponen manapun).
    window.getSeatStore = function () {
        if (!window.SeatStore) window.SeatStore = createSeatStore();
        return window.SeatStore;
    };

    function seatBooking(seats, price, isLoggedIn, lockUrl, releaseUrl) {
        return {
            init() {
                window.getSeatStore().init(seats, price, isLoggedIn, lockUrl, releaseUrl);
            },
            get rows() { return window.getSeatStore().rows; },
            get selected() { return window.getSeatStore().selected; },
            get isLoggedIn() { return window.getSeatStore().isLoggedIn; },
            toggle(seat) { return window.getSeatStore().toggle(seat); },
            seatStatusText(status) { return window.getSeatStore().seatStatusText(status); },
        };
    }
</script>
@endpush
