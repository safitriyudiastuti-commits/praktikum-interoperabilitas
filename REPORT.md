# Laporan Praktikum API: Luckybitsbyb

API toko online sederhana (kategori, produk, dan penjualan) yang dibangun dengan **Laravel 13**.
Laporan ini memuat seluruh bukti pengerjaan untuk enam hal yang diminta pada tugas praktikum:
autentikasi, otorisasi, CRUD, validasi, integration testing, dan unit testing.
Tangkapan layar pengujian manual (HTTPie) dan hasil pengujian otomatis (PHPUnit) ada di dalam laporan ini.

## Ringkasan Pemenuhan

| No | Persyaratan | Implementasi | Lokasi kode |
|---|---|---|---|
| 1 | Autentikasi | Register, login, dan token Bearer memakai Laravel Sanctum | `routes/api.php` |
| 2 | Otorisasi | Token abilities `toko:read`, `toko:create`, `toko:update`, `toko:delete` | `routes/api.php` |
| 3 | CRUD | Kategori, produk, dan penjualan | `routes/api.php` |
| 4 | Validation | `$request->validate()` pada register, login, dan semua rute tambah dan ubah | `routes/api.php` |
| 5 | Integration testing | Tes alur API: login, token, izin, validasi, tambah, ubah, hapus | `tests/Feature/ProductApiTest.php` |
| 6 | Unit testing | Tes logika `Product::kurangiStok` | `tests/Unit/ProductTest.php` |

## Teknologi

- Laravel 13 dan PHP
- Laravel Sanctum (autentikasi token Bearer)
- SQLite (database pengembangan; database sementara di memori untuk testing)
- HTTPie (pengujian manual) dan PHPUnit (pengujian otomatis)

## Cara Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Server berjalan di `http://127.0.0.1:8000`. Untuk menjalankan seluruh tes:

```bash
php artisan test
```

## Daftar Endpoint

Semua endpoint diawali `/api`. Tambahkan header `Accept: application/json`.

### Tanpa token

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/register` | Daftar akun baru |
| POST | `/login` | Login, mendapat token |

### Butuh token (`Authorization: Bearer <token>`)

| Method | Endpoint | Fungsi | Izin yang dibutuhkan |
|---|---|---|---|
| GET | `/me` | Data user yang sedang login | tidak ada |
| POST | `/logout` | Hapus token yang sedang dipakai | tidak ada |
| POST | `/logout-all` | Hapus semua token milik user | tidak ada |
| GET | `/categories`, `/category/{id}` | Lihat kategori | `toko:read` |
| GET | `/products`, `/product/{id}` | Lihat produk | `toko:read` |
| GET | `/penjualans`, `/penjualan/{id}` | Lihat penjualan | `toko:read` |
| POST | `/categories`, `/products`, `/penjualans` | Tambah data | `toko:create` |
| PUT, PATCH | `/category/{id}`, `/product/{id}`, `/penjualan/{id}` | Ubah data (PATCH hanya untuk produk) | `toko:update` |
| DELETE | `/category/{id}`, `/product/{id}`, `/penjualan/{id}` | Hapus data | `toko:delete` |

---

# 1. Autentikasi

Autentikasi memakai **Laravel Sanctum**. Pengguna mendaftar, login, lalu mendapat token Bearer yang dikirim pada setiap request ke rute terlindungi. Request tanpa token ditolak dengan **401 Unauthenticated**.

Praktikum ini mengikuti modul Interoperabilitas Pertemuan 10 (Laravel Sanctum: Hands-on Authentication), lalu diterapkan pada project toko sendiri.

## Langkah Pengerjaan

Praktikum memakai project Laravel yang sudah ada (kategori, produk, dan penjualan), bukan project baru.

1. **Pasang API dan Sanctum**: `php artisan install:api`. Perintah ini membuat `routes/api.php`, memasang Sanctum, dan menyiapkan migration tabel token.
2. **Buat tabel**: `php artisan migrate`, termasuk tabel `personal_access_tokens` untuk menyimpan token.
3. **Aktifkan token pada model User**: tambahkan `use Laravel\Sanctum\HasApiTokens;` dan pakai `HasApiTokens` di dalam class `User` (`app/Models/User.php`).
4. **Tulis rute autentikasi** di `routes/api.php`: `register` (validasi dan `Hash::make`), `login` (`Hash::check` dan `createToken`), `me`, `logout`, dan `logout-all`.
5. **Kunci rute data**: bungkus rute kategori, produk, dan penjualan dengan `Route::middleware('auth:sanctum')->group(...)`.
6. **Jalankan dan uji**: `php artisan serve`, lalu uji lewat HTTPie.

## Endpoint Autentikasi

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/register` | Daftar akun baru (password disimpan dengan `Hash::make`) |
| POST | `/api/login` | Cek email dan password (`Hash::check`), lalu membuat token |
| GET | `/api/me` | Data user yang sedang login |
| POST | `/api/logout` | Hapus token yang sedang dipakai |
| POST | `/api/logout-all` | Hapus semua token milik user |

