@props(['pendingCount' => 0])

@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $name = auth()->user()->name;
@endphp

<header class="flex flex-wrap items-center gap-3 rounded-3xl bg-white p-4 shadow-sm sm:flex-nowrap">
    <button type="button" @click="sidebarOpen = true" class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl border border-border-soft text-dark-green lg:hidden">
        <x-icon name="menu" class="h-5 w-5" />
    </button>

    <div class="min-w-0">
        <h1 class="truncate font-display text-lg font-bold text-dark-green">{{ $greeting }}, <span class="text-[#0a4239]">{{ $name }}</span>!</h1>
        <p class="text-xs text-gray-soft">{{ now()->format('l, F j, Y') }}</p>
    </div>

    <form method="GET" action="{{ route('admin.bookings.index') }}" class="order-last w-full sm:order-none sm:w-auto sm:flex-1 sm:max-w-xs">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-soft" />
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari booking, film..."
                class="w-full rounded-full border border-stone-200 bg-white py-2.5 pl-11 pr-4 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
        </div>
    </form>

    <div class="ml-auto flex shrink-0 items-center gap-2">
        <a href="{{ route('admin.bookings.index', ['status' => 'pending']) }}" title="Lihat pesanan menunggu pembayaran"
            class="relative grid h-10 w-10 place-items-center rounded-full border border-stone-200 bg-white text-dark-green transition duration-200 hover:bg-ink active:scale-95">
            <x-icon name="bell" class="h-4 w-4" />
            @if ($pendingCount > 0)
                <span class="absolute -right-0.5 -top-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white">
                    {{ $pendingCount > 9 ? '9+' : $pendingCount }}
                </span>
            @endif
        </a>

        <a href="{{ route('admin.bookings.export', request()->only(['status', 'search'])) }}"
            class="hidden items-center gap-2 rounded-full border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-dark-green transition hover:bg-ink md:flex">
            <x-icon name="download" class="h-4 w-4" />
            Export Data
        </a>

        <span class="hidden items-center gap-2 rounded-full bg-[#9FE870]/20 px-4 py-2.5 text-sm font-semibold text-[#062F28] xl:flex">
            <span class="h-2 w-2 rounded-full bg-green-500"></span>
            All Systems Normal
        </span>
    </div>
</header>