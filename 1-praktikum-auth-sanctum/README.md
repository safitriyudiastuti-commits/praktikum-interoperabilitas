# Luckybitsbyb API: Praktikum Auth Sanctum

API toko online sederhana (kategori, produk, dan penjualan) dengan **Laravel 13**.
Autentikasi memakai **Laravel Sanctum** (token Bearer) dan diuji lewat **HTTPie**.
Praktikum ini mengikuti modul Interoperabilitas Pertemuan 10 (Laravel Sanctum: Hands-on Authentication), lalu diterapkan pada project toko sendiri.

## Fitur
- Register dan login, login menghasilkan token Bearer
- Endpoint profil `/api/me`, logout satu token (`/api/logout`), dan logout semua token (`/api/logout-all`)
- Seluruh rute data (kategori, produk, penjualan) dikunci dengan `auth:sanctum`
- Upload foto produk

Server berjalan di `http://127.0.0.1:8000`. Database yang dipakai adalah SQLite.

## Langkah Pengerjaan

Praktikum ini memakai project Laravel yang sudah ada (kategori, produk, dan penjualan), bukan project baru. Langkahnya:

1. **Pasang API dan Sanctum**: `php artisan install:api`. Perintah ini membuat `routes/api.php`, memasang Sanctum, dan menyiapkan migration tabel token.
2. **Buat tabel**: `php artisan migrate`, termasuk tabel `personal_access_tokens` untuk menyimpan token.
3. **Aktifkan token pada model User**: tambahkan `use Laravel\Sanctum\HasApiTokens;` dan pakai `HasApiTokens` di dalam class `User` (`app/Models/User.php`).
4. **Tulis rute autentikasi** di `routes/api.php`: `register` (validasi dan `Hash::make`), `login` (`Hash::check` dan `createToken`), `me`, `logout`, dan `logout-all`.
5. **Kunci rute data**: bungkus rute kategori, produk, dan penjualan dengan `Route::middleware('auth:sanctum')->group(...)`.
6. **Jalankan dan uji**: `php artisan serve`, lalu uji lewat HTTPie (hasilnya ada di Bagian A dan B).

## Daftar Endpoint

Semua endpoint diawali `/api`. Tambahkan header `Accept: application/json`.

### Tanpa token
| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/register` | Daftar akun baru |
| POST | `/login` | Login, mendapat token |

### Butuh token (`Authorization: Bearer <token>`)
| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/me` | Data user yang sedang login |
| POST | `/logout` | Hapus token yang sedang dipakai |
| POST | `/logout-all` | Hapus semua token milik user |
| GET, POST | `/categories` | Lihat semua / tambah kategori |
| GET, PUT, DELETE | `/category/{id}` | Lihat / ubah / hapus satu kategori |
| GET, POST | `/products` | Lihat semua / tambah produk |
| GET, PUT, PATCH, DELETE | `/product/{id}` | Lihat / ubah / hapus satu produk |
| GET, POST | `/penjualans` | Lihat semua / tambah penjualan |
| GET, PUT, DELETE | `/penjualan/{id}` | Lihat / ubah / hapus satu penjualan |

---

# Bagian A: Latihan Mandiri Modul

Akun yang dipakai: `safitri@test.com`.

### Latihan 1: Login dengan password salah
`POST /api/login` dengan password yang salah. Hasil: **422**, pesan "Email atau password salah". Sistem menolak kredensial yang tidak valid.

![Login password salah](screenshot-latihan-mandiri-modul/1.LoginPassword_Salah.png)

### Latihan 2: Akses `/api/me` tanpa token
`GET /api/me` tanpa Bearer token. Hasil: **401 Unauthenticated**. Rute terlindungi.

![Me tanpa token](screenshot-latihan-mandiri-modul/2.Me-Tanpa_token.png)

### Latihan 3: Login dua kali
Setiap login menghasilkan token yang berbeda (Token A dan Token B).

![Login Token A](screenshot-latihan-mandiri-modul/3.Login_Token_A.png)

![Login Token B](screenshot-latihan-mandiri-modul/4.Login_Token_B.png)

Jumlah row tabel `personal_access_tokens` dicek lewat `php artisan tinker`. Hasilnya **3**: 1 token lama ditambah 2 token baru.

![Jumlah row](screenshot-latihan-mandiri-modul/5.Jumlah_Row.png)

### Latihan 4: Logout satu token
`POST /api/logout` memakai Token A. Hasil: pesan "Logout". Setelah itu Token A tidak bisa dipakai lagi (401).