## 1.1 Latihan Mandiri Modul

Akun yang dipakai: `safitri@test.com`.

### Latihan 1: Login dengan password salah

`POST /api/login` dengan password yang salah. Hasil: **422**, pesan "Email atau password salah". Sistem menolak kredensial yang tidak valid.

![Login password salah](1-praktikum-auth-sanctum/screenshot-latihan-mandiri-modul/1.LoginPassword_Salah.png)

### Latihan 2: Akses `/api/me` tanpa token

`GET /api/me` tanpa Bearer token. Hasil: **401 Unauthenticated**. Rute terlindungi.

![Me tanpa token](1-praktikum-auth-sanctum/screenshot-latihan-mandiri-modul/2.Me-Tanpa_token.png)

### Latihan 3: Login dua kali

Setiap login menghasilkan token yang berbeda (Token A dan Token B).

![Login Token A](1-praktikum-auth-sanctum/screenshot-latihan-mandiri-modul/3.Login_Token_A.png)

![Login Token B](1-praktikum-auth-sanctum/screenshot-latihan-mandiri-modul/4.Login_Token_B.png)

Jumlah row tabel `personal_access_tokens` dicek lewat `php artisan tinker`. Hasilnya **3**: 1 token lama ditambah 2 token baru.

![Jumlah row](1-praktikum-auth-sanctum/screenshot-latihan-mandiri-modul/5.Jumlah_Row.png)

### Latihan 4: Logout satu token

`POST /api/logout` memakai Token A. Hasil: pesan "Logout". Setelah itu Token A tidak bisa dipakai lagi (401).

![Logout Token A](1-praktikum-auth-sanctum/screenshot-latihan-mandiri-modul/6.Logout_Token_A.png)

`GET /api/me` memakai Token B tetap berhasil (**200**). Logout satu token tidak memengaruhi token lain.

![Token B masih hidup](1-praktikum-auth-sanctum/screenshot-latihan-mandiri-modul/7.Token_B_MasihHidup.png)

### Latihan 5: Endpoint logout-all

`POST /api/logout-all` menghapus seluruh token milik user yang sedang login.

![Logout all](1-praktikum-auth-sanctum/screenshot-latihan-mandiri-modul/8.LogoutAll.png)

Setelah logout-all, tidak ada token yang tersisa.

![Tidak ada token](1-praktikum-auth-sanctum/screenshot-latihan-mandiri-modul/9.TidakAdaToken.png)

## 1.2 Pengujian Autentikasi pada Project Toko

Database direset dengan `php artisan migrate:fresh`, lalu pengujian dimulai dari register. Header `Accept: application/json` ditambahkan, dan Token Bearer dipakai pada setiap request ke rute terlindungi karena request tanpa token ditolak dengan status 401.

**Register**: `POST /api/register`, hasil **201 Created**.

![Register](1-praktikum-auth-sanctum/screenshot-project-mandiri/1.Registrasi.png)

**Login**: `POST /api/login`, hasil **200** dan mendapat token.

![Login](1-praktikum-auth-sanctum/screenshot-project-mandiri/2.Login.png)

**Akses data tanpa token**: `GET /api/categories`, hasil **401**.

![Categories tanpa token](1-praktikum-auth-sanctum/screenshot-project-mandiri/3.CategoriesTanpaToken.png)

