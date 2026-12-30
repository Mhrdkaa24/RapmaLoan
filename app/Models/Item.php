<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $fillable = [
        'category_id',
        'kode_barang',
        'nama_barang',
        'gambar',
        'ikon',
        'deskripsi',
        'stok_total',
        'stok_tersedia',
        'kondisi',
        'lokasi_penyimpanan',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function loanDetails(): HasMany
    {
        return $this->hasMany(loan_detail::class);
    }
}
