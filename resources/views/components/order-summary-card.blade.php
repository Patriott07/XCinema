<div class="sticky top-6 lg:col-span-4">
    <div class="rounded-3xl bg-white p-5 sm:p-6 shadow-sm border border-gray-100">
        <div class="flex items-start gap-4">
            <img
                src="{{ $showtime->movie->poster_url ?? asset('images/placeholder-movie.jpg') }}"
                alt="{{ $showtime->movie->title }}"
                class="h-24 w-16 rounded-xl object-cover shrink-0"
            >
            <div class="flex-1 min-w-0">
                <h2 class="font-display font-bold text-dark-green truncate">{{ $showtime->movie->title }}</h2>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $showtime->studio->name }} &middot; Reguler 2D
                </p>
                <p class="mt-0.5 text-sm text-gray-500">
                    {{ \Carbon\Carbon::parse($showtime->show_date)->translatedFormat('l, d F Y') }} &middot; {{ \Carbon\Carbon::parse($showtime->start_time)->format('H:i') }} WIB
                </p>
            </div>
        </div>

        <div class="mt-4 rounded-xl bg-gray-50 px-4 py-3 text-center">
            <div class="flex items-center justify-center gap-2 text-sm font-medium text-dark-green">
                <x-icon name="clock" class="h-4 w-4" />
                <span>{{ \Carbon\Carbon::parse($showtime->start_time)->format('H:i') }}</span>
            </div>
        </div>

        <div class="mt-4 border-t border-gray-100 pt-4" x-data="orderSummary()" x-init="init(@js($showtime->price))">
            <div class="mb-4">
                <p class="text-sm text-gray-500">Kursi terpilih</p>
                <p class="mt-1 font-display font-semibold text-dark-green" x-text="selectedText"></p>
            </div>

            <div class="mb-4 space-y-2 text-sm">
                <div class="flex justify-between text-gray-600">
                    <span>Harga tiket</span>
                    <span x-text="formatRupiah(price)"></span>
                </div>
                <div class="flex justify-between text-gray-600">
                    <span>Jumlah</span>
                    <span x-text="selectedCount + ' kursi'"></span>
                </div>
                <div class="flex justify-between font-semibold text-dark-green border-t border-gray-100 pt-2">
                    <span>Subtotal</span>
                    <span x-text="formatRupiah(subtotal)"></span>
                </div>
            </div>

            <button
                type="button"
                @click="clearSelection()"
                class="w-full mb-3 rounded-full border border-gray-300 px-6 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50 transition disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="selectedCount === 0"
            >
                Hapus pilihan
            </button>

            <a
                :href="selectedCount > 0 ? checkoutUrl : '#'"
                class="block w-full rounded-full bg-[#062F28] px-6 py-3 text-center text-sm font-semibold text-white transition hover:bg-[#0a4239] disabled:opacity-50 disabled:cursor-not-allowed"
                :class="{ 'opacity-50 pointer-events-none': selectedCount === 0 }"
            >
                Lanjut ke Pembayaran
            </a>
        </div>
    </div>
</div>

<script>
    function orderSummary() {
        return {
            price: 0,
            selectedCount: 0,
            selectedLabels: [],
            selectedIds: [],
            checkoutUrl: '',
            init(price, checkoutUrl) {
                this.price = price;
                this.checkoutUrl = checkoutUrl;
                const stored = sessionStorage.getItem('selectedSeats');
                if (stored) {
                    const data = JSON.parse(stored);
                    this.selectedIds = data.ids || [];
                    this.selectedLabels = data.labels || [];
                    this.selectedCount = this.selectedIds.length;
                }
                this.syncFromAlpine();
            },
            syncFromAlpine() {
                if (window.seatBooking && window.seatBooking.selected) {
                    const alpineSel = window.seatBooking.selected;
                    this.selectedIds = Object.keys(alpineSel).filter(id => alpineSel[id]);
                    this.selectedLabels = this.selectedIds.map(id => {
                        const seat = window.seatBooking?.rows?.flat()?.find(s => s.id == id);
                        return seat?.label || '';
                    }).filter(Boolean);
                    this.selectedCount = this.selectedIds.length;
                    this.persist();
                }
            },
            get subtotal() {
                return this.selectedCount * this.price;
            },
            get selectedText() {
                if (this.selectedCount === 0) return 'Belum ada kursi dipilih';
                return this.selectedCount + ' kursi terpilih: ' + this.selectedLabels.join(', ');
            },
            clearSelection() {
                if (window.seatBooking) {
                    window.seatBooking.clearAll();
                }
                this.selectedIds = [];
                this.selectedLabels = [];
                this.selectedCount = 0;
                this.persist();
            },
            persist() {
                sessionStorage.setItem('selectedSeats', JSON.stringify({
                    ids: this.selectedIds,
                    labels: this.selectedLabels
                }));
            },
            formatRupiah(value) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
            }
        }
    }
</script>