**Akses data dengan token**: `GET /api/categories` dengan Bearer token, hasil **200**.

![Categories dengan token](1-praktikum-auth-sanctum/screenshot-project-mandiri/4.CategoriesDenganToken.png)

---

# 2. Otorisasi

Otorisasi dilakukan dengan **token abilities**: token Bearer dibatasi dengan izin (abilities), sehingga satu token hanya boleh melakukan aksi yang izinnya dibawa token itu. Saat login, pengguna memilih `mode`, dan token dibuat dengan daftar izin sesuai mode tersebut. Jika `mode` tidak dikirim, otomatis dipakai `read` (paling aman).

## Mode Login dan Izin Token

| Mode | Izin yang dibawa token | Boleh melakukan |
|---|---|---|
| `read` (default) | `toko:read` | Lihat data |
| `edit` | `toko:read`, `toko:update` | Lihat dan ubah data |
| `delete` | `toko:read`, `toko:delete` | Lihat dan hapus data |
| `manage` | `toko:read`, `toko:create`, `toko:update`, `toko:delete` | Semua aksi |

## Izin dan Endpoint

Setiap kelompok rute dilindungi middleware `abilities`. Semua endpoint diawali `/api` dan butuh `Authorization: Bearer <token>`.

| Izin | Method | Endpoint |
|---|---|---|
| `toko:read` | GET | `/categories`, `/category/{id}`, `/products`, `/product/{id}`, `/penjualans`, `/penjualan/{id}` |
| `toko:create` | POST | `/categories`, `/products`, `/penjualans` |
| `toko:update` | PUT, PATCH | `/category/{id}`, `/product/{id}` (PUT dan PATCH), `/penjualan/{id}` |
| `toko:delete` | DELETE | `/category/{id}`, `/product/{id}`, `/penjualan/{id}` |

Kalau token tidak punya izin yang diminta rute, request ditolak dengan **403 Forbidden**. Kalau tidak ada token sama sekali, hasilnya **401**.

## Pengujian Otorisasi

Akun yang dipakai: `safitri@test.com`. Header `Accept: application/json` selalu ditambahkan. Aksi tulis diuji pada data uji supaya data toko yang asli tidak terhapus.

> Catatan: pengujian manual di bawah dilakukan sebelum validasi ditambahkan, saat itu response tambah data masih **200**. Setelah validasi ditambahkan (bagian 4), response tambah data menjadi **201**.

### Token mode `read`

**Login** dengan `mode: read`. Response berisi `"abilities": ["toko:read"]`.

![Login mode read](2-praktikum-token-abilities/screenshot-projecr-mandiri/1.%20Login-Read.png)

**Lihat data** (`GET`) memakai token read: **200**, berhasil.

![Read GET](2-praktikum-token-abilities/screenshot-projecr-mandiri/2.%20Read-Get.png)

**Hapus data** (`DELETE`) memakai token read: **403**, ditolak karena token tidak punya izin `toko:delete`.

![Read DELETE](2-praktikum-token-abilities/screenshot-projecr-mandiri/3.%20Read-Delete.png)

### Token mode `manage`

**Login** dengan `mode: manage`. Response berisi keempat izin.

![Login mode manage](2-praktikum-token-abilities/screenshot-projecr-mandiri/4.%20Login-Manage.png)

**Tambah data** (`POST /api/categories`) memakai token manage: data berhasil dibuat.

![Manage POST](2-praktikum-token-abilities/screenshot-projecr-mandiri/5.%20Manage-Post.png)

**Hapus data** (`DELETE`) memakai token manage: **200**, berhasil.

![Manage DELETE](2-praktikum-token-abilities/screenshot-projecr-mandiri/6.%20Manage-Delete.png)

### Token mode `edit`

**Login** dengan `mode: edit`. Response berisi `toko:read` dan `toko:update`.

![Login mode edit](2-praktikum-token-abilities/screenshot-projecr-mandiri/7.%20Login-Edit.png)

**Ubah data** (`PUT`) memakai token edit: **200**, berhasil.

![Edit PUT](2-praktikum-token-abilities/screenshot-projecr-mandiri/8.%20Edit-Put.png)