![Logout Token A](screenshot-latihan-mandiri-modul/6.Logout_Token_A.png)

`GET /api/me` memakai Token B tetap berhasil (**200**). Logout satu token tidak memengaruhi token lain.

![Token B masih hidup](screenshot-latihan-mandiri-modul/7.Token_B_MasihHidup.png)

### Latihan 5: Endpoint logout-all
`POST /api/logout-all` menghapus seluruh token milik user yang sedang login.

![Logout all](screenshot-latihan-mandiri-modul/8.LogoutAll.png)

Setelah logout-all, tidak ada token yang tersisa.

![Tidak ada token](screenshot-latihan-mandiri-modul/9.TidakAdaToken.png)

---

# Bagian B: Pengujian pada Project Toko

Database direset dengan `php artisan migrate:fresh`, lalu pengujian dimulai dari register. Tambahkan header `Accept: application/json`, dan juga menambahkan Token Bearer nya karena setiap request tanpa token akan ditolak dengan status (401)

## 1. Autentikasi

**Register**: `POST /api/register`, hasil **201 Created**.

![Register](screenshot-project-mandiri/1.Registrasi.png)

**Login**: `POST /api/login`, hasil **200** dan mendapat token.

![Login](screenshot-project-mandiri/2.Login.png)

**Akses data tanpa token**: `GET /api/categories`, hasil **401**.

![Categories tanpa token](screenshot-project-mandiri/3.CategoriesTanpaToken.png)

**Akses data dengan token**: `GET /api/categories` dengan Bearer token, hasil **200**.

![Categories dengan token](screenshot-project-mandiri/4.CategoriesDenganToken.png)

## 2. Kategori (CRUD)

**Tambah data kategori**: `POST /api/categories`

![Tambah kategori 1](screenshot-project-mandiri/5.MenambahkanDataCategories.png)

![Tambah kategori 2](screenshot-project-mandiri/6.MenambahkanDataCategories2.png)

![Tambah kategori 3](screenshot-project-mandiri/7.MenambahkanDataCategories3.png)

**Lihat semua**: `GET /api/categories`

![Semua kategori](screenshot-project-mandiri/8.MenampilkanSemuaCategories.png)

**Lihat satu**: `GET /api/category/{id}`

![Satu kategori](screenshot-project-mandiri/9.MenampilkaSalahSatuCategories.png)

**Ubah**: `PUT /api/category/{id}`

![Ubah kategori](screenshot-project-mandiri/10.MengubahSalahSatuCategories.png)

**Hapus**: `DELETE /api/category/{id}`

![Hapus kategori](screenshot-project-mandiri/11.MenghapusSalahSatuCategories.png)

## 3. Produk

**Tambah produk**: `POST /api/products` dengan body `nama`, `deskripsi`, `harga`, dan `category_id`.

![Tambah produk](screenshot-project-mandiri/12.MenambahkanProduk.png)

**Tambah produk dengan foto**: `POST /api/products` memakai Multipart/Form, field `foto` bertipe File. Kolom `foto` pada respons berisi path file yang tersimpan.

![Tambah produk dengan foto](screenshot-project-mandiri/13.MenambahkanProdukDenganFoto.png)

**Lihat semua**: `GET /api/products`

![Semua produk](screenshot-project-mandiri/14.MenampilkanSemuaProduk.png)

**Lihat satu**: `GET /api/product/{id}`

![Satu produk](screenshot-project-mandiri/15.MenampilkanSalahSatuProduk.png)

**Ubah**: `PUT /api/product/{id}`

![Ubah produk](screenshot-project-mandiri/16.MengubahProduk.png)

## 4. Penjualan

**Tambah**: `POST /api/penjualans` dengan body `product_id`, `jumlah`, `total_harga`, dan `tanggal`.

![Tambah penjualan](screenshot-project-mandiri/17.MenambahkanPenjualan.png)

![Tambah penjualan kedua](screenshot-project-mandiri/18.MenambahkanPenjualan2.png)

**Lihat semua**: `GET /api/penjualans`

![Semua penjualan](screenshot-project-mandiri/19.MenampilkanSemuaPenjualan.png)

**Hapus**: `DELETE /api/penjualan/{id}`

![Hapus penjualan](screenshot-project-mandiri/20.MenghapusSalahSatuPenjualan.png)

Endpoint lain pada tabel di atas yang tidak ditampilkan (misalnya lihat satu dan ubah penjualan) memakai pola yang sama.