<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeSimpananBeasiswa extends Model
{
    protected $table = 'periode_simpanan_beasiswas';

    protected $fillable = [
        'simpanan_beasiswa_id',
        'nomor_periode',
        'tanggal_mulai',
        'tanggal_jatuh_tempo',
        'tanggal_selesai',
        'tanggal_pencairan',
        'status',

        'bunga_persen',
        'admin_persen',
        'denda_persen',
        'minimum_saldo_bunga',
        'jangka_waktu_bulan',

        'saldo_awal',
        'total_setoran',
        'total_pokok_ditarik',
        'total_bunga_kotor',
        'total_biaya_admin',
        'total_bunga_bersih',
        'total_denda',
        'saldo_akhir',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_jatuh_tempo' => 'date',
        'tanggal_selesai' => 'date',
        'tanggal_pencairan' => 'date',

        'bunga_persen' => 'decimal:4',
        'admin_persen' => 'decimal:4',
        'denda_persen' => 'decimal:4',
        'minimum_saldo_bunga' => 'decimal:2',

        'saldo_awal' => 'decimal:2',
        'total_setoran' => 'decimal:2',
        'total_pokok_ditarik' => 'decimal:2',
        'total_bunga_kotor' => 'decimal:2',
        'total_biaya_admin' => 'decimal:2',
        'total_bunga_bersih' => 'decimal:2',
        'total_denda' => 'decimal:2',
        'saldo_akhir' => 'decimal:2',
    ];

    public function simpananBeasiswa(): BelongsTo
    {
        return $this->belongsTo(SimpananBeasiswa::class);
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(TrxSimpananBeasiswa::class, 'periode_id');
    }

    public function bungaBulanan(): HasMany
    {
        return $this->hasMany(BungaSimpananBeasiswa::class, 'periode_id');
    }
}