**Hapus data** (`DELETE`) memakai token edit: **403**, ditolak karena token edit tidak boleh menghapus.

![Edit DELETE](2-praktikum-token-abilities/screenshot-projecr-mandiri/9.%20Edit-Delete.png)

### Token mode `delete`

**Login** dengan `mode: delete`. Response berisi `toko:read` dan `toko:delete`.

![Login mode delete](2-praktikum-token-abilities/screenshot-projecr-mandiri/10.%20Login-Delete.png)

**Hapus data** (`DELETE`) memakai token delete: **200**, berhasil.

![Delete DELETE](2-praktikum-token-abilities/screenshot-projecr-mandiri/11.%20Delete-Delete.png)

### Ringkasan Hasil

| Token | Aksi | Hasil |
|---|---|---|
| read | GET | 200 |
| read | DELETE | 403 |
| manage | POST | berhasil |
| manage | DELETE | 200 |
| edit | PUT | 200 |
| edit | DELETE | 403 |
| delete | DELETE | 200 |

---

# 3. CRUD

Tiga sumber data tersedia dengan operasi buat, baca, ubah, dan hapus.

| Sumber data | Buat | Baca | Ubah | Hapus |
|---|---|---|---|---|
| Kategori | `POST /categories` | `GET /categories`, `GET /category/{id}` | `PUT /category/{id}` | `DELETE /category/{id}` |
| Produk | `POST /products` | `GET /products`, `GET /product/{id}` | `PUT` dan `PATCH /product/{id}` | `DELETE /product/{id}` |
| Penjualan | `POST /penjualans` | `GET /penjualans`, `GET /penjualan/{id}` | `PUT /penjualan/{id}` | `DELETE /penjualan/{id}` |

Produk mendukung unggah foto saat dibuat (`multipart/form-data`, field `foto`). Data yang tidak ditemukan pada rute ubah dan hapus menghasilkan **404**.

## 3.1 Kategori

**Tambah data kategori**: `POST /api/categories`

![Tambah kategori 1](1-praktikum-auth-sanctum/screenshot-project-mandiri/5.MenambahkanDataCategories.png)

![Tambah kategori 2](1-praktikum-auth-sanctum/screenshot-project-mandiri/6.MenambahkanDataCategories2.png)

![Tambah kategori 3](1-praktikum-auth-sanctum/screenshot-project-mandiri/7.MenambahkanDataCategories3.png)

**Lihat semua**: `GET /api/categories`

![Semua kategori](1-praktikum-auth-sanctum/screenshot-project-mandiri/8.MenampilkanSemuaCategories.png)

**Lihat satu**: `GET /api/category/{id}`

![Satu kategori](1-praktikum-auth-sanctum/screenshot-project-mandiri/9.MenampilkaSalahSatuCategories.png)

**Ubah**: `PUT /api/category/{id}`

![Ubah kategori](1-praktikum-auth-sanctum/screenshot-project-mandiri/10.MengubahSalahSatuCategories.png)

**Hapus**: `DELETE /api/category/{id}`

![Hapus kategori](1-praktikum-auth-sanctum/screenshot-project-mandiri/11.MenghapusSalahSatuCategories.png)

## 3.2 Produk

**Tambah produk**: `POST /api/products` dengan body `nama`, `deskripsi`, `harga`, dan `category_id`.

![Tambah produk](1-praktikum-auth-sanctum/screenshot-project-mandiri/12.MenambahkanProduk.png)

**Tambah produk dengan foto**: `POST /api/products` memakai Multipart/Form, field `foto` bertipe File. Kolom `foto` pada respons berisi path file yang tersimpan.

![Tambah produk dengan foto](1-praktikum-auth-sanctum/screenshot-project-mandiri/13.MenambahkanProdukDenganFoto.png)

**Lihat semua**: `GET /api/products`

![Semua produk](1-praktikum-auth-sanctum/screenshot-project-mandiri/14.MenampilkanSemuaProduk.png)

**Lihat satu**: `GET /api/product/{id}`

![Satu produk](1-praktikum-auth-sanctum/screenshot-project-mandiri/15.MenampilkanSalahSatuProduk.png)

