<div class="flex h-full flex-col rounded-3xl bg-white p-6 shadow-sm min-h-[calc(100vh-2rem)]">
    <div class="flex items-center gap-3">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-dark-green font-display text-xl font-bold text-lime-accent">E</span>
        <div class="min-w-0">
            <p class="truncate font-display text-base font-bold text-dark-green">E-Cinema Admin</p>
            <p class="text-xs text-gray-soft">Kak Alam Tix Console</p>
        </div>
        <span class="ml-auto hidden rounded-full bg-lime-accent/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-dark-green xl:block">Admin</span>
    </div>

    <div class="mt-6 flex items-center gap-3 rounded-2xl border border-border-soft bg-ink p-3">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-dark-green font-display text-sm font-bold text-lime-accent">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </span>
        <div class="min-w-0">
            <p class="truncate text-sm font-bold text-dark-green">{{ auth()->user()->name }}</p>
            <p class="truncate text-xs text-gray-soft">Admin Account</p>
        </div>
    </div>

    <nav class="mt-6 flex-1 space-y-1.5">
        @php
            $nav = [
                ['route' => 'admin.dashboard', 'label' => 'Overview', 'icon' => 'layout-dashboard'],
                ['route' => 'admin.bookings.index', 'label' => 'Bookings & Tickets', 'icon' => 'ticket'],
                ['route' => 'admin.movies.index', 'label' => 'Movies (Films)', 'icon' => 'clapperboard'],
                ['route' => 'admin.showtimes.index', 'label' => 'Showtimes & Studios', 'icon' => 'calendar-days'],
                ['route' => 'admin.snacks.index', 'label' => 'Snacks & F&B', 'icon' => 'popcorn'],
                ['route' => 'admin.users.index', 'label' => 'Users', 'icon' => 'users'],
            ];
        @endphp

        @foreach ($nav as $item)
            <a href="{{ route($item['route']) }}"
                class="group flex items-center gap-3 rounded-full px-4 py-2.5 text-sm font-medium transition duration-200
                    {{ request()->routeIs($item['route'].'*') ? 'bg-[#9FE870] font-semibold text-[#062F28] shadow-sm' : 'text-gray-soft hover:bg-ink hover:text-dark-green' }}">
                <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0 transition group-hover:scale-110" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="mt-6 space-y-2 border-t border-border-soft pt-4">
        <a href="{{ route('home') }}"
            class="flex items-center gap-3 rounded-full px-4 py-2.5 text-sm font-medium text-gray-soft transition duration-200 hover:bg-ink hover:text-dark-green">
            <x-icon name="external-link" class="h-4 w-4 shrink-0" />
            Lihat Situs
        </a>
        <a href="{{ route('fnb.dashboard') }}"
            class="flex items-center gap-3 rounded-full px-4 py-2.5 text-sm font-medium text-gray-soft transition duration-200 hover:bg-ink hover:text-dark-green">
            <x-icon name="popcorn" class="h-4 w-4 shrink-0" />
            Loket F&amp;B
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="flex w-full items-center gap-3 rounded-full px-4 py-2.5 text-sm font-medium text-gray-soft transition duration-200 hover:bg-red-50 hover:text-red-600">
                <x-icon name="log-out" class="h-4 w-4 shrink-0" />
                Logout
            </button>
        </form>
    </div>
</div>