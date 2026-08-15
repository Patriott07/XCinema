@extends('layouts.auth')

@section('title', 'Daftar Akun')

@section('content')
    <div class="mx-auto w-full max-w-md" data-aos="fade-up">
        <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-2">
            <span class="grid h-10 w-10 place-items-center rounded-2xl bg-dark-green font-display text-lg font-bold text-lime-accent">E</span>
            <span class="font-display text-2xl font-bold tracking-tight">E-Cinema</span>
        </a>

        <h1 class="font-display text-3xl font-bold text-dark-green">Create Your Account</h1>
        <p class="mt-2 text-gray-soft">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-dark-green underline decoration-lime-accent decoration-2 underline-offset-4 hover:text-[#0a4239]">Sign in</a>
        </p>

        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-lime-accent bg-lime-accent/15 px-4 py-3 text-sm font-medium text-dark-green">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.submit') }}" class="mt-8 space-y-5"
            x-data="{ showPassword: false, showChecklist: false, password: '', submitting: false }"
            @submit="submitting = true" novalidate>
            @csrf

            <div>
                <label for="name" class="mb-1.5 block text-sm font-semibold text-dark-green">Nama Lengkap</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-gray-soft">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0" />
                        </svg>
                    </span>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                        placeholder="Contoh: Budi Santoso"
                        class="w-full rounded-2xl border border-stone-300 bg-white py-3 pl-12 pr-4 text-sm text-dark-green placeholder:text-gray-soft/70 outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10 @error('name') border-red-400 @enderror">
                </div>
                @error('name')
                    <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-dark-green">Email</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-gray-soft">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                    </span>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                        placeholder="nama@email.com"
                        class="w-full rounded-2xl border border-stone-300 bg-white py-3 pl-12 pr-4 text-sm text-dark-green placeholder:text-gray-soft/70 outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10 @error('email') border-red-400 @enderror">
                </div>
                @error('email')
                    <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="mb-1.5 block text-sm font-semibold text-dark-green">Nomor HP <span class="text-gray-soft">(opsional)</span></label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-gray-soft">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                        </svg>
                    </span>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                        placeholder="0812xxxxxxx"
                        class="w-full rounded-2xl border border-stone-300 bg-white py-3 pl-12 pr-4 text-sm text-dark-green placeholder:text-gray-soft/70 outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10 @error('phone') border-red-400 @enderror">
                </div>
                @error('phone')
                    <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-semibold text-dark-green">Password</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-gray-soft">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                    </span>
                    <input id="password" type="password" x-model="password" :type="showPassword ? 'text' : 'password'"
                        name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter"
                        @focus="showChecklist = true" @blur="showChecklist = false"
                        class="w-full rounded-2xl border border-stone-300 bg-white py-3 pl-12 pr-12 text-sm text-dark-green placeholder:text-gray-soft/70 outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10 @error('password') border-red-400 @enderror">
                    <button type="button" @click="showPassword = !showPassword" aria-label="Tampilkan password"
                        class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-soft transition hover:text-dark-green">
                        <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="showPassword" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>

                <div x-cloak x-show="showChecklist" x-transition
                    class="mt-2 rounded-2xl border border-stone-200 bg-white p-4 shadow-lg shadow-dark-green/5">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wide text-gray-soft">Password harus memenuhi:</p>
                    <ul class="space-y-1.5 text-sm">
                        <li class="flex items-center gap-2">
                            <span class="grid h-5 w-5 place-items-center rounded-full"
                                :class="password.length >= 8 && password.length <= 30 ? 'bg-lime-accent text-dark-green' : 'bg-stone-200 text-stone-400'">
                                <svg x-show="password.length >= 8 && password.length <= 30" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                <span x-show="!(password.length >= 8 && password.length <= 30)">•</span>
                            </span>
                            <span :class="password.length >= 8 && password.length <= 30 ? 'text-dark-green' : 'text-stone-400'">8-30 karakter</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="grid h-5 w-5 place-items-center rounded-full"
                                :class="/[A-Z]/.test(password) ? 'bg-lime-accent text-dark-green' : 'bg-stone-200 text-stone-400'">
                                <svg x-show="/[A-Z]/.test(password)" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                <span x-show="!/[A-Z]/.test(password)">•</span>
                            </span>
                            <span :class="/[A-Z]/.test(password) ? 'text-dark-green' : 'text-stone-400'">Satu huruf besar</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="grid h-5 w-5 place-items-center rounded-full"
                                :class="/[a-z]/.test(password) ? 'bg-lime-accent text-dark-green' : 'bg-stone-200 text-stone-400'">
                                <svg x-show="/[a-z]/.test(password)" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                <span x-show="!/[a-z]/.test(password)">•</span>
                            </span>
                            <span :class="/[a-z]/.test(password) ? 'text-dark-green' : 'text-stone-400'">Satu huruf kecil</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="grid h-5 w-5 place-items-center rounded-full"
                                :class="/[0-9]/.test(password) ? 'bg-lime-accent text-dark-green' : 'bg-stone-200 text-stone-400'">
                                <svg x-show="/[0-9]/.test(password)" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                <span x-show="!/[0-9]/.test(password)">•</span>
                            </span>
                            <span :class="/[0-9]/.test(password) ? 'text-dark-green' : 'text-stone-400'">Satu angka</span>
                        </li>
                    </ul>
                </div>

                @error('password')
                    <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-dark-green">Konfirmasi Password</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-gray-soft">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                    </span>
                    <input id="password_confirmation" type="password" name="password_confirmation" required
                        autocomplete="new-password" placeholder="Ulangi password"
                        class="w-full rounded-2xl border border-stone-300 bg-white py-3 pl-12 pr-4 text-sm text-dark-green placeholder:text-gray-soft/70 outline-none transition focus:border-dark-green focus:ring-4 focus:ring-dark-green/10">
                </div>
            </div>

            <button type="submit" :disabled="submitting"
                class="flex w-full items-center justify-center gap-2 rounded-full bg-dark-green py-3.5 font-semibold text-white transition hover:bg-[#0a4239] disabled:cursor-not-allowed disabled:opacity-70">
                <svg x-show="submitting" x-cloak class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                </svg>
                <span x-show="!submitting">Get Started →</span>
                <span x-show="submitting">Mendaftar…</span>
            </button>

            <p class="text-center text-xs text-gray-soft">
                Dengan mendaftar, kamu menyetujui Syarat &amp; Ketentuan dan Kebijakan Privasi kami.
            </p>
        </form>
    </div>
@endsection