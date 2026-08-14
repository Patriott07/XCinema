@extends('layouts.admin')

@section('title', 'Kelola Pengguna')

@section('breadcrumb', 'Daftar seluruh akun pengguna di E-Cinema.')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-dark-green">Pengguna</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $users->total() }} akun terdaftar.</p>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 flex items-center gap-2 sm:justify-end">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau email..."
            class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20 sm:max-w-xs" />
        <button type="submit" class="rounded-xl bg-dark-green px-4 py-2 text-sm font-semibold text-lime-accent transition hover:opacity-90">Cari</button>
    </form>

    <div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold uppercase tracking-wide text-gray-400">
                        <th class="px-6 py-3">Nama</th>
                        <th class="px-6 py-3">Email</th>
                        <th class="px-6 py-3">Telepon</th>
                        <th class="px-6 py-3">Role</th>
                        <th class="px-6 py-3 text-center">Pemesanan</th>
                        <th class="px-6 py-3">Bergabung</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($users as $user)
                        <tr class="transition hover:bg-gray-50/60">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-9 w-9 place-items-center rounded-full bg-lime-accent text-xs font-bold text-dark-green">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                    <span class="font-medium text-dark-green">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-600">{{ $user->email }}</td>
                            <td class="px-6 py-4 text-gray-500">{{ $user->phone ?: '—' }}</td>
                            <td class="px-6 py-4">
                                @if ($user->isAdmin())
                                    <span class="inline-flex items-center rounded-full bg-dark-green px-2.5 py-0.5 text-xs font-bold text-lime-accent">Admin</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-bold text-gray-500">Member</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center font-medium text-dark-green">{{ $user->bookings_count }}</td>
                            <td class="px-6 py-4 text-gray-500">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @endforeach

                    @if ($users->isEmpty())
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <p class="font-display font-semibold text-dark-green">Tidak ada pengguna</p>
                                <p class="mt-1 text-sm text-gray-500">Coba kata kunci lain.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $users->links() }}
    </div>
@endsection
