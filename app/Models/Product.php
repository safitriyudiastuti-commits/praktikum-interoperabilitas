<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['nama', 'deskripsi', 'harga', 'foto', 'category_id', 'stok'];

    public function kurangiStok(int $jumlah): void
    {
        if ($jumlah > $this->stok) {
            throw new \InvalidArgumentException('Stok tidak cukup');
        }
        $this->stok -= $jumlah;
    }
}

