<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanStatusHistory extends Model
{
    protected $table = 'loan_status_histories';

    protected $fillable = [
        'loan_id',
        'user_id',
        'status_dari',
        'status_ke',
        'catatan',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(loan::class, 'loan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
