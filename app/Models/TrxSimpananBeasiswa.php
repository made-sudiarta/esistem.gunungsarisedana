<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrxSimpananBeasiswa extends Model
{
    protected $table = 'trx_simpanan_beasiswas';

    protected $fillable = [
        'simpanan_beasiswa_id',
        'periode_id',
        'tanggal_trx',
        'jenis',
        'nominal',
        'saldo_sebelum',
        'saldo_sesudah',
        'bunga_kotor',
        'biaya_admin',
        'denda',
        'dana_diterima',
        'keterangan',
        'created_by',
    ];

    protected $casts = [
        'tanggal_trx' => 'date',
        'nominal' => 'decimal:2',
        'saldo_sebelum' => 'decimal:2',
        'saldo_sesudah' => 'decimal:2',
        'bunga_kotor' => 'decimal:2',
        'biaya_admin' => 'decimal:2',
        'denda' => 'decimal:2',
        'dana_diterima' => 'decimal:2',
    ];

    public function simpananBeasiswa(): BelongsTo
    {
        return $this->belongsTo(SimpananBeasiswa::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeSimpananBeasiswa::class, 'periode_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
