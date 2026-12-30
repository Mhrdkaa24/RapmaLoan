<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $table = 'stock_movements';

    protected $fillable = [
        'item_id',
        'user_id',
        'loan_id',
        'tipe',
        'stok_sebelum',
        'stok_sesudah',
        'jumlah',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'stok_sebelum' => 'integer',
            'stok_sesudah' => 'integer',
            'jumlah' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(loan::class, 'loan_id');
    }
}
