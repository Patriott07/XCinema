@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="mx-auto w-full max-w-md" data-aos="fade-up">
        <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-2">
            <span class="grid h-10 w-10 place-items-center rounded-2xl bg-dark-green font-display text-lg font-bold text-lime-accent">E</span>
            <span class="font-display text-2xl font-bold tracking-tight">E-Cinema</span>
        </a>

        <h1 class="font-display text-3xl font-bold text-dark-green">Welcome Back</h1>
        <p class="mt-2 text-gray-soft">
            Don't have an account?
            <a href="{{ route('register') }}" class="font-semibold text-dark-green underline decoration-lime-accent decoration-2 underline-offset-4 hover:text-[#0a4239]">Sign up &amp; get member rewards</a>
        </p>

        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-lime-accent bg-lime-accent/15 px-4 py-3 text-sm font-medium text-dark-green">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="mt-8 space-y-5"
            x-data="{ showPassword: false, submitting: false }" @submit="submitting = true" novalidate>
            @csrf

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
                <label for="password" class="mb-1.5 block text-sm font-semibold text-dark-green">Password</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-gray-soft">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                    </span>
                    <input id="password" type="password" :type="showPassword ? 'text' : 'password'" name="password"
                        required autocomplete="current-password" placeholder="Masukkan password"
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
                @error('password')
                    <p class="mt-1.5 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm text-dark-green">
                    <input type="checkbox" name="remember" value="1"
                        class="h-4 w-4 rounded border-stone-300 accent-lime-accent">
                    Ingat saya
                </label>
            </div>

            <button type="submit" :disabled="submitting"
                class="flex w-full items-center justify-center gap-2 rounded-full bg-dark-green py-3.5 font-semibold text-white transition hover:bg-[#0a4239] disabled:cursor-not-allowed disabled:opacity-70">
                <svg x-show="submitting" x-cloak class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                </svg>
                <span x-show="!submitting">Sign In →</span>
                <span x-show="submitting">Masuk…</span>
            </button>
        </form>
    </div>
@endsection