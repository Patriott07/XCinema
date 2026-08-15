# 02 — Autentikasi, Role & Profil

Dokumen ini menjelaskan sistem pendaftaran, login, logout, **routing per role**, dan fitur
**edit profil** E-Cinema. Ditujukan agar mudah dipahami pemula Laravel.

## Route

| Method | Route | Nama | Middleware | Aksi |
|--------|-------|------|------------|------|
| GET | `/register` | `register` | guest | Form daftar |
| POST | `/register` | `register.submit` | guest | Proses pendaftaran |
| GET | `/login` | `login` | guest | Form masuk |
| POST | `/login` | `login.submit` | guest | Proses autentikasi |
| POST | `/logout` | `logout` | auth | Keluar |
| GET | `/profile` | `profile.edit` | auth | Form edit profil |
| PUT | `/profile` | `profile.update` | auth | Simpan profil |
| GET | `/admin/dashboard` | `admin.dashboard` | auth + admin | Dashboard admin |
| GET | `/fnb` | `fnb.dashboard` | auth + staff | Dashboard loket F&B |

## File yang Terlibat

- **Controller** `app/Http/Controllers/AuthController.php`, `ProfileController.php`
- **Form Request** `app/Http/Requests/RegisterRequest.php`, `LoginRequest.php`
- **Middleware** `app/Http/Middleware/EnsureUserIsAdmin.php` (alias `admin`),
  `app/Http/Middleware/EnsureUserIsFnbStaff.php` (alias `staff`) — didaftarkan di `bootstrap/app.php`
- **Views** `resources/views/auth/*.blade.php`, `resources/views/profile/edit.blade.php`

## Peran (Role)

| Role | Kemampuan utama | Redirect setelah login |
|------|-----------------|------------------------|
| `customer` | Pesan tiket, bayar, download tiket, edit profil | `/` (home) |
| `staff` | Dashboard Loket F&B (kelola antrean pickup) | `/fnb` |
| `admin` | Semua akses admin + staff | `/admin/dashboard` |

`User::isAdmin()` → role `admin`. `User::isFnbStaff()` → role `staff` **atau** `admin`
(admin tetap boleh buka loket).

## Alur Controller

### Register (`register`)
1. Validasi via `RegisterRequest`.
2. Buat user `role = 'customer'` + auto-hash password (cast `hashed`).
3. `Auth::login($user)` → langsung login, `session()->regenerate()` (cegah session fixation).
4. Redirect `route('home')` + flash sukses.

### Login (`login`)
1. Validasi via `LoginRequest`.
2. `Auth::attempt($credentials, $remember)`.
3. Gagal → `back()->withErrors(['email' => ...])`.
4. Sukses → regenerate session → `redirectForRole()` (lihat tabel role).

### Logout (`logout`)
`Auth::logout()` + `session()->invalidate()` + `session()->regenerateToken()` → redirect `/login`.

### Edit Profil (`ProfileController`)
- `edit()` → tampilkan form nama, email, phone.
- `update()` → validasi; email harus unik (kecuali milik sendiri).
- **Ganti password** (opsional): jika kolom password diisi, wajib ada
  `current_password` yang benar (diperiksa `Hash::check`) dan `new_password`
  sesuai aturan. Jika password lama salah → error `current_password`.

## Keamanan

- **CSRF**: semua form memakai `@csrf`.
- **Password hashing**: cast `'password' => 'hashed'`.
- **Middleware**: `guest` (hanya non-login), `auth` (wajib login),
  `admin` (hanya admin, selain itu 403), `staff` (hanya staff/admin, selain itu 403).
- **Session fixation** dicegah dengan `regenerate()` setelah login.
- Data sensitif (`password`, `remember_token`) di-hidden dari serialisasi JSON.

## Tips Menjalankan

```bash
npm run dev        # watcher aset (halaman interaktif butuh Alpine)
php artisan serve
```

Akun demo (hasil seeder):
- Admin: `admin@ecinema.test` / `password`
- Customer: `user@ecinema.test` / `password`

Role **staff** dibuat via Admin → Users → "Tambah User" (role *Staff F&B*).