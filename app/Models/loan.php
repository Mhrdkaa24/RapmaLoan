<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class loan extends Model
{
    protected $table = 'loans';

    protected $fillable = [
        'user_id',
        'tanggal_pinjam',
        'tanggal_kembali_rencana',
        'tanggal_kembali_aktual',
        'status',
        'keperluan',
        'catatan_admin',
        'dibatalkan_pada',
        'pengembalian_diajukan_pada',
        'catatan_pengembalian',
        'perpanjangan_diajukan_pada',
        'tanggal_kembali_diminta',
        'alasan_perpanjangan',
        'denda',
        'overdue_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'datetime',
            'tanggal_kembali_rencana' => 'datetime',
            'tanggal_kembali_aktual' => 'datetime',
            'dibatalkan_pada' => 'datetime',
            'pengembalian_diajukan_pada' => 'datetime',
            'perpanjangan_diajukan_pada' => 'datetime',
            'tanggal_kembali_diminta' => 'datetime',
            'overdue_reminded_at' => 'datetime',
            'denda' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(loan_detail::class, 'loan_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(LoanStatusHistory::class, 'loan_id')->orderBy('created_at')->orderBy('id');
    }

    /**
     * Peminjaman dianggap terlambat bila masih aktif dan melewati tanggal kembali rencana.
     */
    public function isOverdue(): bool
    {
        return in_array($this->status, ['pending', 'disetujui'], true)
            && $this->tanggal_kembali_rencana !== null
            && $this->tanggal_kembali_rencana->lt(now()->startOfDay());
    }

    /**
     * Jumlah hari keterlambatan (0 bila tidak terlambat).
     */
    public function overdueDays(): int
    {
        if (! $this->isOverdue()) {
            return 0;
        }

        return max(0, (int) $this->tanggal_kembali_rencana->startOfDay()->diffInDays(now()->startOfDay()));
    }
}
