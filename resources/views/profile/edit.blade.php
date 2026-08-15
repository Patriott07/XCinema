@extends('layouts.app')

@section('title', 'Edit Profil')

@section('content')
    <div class="mx-auto max-w-2xl" data-aos="fade-up">
        <div class="flex items-center gap-4">
            <span class="grid h-16 w-16 place-items-center rounded-3xl bg-dark-green font-display text-2xl font-bold text-lime-accent">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </span>
            <div>
                <h1 class="font-display text-3xl font-bold text-dark-green">Edit Profil</h1>
                <p class="mt-1 text-sm text-gray-soft">Perbarui informasi akun dan keamanan Anda.</p>
            </div>
        </div>

        <div class="mt-6 rounded-3xl bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Nama Lengkap *</label>
                        <input type="text" name="name" required value="{{ old('name', $user->name) }}"
                            class="w-full rounded-2xl border border-stone-300 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10 @error('name') border-red-400 @enderror">
                        @error('name')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Email *</label>
                        <input type="email" name="email" required value="{{ old('email', $user->email) }}"
                            class="w-full rounded-2xl border border-stone-300 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10 @error('email') border-red-400 @enderror">
                        @error('email')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Nomor HP</label>
                    <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}"
                        class="w-full rounded-2xl border border-stone-300 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10 @error('phone') border-red-400 @enderror">
                    @error('phone')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div class="border-t border-border-soft pt-5">
                    <h2 class="font-display text-base font-bold text-dark-green">Ganti Password <span class="text-xs font-medium text-gray-soft">(opsional)</span></h2>
                    <p class="mt-0.5 text-xs text-gray-soft">Kosongkan jika tidak ingin mengubah password.</p>

                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Password Saat Ini</label>
                            <input type="password" name="current_password" autocomplete="current-password"
                                class="w-full rounded-2xl border border-stone-300 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10 @error('current_password') border-red-400 @enderror">
                            @error('current_password')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Password Baru</label>
                            <input type="password" name="new_password" autocomplete="new-password" placeholder="Minimal 8 karakter"
                                class="w-full rounded-2xl border border-stone-300 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10 @error('new_password') border-red-400 @enderror">
                            @error('new_password')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Konfirmasi Password Baru</label>
                            <input type="password" name="new_password_confirmation" autocomplete="new-password"
                                class="w-full rounded-2xl border border-stone-300 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-border-soft pt-5">
                    <a href="{{ route('home') }}" class="rounded-full border border-stone-200 px-5 py-2.5 text-sm font-semibold text-gray-soft transition hover:bg-ink">
                        Batal
                    </a>
                    <button type="submit"
                        class="rounded-full bg-dark-green px-6 py-2.5 text-sm font-bold text-lime-accent transition hover:opacity-90 active:scale-95">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection