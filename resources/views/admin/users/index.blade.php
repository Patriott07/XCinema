@extends('layouts.admin')

@section('title', 'Kelola Pengguna')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3" data-aos="fade-up">
        <div>
            <h1 class="font-display text-2xl font-bold text-dark-green">Users</h1>
            <p class="mt-1 text-sm text-gray-soft">{{ $users->total() }} akun terdaftar · kelola member & admin</p>
        </div>
        <button type="button" @click="resetForCreate()"
            class="rounded-full bg-dark-green px-5 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
            + Add User
        </button>
    </div>

    <div class="mb-6 flex items-center gap-3">
        <form method="GET" action="{{ route('admin.users.index') }}" class="relative flex-1 sm:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-soft" />
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau email..."
                class="w-full rounded-full border border-stone-200 bg-white py-2.5 pl-11 pr-4 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
        </form>
        @if ($search)
            <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-gray-soft hover:text-dark-green">Reset</a>
        @endif
    </div>

    <div class="overflow-hidden rounded-3xl bg-white shadow-sm" x-data="userModal(@js($openModal), @js($editingUser))" data-aos="fade-up" data-aos-delay="100">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-border-soft text-left text-[11px] font-bold uppercase tracking-wide text-gray-soft">
                        <th class="px-6 py-4">User</th>
                        <th class="px-6 py-4">Phone</th>
                        <th class="px-6 py-4">Role</th>
                        <th class="px-6 py-4 text-center">Bookings</th>
                        <th class="px-6 py-4">Joined</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-soft/60">
                    @foreach ($users as $user)
                        <tr class="transition hover:bg-ink/60">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-dark-green text-xs font-bold text-lime-accent">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-dark-green">{{ $user->name }}</p>
                                        <p class="truncate text-xs text-gray-soft">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-soft">{{ $user->phone ?: '—' }}</td>
                            <td class="px-6 py-4">
                                @if ($user->isAdmin())
                                    <span class="inline-flex rounded-full bg-dark-green px-2.5 py-0.5 text-[11px] font-bold text-lime-accent">Admin</span>
                                @elseif ($user->isFnbStaff())
                                    <span class="inline-flex rounded-full bg-lime-accent/25 px-2.5 py-0.5 text-[11px] font-bold text-dark-green">Staff F&B</span>
                                @else
                                    <span class="inline-flex rounded-full bg-ink px-2.5 py-0.5 text-[11px] font-bold text-gray-soft">Member</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center font-semibold text-dark-green">{{ $user->bookings_count }}</td>
                            <td class="px-6 py-4 text-gray-soft">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" @click="editUser(@js($user->only(['id','name','email','phone','role'])))" title="Edit"
                                        class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-ink hover:text-dark-green">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </button>
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus pengguna {{ $user->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus"
                                            class="grid h-8 w-8 place-items-center rounded-full border border-border-soft text-gray-soft transition hover:bg-red-50 hover:text-red-600">
                                            <x-icon name="trash-2" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if ($users->isEmpty())
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <p class="font-display font-semibold text-dark-green">Tidak ada pengguna</p>
                                <p class="mt-1 text-sm text-gray-soft">Coba kata kunci lain.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- ======= Add / Edit User Modal ======= --}}
        <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-4 backdrop-blur-sm sm:items-center">
            <div x-show="open" x-transition @click.outside="open = false" @keydown.escape.window="open = false"
                class="my-8 w-full max-w-md rounded-3xl bg-white p-8 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-xl font-bold text-dark-green" x-text="editing ? 'Edit User' : 'Add New User'"></h2>
                    <button type="button" @click="open = false" class="grid h-9 w-9 place-items-center rounded-full bg-ink text-gray-soft transition hover:text-dark-green">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="POST" :action="editing ? '/admin/users/' + editing : '{{ route('admin.users.store') }}'" class="mt-6 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" :value="editing ? 'PUT' : 'POST'">

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Full Name</label>
                        <input type="text" name="name" required x-model="form.name"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Email</label>
                        <input type="email" name="email" required x-model="form.email"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Phone</label>
                            <input type="text" name="phone" x-model="form.phone" placeholder="08xxxx"
                                class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Role</label>
                            <select name="role" x-model="form.role" class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent">
                                <option value="customer">Member</option>
                                <option value="staff">Staff F&B</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">
                            Password <span x-show="!editing">*</span>
                            <span x-show="editing" class="normal-case text-gray-soft">(kosongkan untuk tidak diubah)</span>
                        </label>
                        <input type="password" name="password" :required="!editing" x-model="form.password" autocomplete="new-password"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-gray-soft">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" x-model="form.password_confirmation" autocomplete="new-password"
                            class="w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-dark-green outline-none transition focus:border-lime-accent focus:ring-2 focus:ring-lime-accent/20" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" @click="open = false" class="rounded-full border border-stone-200 px-5 py-2.5 text-sm font-semibold text-gray-soft transition hover:bg-ink">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-full bg-dark-green px-6 py-2.5 text-sm font-semibold text-lime-accent transition hover:opacity-90">
                            Save User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function userModal(openModal, editingUser) {
        const emptyForm = () => ({
            name: '',
            email: '',
            phone: '',
            role: 'customer',
            password: '',
            password_confirmation: '',
        });

        return {
            open: openModal === 'create' || openModal === 'edit',
            editing: editingUser ? editingUser.id : null,
            form: emptyForm(),

            resetForCreate() {
                this.editing = null;
                this.form = emptyForm();
                this.open = true;
            },

            editUser(user) {
                this.editing = user.id;
                this.form = {
                    name: user.name ?? '',
                    email: user.email ?? '',
                    phone: user.phone ?? '',
                    role: user.role ?? 'customer',
                    password: '',
                    password_confirmation: '',
                };
                this.open = true;
            },
        };
    }
</script>
@endpush