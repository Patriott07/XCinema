@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3" data-aos="fade-up">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Dashboard Overview</h1>
            <p class="mt-1 text-sm text-gray-soft">Ringkasan performa dan aktivitas bioskop hari ini.</p>
        </div>
        <span class="rounded-full border border-border-soft bg-white px-4 py-1.5 text-xs font-semibold text-gray-soft">
            Terakhir diperbarui {{ now()->translatedFormat('H:i') }} WIB
        </span>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" x-data="dashboardCharts(@js($cashflowByStatus), @js($salesByFormat))">
        <div class="rounded-3xl bg-[#9FE870] p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md" data-aos="fade-up">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wide text-dark-green/70">Total Revenue</p>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-white/60 text-dark-green">
                    <x-icon name="wallet" class="h-4 w-4" />
                </span>
            </div>
            <p class="mt-3 font-display text-3xl font-bold text-dark-green">Rp {{ number_format($revenueToday, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs font-medium text-dark-green/70">{{ number_format($ticketsPaidToday, 0, ',', '.') }} tickets paid today</p>
        </div>

        <div class="rounded-3xl bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md" data-aos="fade-up" data-aos-delay="60">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wide text-gray-soft">Pending Orders</p>
                <span class="rounded-full bg-lime-accent/20 px-2.5 py-1 text-[10px] font-bold text-dark-green">{{ $pendingCount }} orders</span>
            </div>
            <p class="mt-3 font-display text-3xl font-bold text-dark-green">Rp {{ number_format($pendingAmount, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs font-medium text-gray-soft">waiting payment</p>
        </div>

        <div class="rounded-3xl bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md" data-aos="fade-up" data-aos-delay="120">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wide text-gray-soft">Expired / Cancelled</p>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-red-50 text-red-500">
                    <x-icon name="circle-x" class="h-4 w-4" />
                </span>
            </div>
            <p class="mt-3 font-display text-3xl font-bold text-dark-green">Rp {{ number_format($lostAmount, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs font-medium text-gray-soft">{{ number_format($lostCount, 0, ',', '.') }} tickets lost</p>
        </div>

        <div class="rounded-3xl bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md" data-aos="fade-up" data-aos-delay="180">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wide text-gray-soft">Now Showing</p>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-lime-accent/20 text-dark-green">
                    <x-icon name="clapperboard" class="h-4 w-4" />
                </span>
            </div>
            <p class="mt-3 font-display text-3xl font-bold text-dark-green">{{ $activeMovies }} <span class="text-base font-semibold text-gray-soft">Active Movies</span></p>
            <p class="mt-2 text-xs font-medium text-gray-soft">Average Studio Occupancy: {{ $avgOccupancy }}%</p>
        </div>

        <div class="xl:col-span-2" data-aos="fade-up" data-aos-delay="200">
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-lg font-bold text-dark-green">Ticket Sales Cashflow</h2>
                        <p class="text-xs text-gray-soft">Order value by real payment status</p>
                    </div>
                    <div class="flex items-center gap-3 text-xs font-semibold text-gray-soft">
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#062F28]"></span>Paid</span>
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#9FE870]"></span>Pending</span>
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#DC2626]"></span>Expired</span>
                    </div>
                </div>
                <div class="mt-4 h-64">
                    <canvas id="cashflowChart"></canvas>
                </div>
            </div>
        </div>

        <div data-aos="fade-up" data-aos-delay="260">
            <div class="flex h-full flex-col rounded-3xl bg-[#9FE870] p-6 shadow-sm" x-data="aiAssistant(@js($analytics))">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="font-display text-lg font-bold text-dark-green">AI Cinema Assistant</h2>
                        <p class="mt-1 text-xs font-medium text-dark-green/70">How can I assist you with your cinema performance?</p>
                    </div>
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-white/60 text-dark-green">
                        <x-icon name="sparkles" class="h-4 w-4" />
                    </span>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" @click="ask('Track Studio Occupancy')" class="flex items-center gap-1.5 rounded-full bg-white/70 px-3 py-1.5 text-xs font-semibold text-dark-green transition hover:bg-white active:scale-95">
                        <x-icon name="zap" class="h-3 w-3" /> Track Studio Occupancy
                    </button>
                    <button type="button" @click="ask('Detect Unsold Prime Seats')" class="flex items-center gap-1.5 rounded-full bg-white/70 px-3 py-1.5 text-xs font-semibold text-dark-green transition hover:bg-white active:scale-95">
                        <x-icon name="zap" class="h-3 w-3" /> Detect Unsold Prime Seats
                    </button>
                    <button type="button" @click="ask('Predict Weekend Revenue')" class="flex items-center gap-1.5 rounded-full bg-white/70 px-3 py-1.5 text-xs font-semibold text-dark-green transition hover:bg-white active:scale-95">
                        <x-icon name="zap" class="h-3 w-3" /> Predict Weekend Revenue
                    </button>
                </div>

                <div x-show="answer" x-transition class="mt-4 rounded-2xl bg-dark-green p-4 text-sm leading-relaxed text-white">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-lime-accent">
                        <x-icon name="sparkles" class="h-3.5 w-3.5" /> AI Assistant
                    </p>
                    <p class="mt-2" x-text="answer"></p>
                </div>

                <form @submit.prevent="respond()" class="mt-auto pt-5">
                    <div class="flex items-center gap-2 rounded-full bg-white/80 p-1.5 pl-4">
                        <input type="text" x-model="query" placeholder="Tanya tentang performa bioskop..."
                            class="w-full bg-transparent text-sm text-dark-green outline-none placeholder:text-dark-green/50" />
                        <button type="submit" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-dark-green text-lime-accent transition hover:opacity-90">
                            <x-icon name="send" class="h-4 w-4" />
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="xl:col-span-2" data-aos="fade-up" data-aos-delay="320">
            <div class="overflow-hidden rounded-3xl bg-white shadow-sm">
                <div class="flex items-center justify-between px-6 pt-6">
                    <div>
                        <h2 class="font-display text-lg font-bold text-dark-green">Recent Transactions</h2>
                        <p class="text-xs text-gray-soft">Transaksi tiket terbaru</p>
                    </div>
                    <a href="{{ route('admin.bookings.index') }}" class="rounded-full border border-border-soft px-4 py-1.5 text-xs font-semibold text-dark-green transition hover:bg-ink">
                        View All
                    </a>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-border-soft text-left text-[11px] font-bold uppercase tracking-wide text-gray-soft">
                                <th class="px-6 py-3">Invoice</th>
                                <th class="px-6 py-3">Movie / Seats</th>
                                <th class="px-6 py-3">Amount</th>
                                <th class="px-6 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-soft/60">
                            @foreach ($recentBookings as $booking)
                                <tr class="transition hover:bg-ink/60">
                                    <td class="px-6 py-3.5 font-mono text-xs text-gray-soft">{{ $booking->booking_code }}</td>
                                    <td class="px-6 py-3.5">
                                        <p class="font-semibold text-dark-green">{{ $booking->showtime?->movie?->title }}</p>
                                        <p class="text-xs text-gray-soft">{{ $booking->bookingSeats->pluck('seat_label')->implode(', ') ?: '—' }}</p>
                                    </td>
                                    <td class="px-6 py-3.5 font-semibold text-dark-green">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                    <td class="px-6 py-3.5">
                                        @php
                                            $badge = match ($booking->status) {
                                                'paid' => 'bg-[#9FE870]/25 text-[#062F28]',
                                                'pending' => 'bg-yellow-100 text-yellow-700',
                                                'expired' => 'bg-red-100 text-red-600',
                                                'cancelled' => 'bg-gray-100 text-gray-500',
                                                default => 'bg-gray-100 text-gray-500',
                                            };
                                        @endphp
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $badge }}">{{ $booking->status }}</span>
                                    </td>
                                </tr>
                            @endforeach
                            @if ($recentBookings->isEmpty())
                                <tr>
                                    <td colspan="4" class="px-6 py-14 text-center text-sm text-gray-soft">Belum ada transaksi.</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div data-aos="fade-up" data-aos-delay="380">
            <div class="rounded-3xl bg-white p-6 shadow-sm">
                <h2 class="font-display text-lg font-bold text-dark-green">Sales by Format</h2>
                <p class="text-xs text-gray-soft">Distribusi penjualan per jenis proyeksi</p>
                <div class="mt-4 h-56">
                    <canvas id="formatDonutChart"></canvas>
                </div>
                <div class="mt-4 space-y-2" id="donutLegend"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function aiAssistant(analytics) {
        const rupiah = (v) => 'Rp ' + new Intl.NumberFormat('id-ID').format(v);

        return {
            analytics,
            query: '',
            answer: '',

            ask(phrase) {
                this.query = phrase;
                this.respond();
            },

            respond() {
                const q = this.query.toLowerCase();
                const a = this.analytics;

                if (q.includes('okupansi') || q.includes('occupancy') || q.includes('studio')) {
                    this.answer = 'Rata-rata okupansi studio untuk jadwal mendatang adalah ' + a.avg_occupancy + '%. Saat ini ada ' + a.active_movies + ' film tayang (Now Showing).';
                } else if (q.includes('prime') || q.includes('kursi') || q.includes('unsold') || q.includes('terjual')) {
                    this.answer = 'Masih ada sekitar ' + a.unsold_prime_seats + ' kursi prime (baris/tengah) yang belum terisi untuk jadwal mendatang. Pertimbangkan promosi untuk mengisinya.';
                } else if (q.includes('weekend') || q.includes('prediksi') || q.includes('pendapatan') || q.includes('revenue')) {
                    this.answer = 'Estimasi pendapatan akhir pekan: ' + rupiah(a.weekend_projection) + ' (rata-rata 7 hari terakhir × 1.35). Pendapatan hari ini: ' + rupiah(a.revenue_today) + '.';
                } else if (q.includes('pending') || q.includes('menunggu')) {
                    this.answer = 'Terdapat ' + a.pending_count + ' pesanan menunggu pembayaran senilai ' + rupiah(a.pending_amount) + '. Ingatkan pelanggan sebelum batas 15 menit.';
                } else if (q.trim() === '') {
                    this.answer = 'Pilih salah satu pertanyaan cepat di atas, atau ketik pertanyaan tentang okupansi, kursi, pendapatan, atau pesanan pending.';
                } else {
                    this.answer = 'Saya dapat membantu analisis: okupansi studio, kursi prime yang belum terjual, prediksi pendapatan weekend, dan status pesanan pending. Coba gunakan kata kunci tersebut.';
                }
            },
        };
    }

    function dashboardCharts(cashflow, formats) {
        return {
            init() {
                const bg = getComputedStyle(document.documentElement);

                if (window.Chart) {
                    new Chart(document.getElementById('cashflowChart'), {
                        type: 'bar',
                        data: {
                            labels: cashflow.map((d) => d.label),
                            datasets: [{
                                data: cashflow.map((d) => d.value),
                                backgroundColor: ['#062F28', '#9FE870', '#DC2626'],
                                borderRadius: 12,
                                barPercentage: 0.55,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: { color: '#E3E5DC' },
                                    ticks: {
                                        color: '#787878',
                                        callback: (v) => v >= 1000000 ? 'Rp ' + (v / 1000000) + 'jt' : 'Rp ' + v,
                                    },
                                },
                                x: {
                                    grid: { display: false },
                                    ticks: { color: '#062F28', font: { weight: 'bold' } },
                                },
                            },
                        },
                    });

                    const donut = new Chart(document.getElementById('formatDonutChart'), {
                        type: 'doughnut',
                        data: {
                            labels: formats.map((d) => d.label),
                            datasets: [{
                                data: formats.map((d) => d.value),
                                backgroundColor: ['#062F28', '#9FE870', '#787878'],
                                borderWidth: 0,
                                hoverOffset: 6,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '68%',
                            plugins: { legend: { display: false } },
                        },
                    });
                }

                const legend = document.getElementById('donutLegend');
                const total = formats.reduce((s, d) => s + d.value, 0) || 1;
                const colors = ['#062F28', '#9FE870', '#787878'];
                formats.forEach((d, i) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between text-xs';
                    row.innerHTML =
                        '<span class="flex items-center gap-2 font-semibold text-dark-green">' +
                        '<span class="h-2.5 w-2.5 rounded-full" style="background:' + colors[i % 3] + '"></span>' +
                        d.label + '</span>' +
                        '<span class="font-medium text-gray-soft">' + Math.round(d.value / total * 100) + '% · Rp ' +
                        new Intl.NumberFormat('id-ID').format(d.value) + '</span>';
                    legend.appendChild(row);
                });
            },
        };
    }
</script>
@endpush