@extends('layouts.app')

@section('title', 'Pilih Kursi — ' . $showtime->movie->title)

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <nav class="mb-6 flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('movies.show', $showtime->movie->slug) }}" class="hover:text-dark-green flex items-center gap-1.5">
            <x-icon name="chevron-left" class="h-4 w-4" />
            Kembali ke detail film
        </a>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-8">
            <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100">
                <x-component:seat-legend />

                <x-component:screen-indicator />

                <div
                    x-data="seatBooking(@js($seats), @js($showtime->price), @js(auth()->check()), @js(route('api.showtimes.lock', $showtime)), @js(route('api.showtimes.release', $showtime)))"
                    class="space-y-2"
                    x-init="
                        window.seatBooking = this;
                        if (window.orderSummary) window.orderSummary.syncFromAlpine();
                    "
                >
                    <template x-for="(row, rowIndex) in rows" :key="rowIndex">
                        <div class="flex items-center justify-center gap-1.5">
                            <span class="w-7 text-center text-xs font-bold text-gray-500 select-none" x-text="String.fromCharCode(64 + Number(rowIndex) + 1)"></span>

                            <template x-for="seat in row" :key="seat.id">
                                <template x-if="seat">
                                    <button
                                        type="button"
                                        :disabled="seat.status === 'sold' || seat.status === 'locked'
                                            || (seat.status === 'available' && !isLoggedIn)"
                                        @click="toggle(seat)"
                                        :title="seat.label + ' - ' + seatStatusText(seat.status)"
                                        class="h-9 w-9 rounded-lg text-[10px] font-bold transition-all duration-200 select-none"
                                        :class="{
                                            'bg-gray-200 border border-gray-300 text-dark-green hover:bg-[#9FE870] hover:border-[#9FE870] cursor-pointer': seat.status === 'available' && !selected[seat.id] && isLoggedIn,
                                            'bg-[#9FE870] border-2 border-[#062F28] text-[#062F28] scale-110 shadow-lg cursor-pointer': selected[seat.id],
                                            'bg-gray-400 text-gray-600 cursor-not-allowed': seat.status === 'locked',
                                            'bg-orange-400 text-white cursor-not-allowed': seat.status === 'sold',
                                            'bg-gray-100 text-gray-400 cursor-not-allowed': seat.status === 'available' && !isLoggedIn,
                                        }"
                                        x-text="seat.label"
                                    ></button>
                                </template>
                                <template x-if="!seat">
                                    <div class="h-9 w-9"></div>
                                </template>
                            </template>

                            <span class="w-7 text-center text-xs font-bold text-gray-500 select-none" x-text="String.fromCharCode(64 + Number(rowIndex) + 1)"></span>
                        </div>
                    </template>

                    <p x-show="!isLoggedIn" class="mt-6 text-center text-sm text-gray-500">
                        <a href="{{ route('login') }}" class="font-semibold text-dark-green underline decoration-lime-accent decoration-2 underline-offset-4">Masuk</a> untuk memilih dan mengunci kursi.
                    </p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-4">
            <x-component:order-summary-card :showtime="$showtime" :checkout-url="route('booking.checkout', $showtime)" />
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function seatBooking(seats, price, isLoggedIn, lockUrl, releaseUrl) {
        return {
            rows: [],
            price,
            isLoggedIn,
            lockUrl,
            releaseUrl,
            selected: {},
            pendingLocks: new Set(),
            lockTimeouts: {},

            init() {
                this.buildRows(seats);
                this.restoreSelection();
            },

            buildRows(seatMap) {
                const sortedRows = Object.keys(seatMap).sort((a, b) => Number(a) - Number(b));
                this.rows = sortedRows.map(rowKey => {
                    const row = seatMap[rowKey];
                    const sortedCols = Object.keys(row).sort((a, b) => Number(a) - Number(b));
                    return sortedCols.map(colKey => row[colKey] || null);
                });
            },

            restoreSelection() {
                const stored = sessionStorage.getItem('selectedSeats');
                if (stored) {
                    try {
                        const data = JSON.parse(stored);
                        if (data.ids) {
                            data.ids.forEach(id => {
                                this.selected[id] = true;
                            });
                        }
                    } catch (e) {}
                }
            },

            get selectedCount() {
                return Object.keys(this.selected).filter(id => this.selected[id]).length;
            },

            get subtotal() {
                return this.selectedCount * this.price;
            },

            seatStatusText(status) {
                const map = { available: 'Tersedia', locked: 'Dikunci', sold: 'Terjual' };
                return map[status] || status;
            },

            async toggle(seat) {
                if (seat.status !== 'available' || !this.isLoggedIn) return;

                const seatId = seat.id;
                const currentlySelected = this.selected[seatId];

                if (currentlySelected) {
                    await this.releaseSeat(seatId);
                    this.selected = { ...this.selected, [seatId]: false };
                } else {
                    const success = await this.lockSeat(seatId);
                    if (success) {
                        this.selected = { ...this.selected, [seatId]: true };
                    }
                }
                this.persistSelection();
                if (window.orderSummary) window.orderSummary.syncFromAlpine();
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
                const ids = Object.keys(this.selected).filter(id => this.selected[id]);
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

                ids.forEach(id => {
                    this.selected[id] = false;
                });
                this.selected = { ...this.selected };
            },

            persistSelection() {
                const ids = Object.keys(this.selected).filter(id => this.selected[id]);
                const labels = ids.map(id => {
                    const seat = this.rows.flat().find(s => s && s.id == id);
                    return seat?.label || '';
                }).filter(Boolean);
                sessionStorage.setItem('selectedSeats', JSON.stringify({ ids, labels }));
            },

            formatRupiah(value) {
                return new Intl.NumberFormat('id-ID').format(value);
            },
        };
    }
</script>
@endpush
