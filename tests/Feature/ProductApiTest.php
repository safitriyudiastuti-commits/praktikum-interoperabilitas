<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    private function dataProduk(int $categoryId): array
    {
        return [
            'nama' => 'Pulpen',
            'deskripsi' => 'Pulpen hitam 0.5',
            'harga' => 3000,
            'stok' => 50,
            'category_id' => $categoryId,
        ];
    }

    public function test_login_berhasil_mengembalikan_token(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
            'mode' => 'manage',
        ])->assertOk()->assertJsonStructure(['token', 'abilities']);
    }

    public function test_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
    }

    public function test_token_read_tidak_boleh_menambah_produk(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['toko:read']);

        $this->postJson('/api/products', [])->assertForbidden();
    }

    public function test_validasi_gagal_mengembalikan_422(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['toko:create']);

        $this->postJson('/api/products', ['nama' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama', 'deskripsi', 'harga', 'stok', 'category_id']);
    }

    public function test_bisa_menambah_produk(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['toko:create']);
        $kategori = Category::create(['nama' => 'ATK']);

        $this->postJson('/api/products', $this->dataProduk($kategori->id))
            ->assertCreated();

        $this->assertDatabaseHas('products', ['nama' => 'Pulpen']);
    }

    public function test_bisa_mengubah_produk(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['toko:update']);
        $kategori = Category::create(['nama' => 'ATK']);
        $produk = Product::create($this->dataProduk($kategori->id));

        $this->patchJson("/api/product/{$produk->id}", ['harga' => 5000])
            ->assertOk();

        $this->assertDatabaseHas('products', ['id' => $produk->id, 'harga' => 5000]);
    }

    public function test_bisa_menghapus_produk(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['toko:delete']);
        $kategori = Category::create(['nama' => 'ATK']);
        $produk = Product::create($this->dataProduk($kategori->id));

        $this->deleteJson("/api/product/{$produk->id}")->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $produk->id]);
    }
}