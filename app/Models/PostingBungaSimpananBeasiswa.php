<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostingBungaSimpananBeasiswa extends Model
{
    protected $table = 'posting_bunga_simpanan_beasiswas';

    protected $fillable = [
        'bulan',
        'tanggal_posting',
        'jumlah_rekening',
        'total_saldo',
        'total_bunga_kotor',
        'total_biaya_admin',
        'total_bunga_bersih',
        'created_by',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'bulan' => 'date',
        'tanggal_posting' => 'datetime',
        'jumlah_rekening' => 'integer',
        'total_saldo' => 'decimal:2',
        'total_bunga_kotor' => 'decimal:2',
        'total_biaya_admin' => 'decimal:2',
        'total_bunga_bersih' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
