@extends('layouts.admin')

@section('title', 'Kelola Menu Snack')

@section('breadcrumb', 'Kelola menu makanan dan minuman yang ditampilkan di halaman checkout.')

@section('content')
    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between" data-aos="fade-up">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Menu Snack</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $snacks->count() }} menu terdaftar.</p>
        </div>
        <a href="{{ route('admin.snacks.create') }}" class="w-fit rounded-full bg-dark-green px-5 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
            Tambah Menu
        </a>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach ($snacks as $snack)
            <div class="flex flex-col rounded-3xl border border-gray-100 bg-white p-4 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md" data-aos="fade-up" data-aos-delay="{{ $loop->index * 40 }}">
                <div class="relative h-36 w-full overflow-hidden rounded-2xl bg-gray-100">
                    @if ($snack->image_url)
                        <img src="{{ $snack->image_url }}" alt="{{ $snack->name }}" class="h-full w-full object-cover">
                    @else
                        <div class="grid h-full w-full place-items-center text-4xl">{{ $snack->emoji ?? '🍴' }}</div>
                    @endif
                    @if (! $snack->is_active)
                        <span class="absolute right-2 top-2 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-bold text-gray-500">Nonaktif</span>
                    @endif
                </div>

                <div class="flex flex-1 flex-col pt-3">
                    <p class="font-semibold text-dark-green">{{ $snack->name }}</p>
                    <p class="mt-0.5 line-clamp-2 text-xs text-gray-500">{{ $snack->description }}</p>
                    <p class="mt-2 font-display text-base font-bold text-dark-green">Rp {{ number_format($snack->price, 0, ',', '.') }}</p>

                    <div class="mt-3 flex items-center gap-2 border-t border-gray-50 pt-3">
                        <a href="{{ route('admin.snacks.edit', $snack) }}" class="flex-1 rounded-full border border-gray-200 px-3 py-1.5 text-center text-xs font-semibold text-dark-green transition hover:bg-dark-green hover:text-lime-accent">Edit</a>
                        <form method="POST" action="{{ route('admin.snacks.destroy', $snack) }}" onsubmit="return confirm('Hapus menu {{ $snack->name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-full border border-red-100 px-3 py-1.5 text-xs font-semibold text-red-500 transition hover:bg-red-500 hover:text-white">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($snacks->isEmpty())
        <div class="rounded-3xl border border-dashed border-gray-200 bg-white p-16 text-center">
            <p class="font-display font-semibold text-dark-green">Belum ada menu</p>
            <p class="mt-1 text-sm text-gray-500">Tambahkan menu makanan atau minuman pertama Anda.</p>
        </div>
    @endif
@endsection