**Ubah**: `PUT /api/product/{id}`

![Ubah produk](1-praktikum-auth-sanctum/screenshot-project-mandiri/16.MengubahProduk.png)

## 3.3 Penjualan

**Tambah**: `POST /api/penjualans` dengan body `product_id`, `jumlah`, `total_harga`, dan `tanggal`.

![Tambah penjualan](1-praktikum-auth-sanctum/screenshot-project-mandiri/17.MenambahkanPenjualan.png)

![Tambah penjualan kedua](1-praktikum-auth-sanctum/screenshot-project-mandiri/18.MenambahkanPenjualan2.png)

**Lihat semua**: `GET /api/penjualans`

![Semua penjualan](1-praktikum-auth-sanctum/screenshot-project-mandiri/19.MenampilkanSemuaPenjualan.png)

**Hapus**: `DELETE /api/penjualan/{id}`

![Hapus penjualan](1-praktikum-auth-sanctum/screenshot-project-mandiri/20.MenghapusSalahSatuPenjualan.png)

Endpoint lain pada tabel di atas yang tidak ditampilkan (misalnya lihat satu dan ubah penjualan) memakai pola yang sama.

---

# 4. Validation

Input divalidasi dengan `$request->validate()` sebelum disimpan. Jika gagal, API mengembalikan **422 Unprocessable Content** beserta pesan kesalahan per kolom, dan data tidak disimpan.

| Sumber data | Aturan |
|---|---|
| Register | `name` wajib; `email` wajib, format email, dan unik; `password` minimal 8 karakter dan harus dikonfirmasi |
| Login | `email` dan `password` wajib; `mode` hanya boleh `read`, `edit`, `delete`, atau `manage` |
| Kategori | `nama` wajib, teks, maksimal 255 karakter |
| Produk | `nama` dan `deskripsi` wajib; `harga` dan `stok` bilangan bulat minimal 0; `foto` opsional, harus gambar maksimal 2 MB; `category_id` harus ada di tabel `categories` |
| Penjualan | `product_id` harus ada di tabel `products`; `jumlah` bilangan bulat minimal 1; `total_harga` bilangan bulat minimal 0; `tanggal` harus berupa tanggal |

Contoh aturan validasi produk saat menambah data:

```php
$data = $request->validate([
    'nama'        => 'required|string|max:255',
    'deskripsi'   => 'required|string',
    'harga'       => 'required|integer|min:0',
    'stok'        => 'required|integer|min:0',
    'foto'        => 'nullable|image|max:2048',
    'category_id' => 'required|exists:categories,id',
]);
```

Pada produk, `PUT` mewajibkan semua kolom, sedangkan `PATCH` memakai aturan `sometimes` sehingga hanya kolom yang dikirim yang divalidasi.

## Pengujian Validasi (HTTPie)

Request dikirim memakai token mode `manage` (izin `toko:create`) dengan data yang sengaja salah. Hasil yang diharapkan: **422**, disertai pesan kesalahan untuk setiap kolom yang tidak valid, dan data tidak tersimpan.

**Produk**: `POST /api/products` dengan `nama` kosong, `harga` berupa teks, dan `category_id` yang tidak ada. Response berisi pesan kesalahan untuk `nama`, `deskripsi`, `harga`, `stok`, dan `category_id`.

![Validasi produk](screenshot-validasi-dan-testing/1.Validasi-Produk.png)

**Penjualan**: `POST /api/penjualans` dengan `product_id` yang tidak ada, `jumlah` 0, `total_harga` negatif, dan `tanggal` bukan tanggal.

![Validasi penjualan](screenshot-validasi-dan-testing/2.Validasi-Penjualan.png)

**Kategori**: `POST /api/categories` dengan `nama` kosong.

![Validasi kategori](screenshot-validasi-dan-testing/3.Validasi-Kategori.png)

Bukti lain: Latihan 1 (login dengan password salah, **422**) di bagian 1.1, dan tes otomatis `validasi gagal mengembalikan 422` di bagian 5.

---

# 5. Integration Testing

