@extends('layouts.admin')

@section('title', $snack ? 'Edit Menu Snack' : 'Tambah Menu Snack')

@section('breadcrumb', 'Atur detail menu dan foto produk.')

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-center gap-2 text-sm text-gray-500" data-aos="fade-up">
            <a href="{{ route('admin.snacks.index') }}" class="flex items-center gap-1.5 hover:text-dark-green">
                <x-icon name="chevron-left" class="h-4 w-4" />
                Kembali
            </a>
        </div>

        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8" data-aos="fade-up" data-aos-delay="80">
            <h1 class="font-display text-xl font-bold text-dark-green">{{ $snack ? 'Edit Menu Snack' : 'Tambah Menu Snack' }}</h1>

            <form method="POST" action="{{ $snack ? route('admin.snacks.update', $snack) : route('admin.snacks.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf
                @if ($snack)
                    @method('PUT')
                @endif

                <div class="grid gap-5 sm:grid-cols-[1fr_auto]">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nama Menu</label>
                        <input type="text" name="name" required value="{{ old('name', $snack->name ?? '') }}"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('name')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Emoji (cadangan)</label>
                        <input type="text" name="emoji" maxlength="10" value="{{ old('emoji', $snack->emoji ?? '') }}" placeholder="🍿"
                            class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-center text-lg text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('emoji')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Deskripsi</label>
                    <textarea name="description" rows="2"
                        class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20">{{ old('description', $snack->description ?? '') }}</textarea>
                    @error('description')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Harga (Rp)</label>
                    <input type="number" name="price" min="1" required value="{{ old('price', $snack->price ?? '') }}"
                        class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    @error('price')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Foto Produk</label>
                    <div class="mt-2 flex flex-wrap items-center gap-4">
                        <div class="grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-xl bg-gray-100 text-3xl">
                            @if ($snack?->image_url)
                                <img src="{{ $snack->image_url }}" alt="{{ $snack->name }}" class="h-full w-full object-cover">
                            @else
                                {{ $snack?->emoji ?? '🍴' }}
                            @endif
                        </div>
                        <div class="flex-1 space-y-2">
                            <input type="file" name="image" accept="image/*"
                                class="block w-full text-sm text-gray-500 file:mr-3 file:rounded-full file:border-0 file:bg-lime-accent/20 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-dark-green hover:file:bg-lime-accent/30" />
                            <p class="text-xs text-gray-400">Upload foto produk (JPG/PNG/WebP, maks 2MB).</p>
                            @error('image')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mt-3 space-y-2">
                        <p class="text-xs font-medium text-gray-500">atau gunakan URL gambar:</p>
                        <input type="url" name="image_url" value="{{ old('image_url', $snack && ! str_contains($snack->image_url ?? '', '/storage/') ? $snack->image_url : '') }}"
                            placeholder="https://..." class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        @error('image_url')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror

                        @if ($snack?->image_url)
                            <label class="flex items-center gap-2 text-sm text-gray-600">
                                <input type="checkbox" name="remove_image" value="1" class="rounded border-gray-300 text-dark-green focus:ring-lime-accent">
                                Hapus foto saat ini
                            </label>
                        @endif
                    </div>
                </div>

                <div>
                    <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $snack?->is_active ?? true))
                            class="rounded border-gray-300 text-dark-green focus:ring-lime-accent">
                        Aktif (tampil di halaman checkout)
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.snacks.index') }}" class="rounded-full border border-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50">Batal</a>
                    <button type="submit" class="rounded-full bg-dark-green px-6 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
                        {{ $snack ? 'Simpan Perubahan' : 'Tambah Menu' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
