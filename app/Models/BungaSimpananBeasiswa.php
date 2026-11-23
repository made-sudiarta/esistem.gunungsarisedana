<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BungaSimpananBeasiswa extends Model
{
    protected $table = 'bunga_simpanan_beasiswas';

    protected $fillable = [
        'periode_id',
        'bulan',
        'saldo_akhir_bulan',
        'bunga_persen',
        'admin_persen',
        'bunga_kotor',
        'biaya_admin',
        'bunga_bersih',
    ];

    protected $casts = [
        'bulan' => 'date',
        'saldo_akhir_bulan' => 'decimal:2',
        'bunga_persen' => 'decimal:4',
        'admin_persen' => 'decimal:4',
        'bunga_kotor' => 'decimal:2',
        'biaya_admin' => 'decimal:2',
        'bunga_bersih' => 'decimal:2',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeSimpananBeasiswa::class, 'periode_id');
    }
}
