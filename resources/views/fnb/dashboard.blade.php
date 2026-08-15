@extends('layouts.app')

@section('title', 'Loket F&B')

@section('main_class', 'max-w-6xl')

@section('content')
    <div x-data="fnbDashboard(@js($orders), @js($stats))" class="space-y-6">

        <div class="flex flex-wrap items-end justify-between gap-3" data-aos="fade-up">
            <div>
                <h1 class="flex items-center gap-2 font-display text-2xl font-bold text-dark-green">
                    <x-icon name="popcorn" class="h-6 w-6 text-dark-green" />
                    Loket F&amp;B
                </h1>
                <p class="mt-1 text-sm text-gray-soft">Pesanan makanan pelanggan — cari kode, serahkan, tandai selesai.</p>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative">
                    <button type="button" @click="notifOpen = !notifOpen"
                        class="relative grid h-11 w-11 place-items-center rounded-full border border-stone-200 bg-white text-dark-green transition hover:bg-ink active:scale-95">
                        <x-icon name="bell" class="h-5 w-5" />
                        <span x-show="stats.waiting > 0"
                            class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white"
                            x-text="stats.waiting > 99 ? '99+' : stats.waiting"></span>
                    </button>
                    <div x-show="notifOpen" x-cloak x-transition
                        class="absolute right-0 top-14 w-72 overflow-hidden rounded-3xl border border-border-soft bg-white shadow-xl">
                        <div class="border-b border-border-soft bg-ink px-4 py-3">
                            <p class="text-xs font-bold uppercase tracking-wide text-gray-soft">Notifikasi</p>
                        </div>
                        <div class="max-h-72 overflow-y-auto divide-y divide-border-soft/60">
                            <template x-for="order in orders.filter(o => o.status === 'waiting').slice(0, 8)" :key="order.id">
                                <button type="button" @click="open(order); notifOpen = false"
                                    class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-ink">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-lime-accent/20 text-dark-green">
                                        <x-icon name="shopping-bag" class="h-4 w-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate font-mono text-sm font-bold text-dark-green" x-text="order.code"></span>
                                        <span class="block truncate text-xs text-gray-soft" x-text="order.customer_name + ' · ' + order.items.length + ' item'"></span>
                                    </span>
                                </button>
                            </template>
                            <p x-show="orders.filter(o => o.status === 'waiting').length === 0"
                                class="px-4 py-6 text-center text-sm text-gray-soft">Belum ada pesanan menunggu.</p>
                        </div>
                    </div>
                </div>
                <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-full border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-dark-green transition hover:bg-ink active:scale-95">
                    <x-icon name="home" class="h-4 w-4" />
                    <span class="hidden sm:inline">Kembali ke Beranda</span>
                </a>
            </div>
        </div>

        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between" data-aos="fade-up" data-aos-delay="60">
            <div class="flex gap-1 overflow-x-auto rounded-full border border-border-soft bg-white p-1">
                <button type="button" @click="filter = 'waiting'"
                    class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition" :class="filter === 'waiting' ? 'bg-[#9FE870] text-[#062F28]' : 'text-gray-soft hover:text-dark-green'">
                    Menunggu <span class="ml-1 font-bold" x-text="stats.waiting"></span>
                </button>
                <button type="button" @click="filter = 'completed'"
                    class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition" :class="filter === 'completed' ? 'bg-[#9FE870] text-[#062F28]' : 'text-gray-soft hover:text-dark-green'">
                    Selesai <span class="ml-1 font-bold" x-text="stats.completed"></span>
                </button>
                <button type="button" @click="filter = 'all'"
                    class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition" :class="filter === 'all' ? 'bg-[#9FE870] text-[#062F28]' : 'text-gray-soft hover:text-dark-green'">
                    Semua <span class="ml-1 font-bold" x-text="stats.total"></span>
                </button>
            </div>

            <div class="relative w-full lg:max-w-sm">
                <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-soft" />
                <input type="text" x-model="search" @input="onSearch()" placeholder="Cari kode ambil (FM-...) atau nama pelanggan..."
                    class="w-full rounded-full border border-stone-200 bg-white py-2.5 pl-11 pr-4 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                <span x-show="search" @click="search = ''; load()" class="absolute right-4 top-1/2 grid h-6 w-6 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-ink text-gray-soft transition hover:text-dark-green">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </span>
            </div>
        </div>

        <div x-show="!selected" x-cloak>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="order in orders" :key="order.id">
                    <button type="button" @click="open(order)"
                        class="group flex items-center justify-between gap-3 rounded-3xl border border-border-soft bg-white p-4 text-left shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md active:scale-[0.98]" data-aos="fade-up">
                        <div class="min-w-0">
                            <p class="font-mono text-lg font-bold text-dark-green" x-text="order.code"></p>
                            <p class="truncate text-sm font-semibold text-dark-green" x-text="order.customer_name"></p>
                            <p class="text-xs text-gray-soft" x-text="order.items.map(i => i.name + ' ×' + i.qty).join(', ')"></p>
                            <p class="mt-1 text-xs text-gray-soft" x-text="order.paid_at"></p>
                        </div>
                        <div class="shrink-0 text-right">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase"
                                :class="order.status === 'waiting' ? 'bg-yellow-100 text-yellow-700' : 'bg-[#9FE870]/25 text-[#062F28]'"
                                x-text="order.status === 'waiting' ? 'Menunggu' : 'Selesai'"></span>
                            <p class="mt-2 font-display text-sm font-bold text-dark-green" x-text="formatRupiah(order.snack_total)"></p>
                        </div>
                    </button>
                </template>
            </div>

            <div x-show="orders.length === 0" x-transition
                class="mt-4 rounded-3xl border border-dashed border-border-soft bg-white p-12 text-center">
                <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-ink">
                    <x-icon name="search-x" class="h-6 w-6 text-gray-soft" />
                </span>
                <p class="font-display text-lg font-bold text-dark-green">Tidak ada pesanan</p>
                <p class="mt-1 text-sm text-gray-soft" x-text="search ? 'Tidak ditemukan pesanan dengan kata kunci tersebut.' : 'Belum ada pesanan pada filter ini.'"></p>
            </div>
        </div>

        <div x-show="selected" x-cloak x-transition class="mx-auto max-w-2xl">
            <div class="overflow-hidden rounded-3xl border border-border-soft bg-white shadow-sm" data-aos="fade-up">
                <div class="flex items-center justify-between gap-3 border-b border-border-soft bg-dark-green px-6 py-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-lime-accent">Kode Ambil</p>
                        <p class="font-mono text-2xl font-bold text-white" x-text="selected.code"></p>
                    </div>
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase"
                        :class="selected.status === 'waiting' ? 'bg-yellow-100 text-yellow-700' : 'bg-[#9FE870]/25 text-[#062F28]'"
                        x-text="selected.status === 'waiting' ? 'Menunggu' : 'Selesai'"></span>
                </div>

                <div class="space-y-5 p-6">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl bg-ink p-4">
                            <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-gray-soft">
                                <x-icon name="user" class="h-3.5 w-3.5" /> Penerima
                            </p>
                            <p class="mt-1 font-semibold text-dark-green" x-text="selected.customer_name"></p>
                            <p class="text-xs text-gray-soft" x-text="selected.customer_phone"></p>
                        </div>
                        <div class="rounded-2xl bg-ink p-4">
                            <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-gray-soft">
                                <x-icon name="clapperboard" class="h-3.5 w-3.5" /> Film
                            </p>
                            <p class="mt-1 font-semibold text-dark-green" x-text="selected.movie_title"></p>
                            <p class="text-xs text-gray-soft" x-text="'Booking ' + selected.booking_code"></p>
                        </div>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-bold uppercase tracking-wide text-gray-soft">Menu Dipesan</p>
                        <div class="divide-y divide-border-soft/60 rounded-2xl border border-border-soft">
                            <template x-for="(item, i) in selected.items" :key="i">
                                <div class="flex items-center justify-between gap-3 px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-lime-accent/20 font-display text-sm font-bold text-dark-green" x-text="item.qty"></span>
                                        <p class="text-sm font-semibold text-dark-green" x-text="item.name"></p>
                                    </div>
                                    <p class="text-sm font-semibold text-dark-green" x-text="formatRupiah(item.price * item.qty)"></p>
                                </div>
                            </template>
                        </div>
                        <div class="mt-3 flex items-center justify-between rounded-2xl bg-dark-green px-4 py-3">
                            <p class="text-sm font-bold text-lime-accent">Total Makanan</p>
                            <p class="font-display text-base font-bold text-white" x-text="formatRupiah(selected.snack_total)"></p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row-reverse">
                        <button type="button" @click="complete()" :disabled="busy || selected.status === 'completed'"
                            class="flex flex-1 items-center justify-center gap-2 rounded-full bg-dark-green px-6 py-3 text-sm font-bold text-lime-accent transition hover:opacity-90 active:scale-95 disabled:opacity-50">
                            <x-icon name="check" class="h-4 w-4" />
                            <span x-show="!busy && selected.status !== 'completed'" x-text="'Pesanan Selesai'"></span>
                            <span x-show="busy">Memproses...</span>
                            <span x-show="!busy && selected.status === 'completed'">Sudah Selesai</span>
                        </button>
                        <button type="button" @click="back()"
                            class="flex flex-1 items-center justify-center gap-2 rounded-full border border-stone-200 px-6 py-3 text-sm font-semibold text-dark-green transition hover:bg-ink active:scale-95">
                            <x-icon name="chevron-left" class="h-4 w-4" />
                            Kembali ke Daftar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div x-show="notif" x-cloak x-transition
            class="fixed bottom-5 left-1/2 z-[70] flex w-[calc(100%-2rem)] max-w-md -translate-x-1/2 items-center gap-3 rounded-2xl bg-dark-green px-4 py-3 text-white shadow-2xl">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-lime-accent text-dark-green">
                <x-icon name="bell-ring" class="h-4 w-4" />
            </span>
            <p class="flex-1 text-sm font-semibold" x-text="notif"></p>
            <button type="button" @click="notif = null" class="grid h-7 w-7 place-items-center rounded-full text-white/60 transition hover:bg-white/10">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function fnbDashboard(initialOrders, initialStats) {
        return {
            orders: initialOrders || [],
            stats: initialStats || { waiting: 0, completed: 0, total: 0 },
            filter: 'waiting',
            search: '',
            searchDebounce: null,
            selected: null,
            notifOpen: false,
            busy: false,
            notif: null,
            notifTimer: null,
            pollTimer: null,
            csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
            listUrl: '{{ route('fnb.orders') }}',
            completeUrl: '{{ route('fnb.orders.complete', ':id') }}',

            init() {
                this.$watch('filter', () => this.load());
                this.pollTimer = setInterval(() => this.load(true), 8000);
            },

            destroy() {
                clearInterval(this.pollTimer);
            },

            onSearch() {
                clearTimeout(this.searchDebounce);
                this.searchDebounce = setTimeout(() => this.load(), 400);
            },

            async load(silent = false) {
                const params = new URLSearchParams({ status: this.filter, search: this.search });
                try {
                    const res = await fetch(this.listUrl + '?' + params.toString(), { headers: { Accept: 'application/json' } });
                    const data = await res.json();
                    const prevWaiting = this.stats.waiting;
                    this.orders = data.orders;
                    this.stats = data.stats;
                    if (silent && data.stats.waiting > prevWaiting) {
                        this.showNotif('Pesanan baru masuk — ' + (data.stats.waiting - prevWaiting) + ' pesanan menunggu pengambilan!');
                    }
                } catch (e) {}
            },

            open(order) {
                this.selected = order;
                this.notifOpen = false;
            },

            back() {
                this.selected = null;
            },

            async complete() {
                if (!this.selected || this.busy) return;
                this.busy = true;
                try {
                    const res = await fetch(this.completeUrl.replace(':id', this.selected.id), {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.showNotif(data.message || 'Pesanan selesai.');
                        this.back();
                        await this.load();
                    }
                } catch (e) {
                    this.showNotif('Gagal memproses. Coba lagi.');
                } finally {
                    this.busy = false;
                }
            },

            showNotif(message) {
                this.notif = message;
                clearTimeout(this.notifTimer);
                this.notifTimer = setTimeout(() => (this.notif = null), 4000);
            },

            formatRupiah(v) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format((v || 0));
            },
        };
    }
</script>
@endpush