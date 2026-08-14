@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('breadcrumb', 'Ringkasan performa dan aktivitas bioskop hari ini.')

@section('content')
    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Dashboard</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ now()->translatedFormat('l, d F Y') }} &middot; Ringkasan real-time.
            </p>
        </div>
        <a href="{{ route('admin.showtimes.create') }}" class="w-fit rounded-full bg-dark-green px-5 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
            Tambah Jadwal Tayang
        </a>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @php
            $kpis = [
                ['label' => 'Pendapatan Hari Ini', 'value' => 'Rp ' . number_format($revenueToday, 0, ',', '.'), 'icon' => 'wallet', 'accent' => 'bg-lime-accent/20 text-dark-green'],
                ['label' => 'Pendapatan Bulan Ini', 'value' => 'Rp ' . number_format($revenueMonth, 0, ',', '.'), 'icon' => 'trending-up', 'accent' => 'bg-lime-accent/20 text-dark-green'],
                ['label' => 'Tiket Terjual', 'value' => number_format($ticketsSold, 0, ',', '.'), 'icon' => 'ticket', 'accent' => 'bg-lime-accent/20 text-dark-green'],
                ['label' => 'Booking Menunggu', 'value' => number_format($pendingCount, 0, ',', '.'), 'icon' => 'hourglass', 'accent' => 'bg-yellow-100 text-yellow-700'],
            ];
        @endphp
        @foreach ($kpis as $kpi)
            <div class="rounded-3xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="grid h-10 w-10 place-items-center rounded-xl {{ $kpi['accent'] }}">
                        <x-icon :name="$kpi['icon']" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-4 font-display text-xl font-bold leading-tight text-dark-green sm:text-2xl">{{ $kpi['value'] }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ $kpi['label'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
            <h2 class="font-display font-semibold text-dark-green">Pendapatan 7 Hari Terakhir</h2>
            <div class="mt-6 flex h-40 items-end justify-between gap-2">
                @foreach ($dailyRevenue as $day)
                    @php
                        $pct = max(round(($day['value'] / $maxDaily) * 100), 4);
                    @endphp
                    <div class="flex flex-1 flex-col items-center gap-2">
                        <span class="text-xs font-bold text-dark-green">Rp {{ number_format($day['value'], 0, ',', '.') }}</span>
                        <div class="flex h-28 w-full items-end justify-center">
                            <div class="w-full max-w-9 rounded-t-lg bg-dark-green transition-all" style="height: {{ $pct }}%"
                                title="{{ $day['date'] }} — Rp {{ number_format($day['value'], 0, ',', '.') }}"></div>
                        </div>
                        <span class="text-xs font-medium text-gray-500">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
            <h2 class="font-display font-semibold text-dark-green">Status Pemesanan</h2>
            <div class="mt-5 space-y-4">
                @php
                    $totalStatus = max($statusDistribution->sum(), 1);
                    $statusMeta = [
                        'paid' => ['LUNAS', 'bg-lime-accent'],
                        'pending' => ['MENUNGGU', 'bg-yellow-400'],
                        'expired' => ['KEDALUWARSA', 'bg-red-400'],
                        'cancelled' => ['DIBATALKAN', 'bg-gray-300'],
                    ];
                @endphp
                @foreach ($statusMeta as $key => [$label, $color])
                    @php $count = $statusDistribution->get($key, 0); $pct = round(($count / $totalStatus) * 100); @endphp
                    <div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-dark-green">{{ $label }}</span>
                            <span class="text-gray-500">{{ $count }} pesanan</span>
                        </div>
                        <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full {{ $color }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <div class="rounded-2xl bg-gray-50 p-4">
                    <p class="font-display text-xl font-bold text-dark-green">{{ $customers }}</p>
                    <p class="text-xs text-gray-500">Total Member</p>
                </div>
                <div class="rounded-2xl bg-gray-50 p-4">
                    <p class="font-display text-xl font-bold text-dark-green">{{ $topMovies->first()?->tickets_sold ?? 0 }}</p>
                    <p class="text-xs text-gray-500">Tiket Film Terlaris</p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-display font-semibold text-dark-green">Film Terlaris</h2>
            </div>
            @if ($topMovies->isEmpty())
                <p class="text-sm text-gray-500">Belum ada data penjualan.</p>
            @else
                <ol class="space-y-3">
                    @foreach ($topMovies as $movie)
                        <li class="flex items-center gap-3">
                            <span class="font-display text-sm font-bold text-gray-300">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-dark-green">{{ $movie->title }}</p>
                                <p class="text-xs text-gray-500">{{ $movie->tickets_sold }} tiket terjual</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-display font-semibold text-dark-green">Snack Terlaris</h2>
            </div>
            @if ($topSnacks->isEmpty())
                <p class="text-sm text-gray-500">Belum ada penjualan snack.</p>
            @else
                <ol class="space-y-3">
                    @foreach ($topSnacks as $snack)
                        <li class="flex items-center gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center overflow-hidden rounded-lg bg-gray-100 text-lg">
                                @if ($snack->image_url)
                                    <img src="{{ $snack->image_url }}" alt="{{ $snack->name }}" class="h-full w-full object-cover">
                                @else
                                    {{ $snack->emoji }}
                                @endif
                            </span>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-dark-green">{{ $snack->name }}</p>
                                <p class="text-xs text-gray-500">{{ $snack->qty_sold }} terjual</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>

    <div class="mt-6 rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-display font-semibold text-dark-green">Pemesanan Terbaru</h2>
            <a href="{{ route('admin.bookings.index') }}" class="text-sm font-semibold text-dark-green underline underline-offset-2">Lihat semua</a>
        </div>

        @if ($recentBookings->isEmpty())
            <p class="text-sm text-gray-500">Belum ada pemesanan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400">
                            <th class="pb-2 pr-4">Kode</th>
                            <th class="pb-2 pr-4">Pelanggan</th>
                            <th class="pb-2 pr-4">Film</th>
                            <th class="pb-2 pr-4">Waktu</th>
                            <th class="pb-2 pr-4 text-right">Total</th>
                            <th class="pb-2 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach ($recentBookings as $booking)
                            <tr>
                                <td class="py-3 pr-4 font-mono text-xs text-gray-500">{{ $booking->booking_code }}</td>
                                <td class="py-3 pr-4 font-medium text-dark-green">{{ $booking->user->name }}</td>
                                <td class="py-3 pr-4 text-gray-600">{{ $booking->showtime->movie->title }}</td>
                                <td class="py-3 pr-4 text-gray-500">{{ \Carbon\Carbon::parse($booking->showtime->show_date)->translatedFormat('d M') }} · {{ $booking->showtime->start_time }}</td>
                                <td class="py-3 pr-4 text-right font-medium text-dark-green">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                <td class="py-3 text-right">
                                    @php
                                        $badge = match ($booking->status) {
                                            'paid' => 'bg-lime-accent/20 text-dark-green',
                                            'pending' => 'bg-yellow-100 text-yellow-700',
                                            'expired' => 'bg-red-100 text-red-600',
                                            'cancelled' => 'bg-gray-100 text-gray-500',
                                            default => 'bg-gray-100 text-gray-500',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badge }}">{{ strtoupper($booking->status) }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
