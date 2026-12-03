<?php

use App\Models\Category;
use App\Models\Penjualan;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// ================================================================
// BAGIAN 1: AKUN (register & login)
// Tidak dikunci token, karena orang harus bisa daftar/login dulu.
// ================================================================

// register : daftar akun baru (POST)
Route::post('/register', function (Request $request) {
    $data = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|min:8|confirmed',
    ]);
    $data['password'] = Hash::make($data['password']); // password disimpan dalam bentuk acak
    $user = User::create($data);
    return response()->json(['message' => 'User created', 'data' => $user], 201);
});

// login : cek email+password, lalu kasih token (POST)
// BARU (token abilities): user boleh kirim "mode" untuk menentukan izin tokennya.
Route::post('/login', function (Request $request) {
    $data = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
        // BARU: mode boleh kosong; kalau diisi hanya 4 nilai ini yang diterima
        'mode' => 'nullable|in:read,edit,delete,manage',
    ]);
    $user = User::where('email', $data['email'])->first();

    if (!$user || !Hash::check($data['password'], $user->password)) {
        throw ValidationException::withMessages(['email' => ['Email atau password salah']]);
    }

    // BARU: kalau mode tidak dikirim, otomatis 'read' (paling aman)
    $mode = $data['mode'] ?? 'read';

    // BARU: daftar izin (abilities) yang dibawa token, sesuai mode
    //   read   = hanya boleh lihat data
    //   edit   = lihat + ubah
    //   delete = lihat + hapus
    //   manage = semuanya (lihat, tambah, ubah, hapus)
    $abilities = match ($mode) {
        'read'   => ['toko:read'],
        'edit'   => ['toko:read', 'toko:update'],
        'delete' => ['toko:read', 'toko:delete'],
        'manage' => ['toko:read', 'toko:create', 'toko:update', 'toko:delete'],
        default  => ['toko:read'],
    };

    // BARU: token dibuat bersama daftar izinnya (parameter ke-2)
    $token = $user->createToken("luckybitsbyb-{$mode}", $abilities)->plainTextToken;

    return response()->json([
        'token_type' => 'Bearer',
        'token' => $token,
        'abilities' => $abilities, // BARU: biar kelihatan izinnya saat dites
    ]);
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// ================================================================
// BAGIAN 2: SEMUA ROUTE YANG WAJIB LOGIN (pakai token)
// ================================================================
Route::middleware('auth:sanctum')->group(function () {

    // ------------------------------------------------------------
    // 2A. AKUN SETELAH LOGIN (tidak butuh izin khusus)
    // ------------------------------------------------------------

    // logout : hapus token yang sedang dipakai (POST)
    Route::post('/logout', function (Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout']);
    });

    // me : data user yang sedang login (GET)
    Route::get('/me', function (Request $request) {
        return response()->json($request->user());
    });

    // logout-all : hapus SEMUA token milik user yang sedang login (POST)
    Route::post('/logout-all', function (Request $request) {
        $request->user()->tokens()->delete();
        return response()->json(['message' => 'Logout dari semua perangkat']);
    });

    // ------------------------------------------------------------
    // 2B. IZIN READ (toko:read) -> semua route yang hanya MELIHAT data (GET)
    //     Token mode read/edit/delete/manage semuanya boleh masuk sini.
    // ------------------------------------------------------------
    Route::middleware('abilities:toko:read')->group(function () {

        // ---- KATEGORI (GET) ----

        // categories : menampilkan semua data kategori (GET)
        Route::get('/categories', function () {
            $categories = Category::get();
            return response()->json(['data' => $categories]);
        });

        // category/{id} : menampilkan 1 kategori (GET)
        Route::get('/category/{id}', function ($id) {
            $category = Category::find($id);
            return response()->json(['data' => $category]);
        });

        // ---- PRODUK (GET) ----

        // products : menampilkan semua data produk (GET)
        Route::get('/products', function () {
            $products = Product::get();
            return response()->json(['data' => $products]);
        });

        // product/{id} : menampilkan 1 produk (GET)
        Route::get('/product/{id}', function ($id) {
            $product = Product::find($id);

            if (!$product) {
                return response()->json(['message' => 'Product not found'], 404);
            }

            return response()->json(['data' => $product]);
        });

        // ---- PENJUALAN (GET) ----

        // penjualans : menampilkan semua data penjualan (GET)
        Route::get('/penjualans', function () {
            $penjualans = Penjualan::get();
            return response()->json(['data' => $penjualans]);
        });

        // penjualan/{id} : menampilkan 1 penjualan (GET)
        Route::get('/penjualan/{id}', function ($id) {
            $penjualan = Penjualan::find($id);
            return response()->json(['data' => $penjualan]);
        });
    });

    // ------------------------------------------------------------
    // 2C. IZIN CREATE (toko:create) -> semua route yang MENAMBAH data (POST)
    //     Hanya token mode manage yang boleh masuk sini.
    //     BARU: setiap route sudah divalidasi dengan $request->validate()
    // ------------------------------------------------------------
    Route::middleware('abilities:toko:create')->group(function () {

        // categories : menambahkan kategori baru (POST)
        Route::post('/categories', function (Request $request) {
            // BARU: validasi input kategori
            $data = $request->validate([
                'nama' => 'required|string|max:255',
            ]);

            $category = Category::create($data);
            return response()->json(['data' => $category], 201);
        });

        // products : menambahkan produk baru, bisa sekalian upload foto (POST)
        Route::post('/products', function (Request $request) {
            // BARU: validasi input produk
            $data = $request->validate([
                'nama'        => 'required|string|max:255',
                'deskripsi'   => 'required|string',
                'harga'       => 'required|integer|min:0',
                'stok'        => 'required|integer|min:0',
                'foto'        => 'nullable|image|max:2048',
                'category_id' => 'required|exists:categories,id',
            ]);

            if ($request->hasFile('foto')) {
                $data['foto'] = $request->file('foto')->store('products', 'public');
            }

            $product = Product::create($data);
            return response()->json(['data' => $product], 201);
        });

        // penjualans : menambahkan penjualan baru (POST)
        Route::post('/penjualans', function (Request $request) {
            // BARU: validasi input penjualan
            $data = $request->validate([
                'product_id'  => 'required|exists:products,id',
                'jumlah'      => 'required|integer|min:1',
                'total_harga' => 'required|integer|min:0',
                'tanggal'     => 'required|date',
            ]);

            $penjualan = Penjualan::create($data);
            return response()->json(['data' => $penjualan], 201);
        });
    });

    // ------------------------------------------------------------
    // 2D. IZIN UPDATE (toko:update) -> semua route yang MENGUBAH data (PUT/PATCH)
    //     Token mode edit atau manage yang boleh masuk sini.
    //     BARU: setiap route sudah divalidasi dengan $request->validate()
    // ------------------------------------------------------------
    Route::middleware('abilities:toko:update')->group(function () {

        // BARU: aturan validasi produk dipakai bersama oleh PUT dan PATCH
        //   PUT   -> semua kolom 'required'
        //   PATCH -> kolom 'sometimes' (hanya divalidasi kalau dikirim)
        $aturanProduk = fn ($wajib) => [
            'nama'        => [$wajib, 'string', 'max:255'],
            'deskripsi'   => [$wajib, 'string'],
            'harga'       => [$wajib, 'integer', 'min:0'],
            'stok'        => [$wajib, 'integer', 'min:0'],
            'category_id' => [$wajib, 'exists:categories,id'],
        ];

        // category/{id} : update kategori (PUT)
        Route::put('/category/{id}', function (Request $request, $id) {
            $category = Category::findOrFail($id);
            $data = $request->validate([
                'nama' => 'required|string|max:255',
            ]);
            $category->update($data);
            return response()->json(['data' => $category]);
        });

        // product/{id} : update produk (PUT)
        Route::put('/product/{id}', function (Request $request, $id) use ($aturanProduk) {
            $product = Product::findOrFail($id);
            $product->update($request->validate($aturanProduk('required')));
            return response()->json(['data' => $product]);
        });

        // product/{id} : update sebagian data produk (PATCH)
        Route::patch('/product/{id}', function (Request $request, $id) use ($aturanProduk) {
            $product = Product::findOrFail($id);
            $product->update($request->validate($aturanProduk('sometimes')));
            return response()->json(['data' => $product]);
        });

        // penjualan/{id} : update penjualan (PUT)
        Route::put('/penjualan/{id}', function (Request $request, $id) {
            $penjualan = Penjualan::findOrFail($id);
            // BARU: validasi input penjualan
            $data = $request->validate([
                'product_id'  => 'required|exists:products,id',
                'jumlah'      => 'required|integer|min:1',
                'total_harga' => 'required|integer|min:0',
                'tanggal'     => 'required|date',
            ]);

            $penjualan->update($data);
            return response()->json(['data' => $penjualan]);
        });
    });

    // ------------------------------------------------------------
    // 2E. IZIN DELETE (toko:delete) -> semua route yang MENGHAPUS data (DELETE)
    //     Token mode delete atau manage yang boleh masuk sini.
    //     BARU: findOrFail supaya data yang tidak ada jadi 404, bukan error 500
    // ------------------------------------------------------------
    Route::middleware('abilities:toko:delete')->group(function () {

        // category/{id} : hapus kategori (DELETE)
        Route::delete('/category/{id}', function ($id) {
            $category = Category::findOrFail($id);
            $category->delete();
            return response()->json(['message' => 'Category deleted']);
        });

        // product/{id} : hapus produk (DELETE)
        Route::delete('/product/{id}', function ($id) {
            $product = Product::findOrFail($id);
            $product->delete();
            return response()->json(['message' => 'Product deleted']);
        });

        // penjualan/{id} : hapus penjualan (DELETE)
        Route::delete('/penjualan/{id}', function ($id) {
            $penjualan = Penjualan::findOrFail($id);
            $penjualan->delete();
            return response()->json(['message' => 'Penjualan deleted']);
        });
    });
});