Integration test menguji alur API secara utuh: request masuk, melewati autentikasi, otorisasi, dan validasi, lalu menyentuh database dan menghasilkan response. Tes berada di `tests/Feature/ProductApiTest.php` dan memakai `RefreshDatabase` dengan database SQLite di memori, jadi data asli tidak tersentuh.

| Tes | Yang diperiksa | Hasil yang diharapkan |
|---|---|---|
| `login berhasil mengembalikan token` | Login dengan akun valid | 200, response berisi `token` dan `abilities` |
| `tanpa token ditolak` | Akses `/api/products` tanpa token | 401 |
| `token read tidak boleh menambah produk` | Token `toko:read` mengirim POST | 403 |
| `validasi gagal mengembalikan 422` | POST produk dengan data kosong | 422, error pada kolom wajib |
| `bisa menambah produk` | POST produk dengan data lengkap | 201, data ada di tabel `products` |
| `bisa mengubah produk` | PATCH harga produk | 200, harga berubah di database |
| `bisa menghapus produk` | DELETE produk | 200, data hilang dari database |

Contoh isi tes:

```php
public function test_token_read_tidak_boleh_menambah_produk(): void
{
    Sanctum::actingAs(User::factory()->create(), ['toko:read']);

    $this->postJson('/api/products', [])->assertForbidden();
}
```

Hasil menjalankan integration test (`php artisan test --testsuite=Feature`):

![Hasil integration test](screenshot-validasi-dan-testing/4.Hasil-Integration-Test.png)

Hasil seluruh tes ada di bagian [Hasil Menjalankan Tes](#hasil-menjalankan-tes).

---

# 6. Unit Testing

Unit test menguji satu potongan logika secara terpisah, tanpa database dan tanpa HTTP. Yang diuji adalah method `kurangiStok` pada model `Product`, yang mengurangi stok dan menolak pengurangan melebihi stok yang ada. Kolom `stok` ditambahkan lewat migrasi `add_stok_to_products_table`.

```php
public function kurangiStok(int $jumlah): void
{
    if ($jumlah > $this->stok) {
        throw new \InvalidArgumentException('Stok tidak cukup');
    }
    $this->stok -= $jumlah;
}
```

Tes berada di `tests/Unit/ProductTest.php`:

| Tes | Yang diperiksa | Hasil yang diharapkan |
|---|---|---|
| `stok berkurang` | Stok 10 dikurangi 3 | Stok menjadi 7 |
| `stok tidak cukup melempar error` | Stok 2 dikurangi 5 | Melempar `InvalidArgumentException` |

```php
public function test_stok_berkurang(): void
{
    $produk = new Product(['stok' => 10]);
    $produk->kurangiStok(3);

    $this->assertSame(7, $produk->stok);
}
```

Hasil menjalankan unit test (`php artisan test --testsuite=Unit`):

![Hasil unit test](screenshot-validasi-dan-testing/5.Hasil-Unit-Test.png)

---

# Hasil Menjalankan Tes

Hasil `php artisan test` (unit test dan integration test, termasuk dua tes bawaan Laravel `ExampleTest`):

```
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true

   PASS  Tests\Unit\ProductTest
  ✓ stok berkurang
  ✓ stok tidak cukup melempar error

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response

   PASS  Tests\Feature\ProductApiTest
  ✓ login berhasil mengembalikan token
  ✓ tanpa token ditolak
  ✓ token read tidak boleh menambah produk
  ✓ validasi gagal mengembalikan 422
  ✓ bisa menambah produk
  ✓ bisa mengubah produk
  ✓ bisa menghapus produk

  Tests:    11 passed (22 assertions)
  Duration: 1.40s
```

---

# Kesimpulan

Project ini memenuhi enam persyaratan praktikum:

1. **Autentikasi** dengan Laravel Sanctum (register, login, token Bearer, logout).
2. **Otorisasi** dengan token abilities (`read`, `edit`, `delete`, `manage`).
3. **CRUD** untuk kategori, produk, dan penjualan.
4. **Validasi** input pada register, login, dan semua rute tambah dan ubah.
5. **Integration testing** pada alur API produk (7 tes).
6. **Unit testing** pada logika `kurangiStok` (2 tes).

Seluruh tes otomatis lulus (11 tes, 22 assertion).