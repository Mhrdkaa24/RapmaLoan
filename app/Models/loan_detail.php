<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class loan_detail extends Model
{
    protected $table = 'loan_details';

    protected $fillable = [
        'loan_id',
        'item_id',
        'jumlah_pinjam',
        'kondisi_awal',
        'kondisi_kembali',
        'catatan',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(loan::class, 'loan_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
