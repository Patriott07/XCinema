@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <section class="overflow-hidden rounded-3xl bg-dark-green" data-aos="fade-up">
        <div class="grid gap-8 p-8 sm:p-12 lg:grid-cols-[1.4fr_1fr] lg:items-center">
            <div class="flex flex-col gap-4">
                <span class="w-fit rounded-full bg-lime-accent px-3 py-1 text-xs font-bold text-dark-green">Now Showing</span>
                <h1 class="font-display text-4xl font-bold leading-tight text-white sm:text-5xl">
                    Pengalaman Nonton <span class="text-lime-accent">Real-Time</span> di Genggamanmu.
                </h1>
                <p class="max-w-lg text-white/80">
                    Pilih kursi favoritmu, bayar online, dan terima tiket digital langsung ke email — tanpa antre.
                </p>
                @auth
                    <a href="#now-showing" class="w-fit rounded-full bg-lime-accent px-6 py-3 font-semibold text-dark-green transition hover:brightness-95 active:scale-95">
                        Pilih Film Sekarang
                    </a>
                @else
                    <a href="{{ route('register') }}" class="w-fit rounded-full bg-lime-accent px-6 py-3 font-semibold text-dark-green transition hover:brightness-95 active:scale-95">
                        Daftar & Mulai Nonton
                    </a>
                @endauth
            </div>

            <div class="hidden justify-end lg:flex">
                <div class="rounded-3xl bg-white/5 p-6 ring-1 ring-white/10">
                    <div class="mb-3 flex items-center gap-2 text-sm font-semibold text-lime-accent">
                        <x-icon name="clapperboard" class="h-4 w-4" />
                        Featured
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        @foreach ($nowShowing->take(6) as $movie)
                            <a href="{{ route('movies.show', $movie->slug) }}" class="block">
                                <div class="aspect-[2/3] overflow-hidden rounded-xl bg-white/10">
                                    @if ($movie->poster_url)
                                        <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="grid h-full w-full place-items-center font-display text-xl font-bold text-lime-accent">
                                            {{ strtoupper(substr($movie->title, 0, 1)) }}
                                        </div>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4" data-aos="fade-up" data-aos-delay="100">
        @foreach ([
            ['value' => $stats['movies'], 'label' => 'Film Tersedia', 'icon' => 'clapperboard'],
            ['value' => $stats['studios'], 'label' => 'Studio', 'icon' => 'monitor-play'],
            ['value' => number_format($stats['seats'], 0, ',', '.'), 'label' => 'Kursi', 'icon' => 'armchair'],
            ['value' => number_format($stats['bookings'], 0, ',', '.'), 'label' => 'Tiket Terjual', 'icon' => 'ticket'],
        ] as $i => $stat)
            <div class="flex items-center gap-3 rounded-3xl border border-gray-100 bg-white p-4 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md" data-aos="fade-up" data-aos-delay="{{ 150 + $i * 60 }}">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-lime-accent/20">
                    <x-icon :name="$stat['icon']" class="h-5 w-5 text-dark-green" />
                </span>
                <div>
                    <p class="font-display text-xl font-bold leading-none text-dark-green">{{ $stat['value'] }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ $stat['label'] }}</p>
                </div>
            </div>
        @endforeach
    </section>

    <section id="now-showing" class="mt-12 scroll-mt-24" data-aos="fade-up">
        <div class="mb-6 flex items-end justify-between">
            <div>
                <h2 class="font-display text-2xl font-bold text-dark-green sm:text-3xl">Now Showing</h2>
                <p class="mt-1 text-sm text-gray-soft">Film yang sedang tayang di bioskop kami.</p>
            </div>
        </div>

        @if ($nowShowing->isEmpty())
            <div class="rounded-3xl border border-dashed border-border-soft bg-white p-12 text-center">
                <p class="text-gray-soft">Belum ada film yang tayang. Silakan cek kembali nanti.</p>
            </div>
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-4">
                @foreach ($nowShowing as $movie)
                    <x-movie-card :movie="$movie" />
                @endforeach
            </div>
        @endif
    </section>

    @if ($upcoming->isNotEmpty())
        <section id="upcoming" class="mt-12 scroll-mt-24" data-aos="fade-up">
            <div class="mb-6">
                <h2 class="font-display text-2xl font-bold text-dark-green sm:text-3xl">Upcoming</h2>
                <p class="mt-1 text-sm text-gray-soft">Segera hadir di layar lebar.</p>
            </div>

            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-4">
                @foreach ($upcoming as $movie)
                    <x-movie-card :movie="$movie" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($snacks->isNotEmpty())
        <section id="snacks" class="mt-12 scroll-mt-24" data-aos="fade-up">
            <div class="rounded-3xl bg-dark-green p-6 sm:p-8">
                <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-lime-accent/15 px-3 py-1 text-xs font-bold text-lime-accent">
                            <x-icon name="popcorn" class="h-4 w-4" />
                            F&amp;B
                        </span>
                        <h2 class="mt-3 font-display text-2xl font-bold text-white sm:text-3xl">Pesan Snack Sekalian</h2>
                        <p class="mt-1 text-sm text-white/70">Tambahkan ke pesanan dan ambil di kounter dengan kode — tanpa antre.</p>
                    </div>
                    <a href="#now-showing" class="w-fit shrink-0 rounded-full bg-lime-accent px-5 py-2.5 text-sm font-bold text-dark-green transition hover:brightness-95 active:scale-95">
                        Pesan Bersama Tiket
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ($snacks as $snack)
                        <a href="{{ route('home') }}#now-showing" class="group rounded-2xl bg-white/5 p-3 ring-1 ring-white/10 transition hover:bg-white/10">
                            <div class="h-28 overflow-hidden rounded-xl bg-white/10">
                                @if ($snack->image_url)
                                    <img src="{{ $snack->image_url }}" alt="{{ $snack->name }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    <div class="grid h-full w-full place-items-center text-3xl">{{ $snack->emoji }}</div>
                                @endif
                            </div>
                            <p class="mt-3 text-sm font-semibold text-white">{{ $snack->name }}</p>
                            <p class="mt-1 text-sm font-bold text-lime-accent">Rp {{ number_format($snack->price, 0, ',', '.') }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="mt-12" data-aos="fade-up">
        <div class="mb-8 text-center">
            <h2 class="font-display text-2xl font-bold text-dark-green sm:text-3xl">Cara Memesan</h2>
            <p class="mt-1 text-sm text-gray-soft">Tiga langkah mudah dari sofa Anda.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ([
                ['step' => '01', 'icon' => 'calendar-check', 'title' => 'Pilih Film & Jadwal', 'desc' => 'Tentukan film, studio, dan jam tayang favorit Anda.'],
                ['step' => '02', 'icon' => 'armchair', 'title' => 'Pilih Kursi & Snack', 'desc' => 'Pilih kursi favorit, tambahkan popcorn dan minuman, lalu lanjut ke pembayaran.'],
                ['step' => '03', 'icon' => 'mail-check', 'title' => 'Bayar & Terima Tiket', 'desc' => 'Bayar online dengan aman. Tiket digital + kode ambil makanan masuk ke email Anda.'],
            ] as $i => $how)
                <div class="relative rounded-3xl border border-gray-100 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md" data-aos="fade-up" data-aos-delay="{{ $i * 80 }}">
                    <span class="font-display text-4xl font-bold text-lime-accent/30">{{ $how['step'] }}</span>
                    <span class="mt-3 grid h-10 w-10 place-items-center rounded-xl bg-lime-accent/20">
                        <x-icon :name="$how['icon']" class="h-5 w-5 text-dark-green" />
                    </span>
                    <h3 class="mt-4 font-display text-lg font-bold text-dark-green">{{ $how['title'] }}</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ $how['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mt-12" data-aos="fade-up">
        <div class="mb-8 text-center">
            <h2 class="font-display text-2xl font-bold text-dark-green sm:text-3xl">Kenapa E-Cinema?</h2>
            <p class="mt-1 text-sm text-gray-soft">Pengalaman menonton yang lebih modern dan tanpa drama.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['icon' => 'zap', 'title' => 'Real-Time', 'desc' => 'Status kursi selalu terbaru. Kursi yang sudah dipesan orang lain langsung terkunci.'],
                ['icon' => 'shield-check', 'title' => 'Bayar Aman', 'desc' => 'Pembayaran online terverifikasi. Transaksi otomatis kedaluwarsa jika tidak diselesaikan.'],
                ['icon' => 'mail', 'title' => 'Tiket Digital', 'desc' => 'Tiket PDF langsung ke email Anda. Tampilkan dari ponsel saat masuk — tanpa cetak.'],
                ['icon' => 'cup-soda', 'title' => 'Snack Tanpa Antre', 'desc' => 'Pre-order makanan, ambil dengan kode khusus di kounter. Selesai, kembali nonton.'],
            ] as $i => $feature)
                <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md" data-aos="fade-up" data-aos-delay="{{ $i * 80 }}">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-dark-green">
                        <x-icon :name="$feature['icon']" class="h-5 w-5 text-lime-accent" />
                    </span>
                    <h3 class="mt-4 font-display text-base font-bold text-dark-green">{{ $feature['title'] }}</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ $feature['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mt-12" data-aos="fade-up">
        <div class="relative overflow-hidden rounded-3xl bg-lime-accent p-8 sm:p-12">
            <div class="relative z-10 flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold text-dark-green sm:text-3xl">Siap Nonton Film Favoritmu?</h2>
                    <p class="mt-1 text-sm font-medium text-dark-green/70">Pilih kursi dari sekarang, jangan sampai kehabisan.</p>
                </div>
                @auth
                    <a href="#now-showing" class="shrink-0 rounded-full bg-dark-green px-6 py-3 font-semibold text-lime-accent transition hover:opacity-90 active:scale-95">
                        Pilih Film Sekarang
                    </a>
                @else
                    <a href="{{ route('register') }}" class="shrink-0 rounded-full bg-dark-green px-6 py-3 font-semibold text-lime-accent transition hover:opacity-90 active:scale-95">
                        Daftar & Mulai Nonton
                    </a>
                @endauth
            </div>
        </div>
    </section>
@endsection