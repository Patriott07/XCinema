@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <section class="rounded-3xl bg-dark-green p-8 sm:p-12">
        <div class="flex flex-col gap-4">
            <span class="w-fit rounded-full bg-lime-accent px-3 py-1 text-xs font-bold text-dark-green">Now Showing</span>
            <h1 class="max-w-xl font-display text-4xl font-bold text-white sm:text-5xl">
                Pengalaman Nonton <span class="text-lime-accent">Real-Time</span> di Genggamanmu.
            </h1>
            <p class="max-w-lg text-white/80">
                Pilih kursi favoritmu, bayar online, dan terima tiket digital langsung ke email — tanpa antre.
            </p>
        </div>
    </section>
@endsection