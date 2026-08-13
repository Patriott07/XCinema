# 02 — Autentikasi & Manajemen Role

Dokumen ini menjelaskan sistem pendaftaran, login, dan logout E-Cinema beserta halaman antarmukanya. Ditujukan agar mudah dipahami pemula Laravel.

## Alur & Route

| Method | Route | Nama | Middleware | Aksi |
|--------|-------|------|------------|------|
| GET | `/register` | `register` | guest | Tampilkan form daftar |
| POST | `/register` | `register.submit` | guest | Proses pendaftaran |
| GET | `/login` | `login` | guest | Tampilkan form masuk |
| POST | `/login` | `login.submit` | guest | Proses autentikasi |
| POST | `/logout` | `logout` | auth | Proses keluar |
| GET | `/admin/dashboard` | `admin.dashboard` | auth+admin | Dashboard admin |

## File yang Terlibat

- **Controller** `app/Http/Controllers/AuthController.php`
- **Form Request** `app/Http/Requests/RegisterRequest.php`, `LoginRequest.php`
- **Middleware** `app/Http/Middleware/EnsureUserIsAdmin.php`
- **Layout** `resources/views/layouts/auth.blade.php` (split-screen)
- **Views** `resources/views/auth/register.blade.php`, `login.blade.php`
- **Component** `resources/views/components/auth-showcase.blade.php`

## Validasi (Form Request)

### `register`
- `name`: wajib, string, maks 255
- `email`: wajib, format email, unik di tabel users
- `password`: wajib, confirmed, 8-30 karakter, harus mengandung huruf besar, huruf kecil, dan angka (regex)
- `phone`: opsional, maks 20

### `login`
- `email`: wajib, format email
- `password`: wajib

Semua pesan error dibuat ramah pengguna (Bahasa Indonesia) di method `messages()`.

## Alur Controller

### Pendaftaran (`register`)
1. Validasi via `RegisterRequest`.
2. Buat user dengan `role = 'customer'` + auto-hash password (cast `hashed`).
3. `Auth::login($user)` → user langsung login.
4. `$request->session()->regenerate()` → cegah session fixation.
5. Redirect ke halaman `home` + pesan sukses.

### Login (`login`)
1. Validasi via `LoginRequest`.
2. `Auth::attempt($credentials, $remember)`.
3. Gagal → `back()->withErrors(['email' => ...])`.
4. Sukses → regenerate session, lalu `redirectForRole()`:
   - **admin** → `/admin/dashboard`
   - **customer** → `/`

### Logout (`logout`)
`Auth::logout()` + `session()->invalidate()` + `session()->regenerateToken()` → redirect `/login`.

## Keamanan

- **CSRF**: semua form memakai `@csrf`.
- **Password hashing**: otomatis via cast `'password' => 'hashed'`.
- **Middleware**:
  - `guest` → hanya untuk user yang belum login.
  - `auth` → wajib login.
  - `admin` (alias `EnsureUserIsAdmin`) → hanya admin; non-admin dapat `403`.
- **Session fixation** dicegah dengan `regenerate()` setelah login.

## Desain UI (Brand Identity Fynix)

Split-screen 50:50 di layar `lg+`, ditumpuk di mobile.

- **Kiri (form)**: background off-white `#F4F5F0`, input `rounded-2xl` dengan `border-stone-300`, ikon SVG kiri, `focus:ring`.
- **Toggle password**: tombol mata (Alpine `x-show`).
- **Live checklist password** (halaman register): popover card saat `@focus`, item berubah dari titik abu-abu menjadi centang hijau `#9FE870` saat syarat terpenuhi (regex Alpine).
- **CTA**: tombol `rounded-full` Deep Charcoal `#062F28` → `hover:#0a4239` disertai spinner loading Alpine.
- **Kanan (showcase)**: panel `bg-[#062F28] text-white` berisi badge, headline, dan carousel poster film interaktif (Alpine, auto-play 4 detik).

## Tips Menjalankan

```bash
npm run dev     # jalankan watcher aset (registrasi tampilan interaktif butuh Alpine)
php artisan serve
```

Buka http://localhost:8000/register dan /login.

Akun demo (hasil seeder):
- Admin: `admin@ecinema.test` / `password`
- Customer: `user@ecinema.test` / `password`