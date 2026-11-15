# Luckybitsbyb API: Praktikum Token Abilities

Lanjutan dari praktikum Auth Sanctum pada project toko online sederhana
(kategori, produk, dan penjualan) dengan **Laravel 13**.
Kali ini token Bearer dibatasi dengan **abilities** (izin): satu token hanya
boleh melakukan aksi yang izinnya dibawa token itu. Pengujian memakai **HTTPie**.

## Mode Login dan Izin Token

| Mode | Izin yang dibawa token | Boleh melakukan |
|---|---|---|
| `read` | `toko:read` | lihat data |
| `edit` | `toko:read`, `toko:update` | lihat dan ubah data |
| `delete` | `toko:read`, `toko:delete` | lihat dan hapus data |
| `manage` | `toko:read`, `toko:create`, `toko:update`, `toko:delete` | semua aksi |

## Izin dan Endpoint

Semua endpoint diawali `/api`, dan semua butuh `Authorization: Bearer <token>`.

| Izin | Method | Endpoint |
|---|---|---|
| `toko:read` | GET | `/categories`, `/category/{id}`, `/products`, `/product/{id}`, `/penjualans`, `/penjualan/{id}` |
| `toko:create` | POST | `/categories`, `/products`, `/penjualans` |
| `toko:update` | PUT, PATCH | `/category/{id}`, `/product/{id}` (PUT dan PATCH), `/penjualan/{id}` |
| `toko:delete` | DELETE | `/category/{id}`, `/product/{id}`, `/penjualan/{id}` |

Kalau token tidak punya izin yang diminta route, request ditolak dengan **403**.
Kalau tidak ada token sama sekali, hasilnya **401**.

---

# Pengujian

Akun yang dipakai: `safitri@test.com`. Header `Accept: application/json` selalu ditambahkan.
Aksi tulis diuji pada data uji supaya data toko yang asli tidak terhapus.

## 1. Token mode `read`

**Login** dengan `mode: read`. Response berisi `"abilities": ["toko:read"]`.

![Login mode read](screenshot-projecr-mandiri/1.%20Login-Read.png)

**Lihat data** (`GET`) memakai token read: **200**, berhasil.

![Read GET](screenshot-projecr-mandiri/2.%20Read-Get.png)

**Hapus data** (`DELETE`) memakai token read: **403**, ditolak karena token tidak punya izin `toko:delete`.

![Read DELETE](screenshot-projecr-mandiri/3.%20Read-Delete.png)

## 2. Token mode `manage`

**Login** dengan `mode: manage`. Response berisi keempat izin.

![Login mode manage](screenshot-projecr-mandiri/4.%20Login-Manage.png)

**Tambah data** (`POST /api/categories`) memakai token manage: **200**, data berhasil dibuat.

![Manage POST](screenshot-projecr-mandiri/5.%20Manage-Post.png)

**Hapus data** (`DELETE`) memakai token manage: **200**, berhasil.

![Manage DELETE](screenshot-projecr-mandiri/6.%20Manage-Delete.png)

## 3. Token mode `edit`

**Login** dengan `mode: edit`. Response berisi `toko:read` dan `toko:update`.

![Login mode edit](screenshot-projecr-mandiri/7.%20Login-Edit.png)

**Ubah data** (`PUT`) memakai token edit: **200**, berhasil.

![Edit PUT](screenshot-projecr-mandiri/8.%20Edit-Put.png)

**Hapus data** (`DELETE`) memakai token edit: **403**, ditolak karena token edit tidak boleh menghapus.

![Edit DELETE](screenshot-projecr-mandiri/9.%20Edit-Delete.png)

## 4. Token mode `delete`

**Login** dengan `mode: delete`. Response berisi `toko:read` dan `toko:delete`.

![Login mode delete](screenshot-projecr-mandiri/10.%20Login-Delete.png)

**Hapus data** (`DELETE`) memakai token delete: **200**, berhasil.

![Delete DELETE](screenshot-projecr-mandiri/11.%20Delete-Delete.png)

## Ringkasan Hasil

| Token | Aksi | Hasil |
|---|---|---|
| read | GET | 200 |
| read | DELETE | 403 |
| manage | POST | 200 |
| manage | DELETE | 200 |
| edit | PUT | 200 |
| edit | DELETE | 403 |
| delete | DELETE | 200 |