<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanSimpananBeasiswa extends Model
{
    protected $table = 'pengaturan_simpanan_beasiswa';

    protected $fillable = [
        'bunga_persen',
        'admin_persen',
        'denda_persen',
        'minimum_saldo_bunga',
        'jangka_waktu_bulan',
        'berlaku_mulai',
        'aktif',
    ];

    protected $casts = [
        'bunga_persen' => 'decimal:4',
        'admin_persen' => 'decimal:4',
        'denda_persen' => 'decimal:4',
        'minimum_saldo_bunga' => 'decimal:2',
        'jangka_waktu_bulan' => 'integer',
        'berlaku_mulai' => 'date',
        'aktif' => 'boolean',
    ];
}
