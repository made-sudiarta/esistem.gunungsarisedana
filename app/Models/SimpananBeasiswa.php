<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimpananBeasiswa extends Model
{
    use SoftDeletes;

    protected $table = 'simpanan_beasiswas';

    protected $fillable = [
        'no_rek',
        'member_id',

        'nik',
        'nama_lengkap',
        'pekerjaan',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',

        'tanggal_terdaftar',
        'saldo',
        'status',
    ];

    protected $casts = [
        'tanggal_terdaftar' => 'date',
        'tanggal_lahir' => 'date',
        'saldo' => 'decimal:2',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function periodes(): HasMany
    {
        return $this->hasMany(PeriodeSimpananBeasiswa::class);
    }

    public function trx_simpanan_beasiswas(): HasMany
    {
        return $this->hasMany(TrxSimpananBeasiswa::class);
    }

    public function periodeAktif()
    {
        return $this->hasOne(PeriodeSimpananBeasiswa::class)
            ->whereIn('status', ['berjalan', 'jatuh_tempo'])
            ->latestOfMany();
    }
}
