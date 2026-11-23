<?php

namespace App\Services;

use App\Models\PengaturanSimpananBeasiswa;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class PengaturanSimpananBeasiswaService
{
    public function getBerlakuPada($tanggal): PengaturanSimpananBeasiswa
    {
        $tanggal = Carbon::parse($tanggal)->toDateString();

        $pengaturan = PengaturanSimpananBeasiswa::query()
            ->where('aktif', true)
            ->whereDate('berlaku_mulai', '<=', $tanggal)
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first();

        if (! $pengaturan) {
            throw ValidationException::withMessages([
                'pengaturan' => 'Tidak ditemukan pengaturan simpanan beasiswa yang berlaku pada tanggal tersebut.',
            ]);
        }

        return $pengaturan;
    }
}
