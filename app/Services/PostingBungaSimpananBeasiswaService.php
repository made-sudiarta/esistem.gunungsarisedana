<?php

namespace App\Services;

use App\Models\BungaSimpananBeasiswa;
use App\Models\PeriodeSimpananBeasiswa;
use App\Models\PostingBungaSimpananBeasiswa;
use App\Models\SimpananBeasiswa;
use App\Models\TrxSimpananBeasiswa;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostingBungaSimpananBeasiswaService
{
    /**
     * Mengambil rincian perhitungan bunga untuk satu bulan.
     */
    public function preview(string $bulan): array
    {
        $awalBulan = Carbon::parse($bulan)->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();

        if (PostingBungaSimpananBeasiswa::whereDate('bulan', $awalBulan)->exists()) {
            throw ValidationException::withMessages([
                'bulan' => 'Bunga untuk bulan ini sudah pernah diposting.',
            ]);
        }

        $periodes = PeriodeSimpananBeasiswa::query()
            ->with('simpananBeasiswa')
            ->whereDate('tanggal_mulai', '<=', $akhirBulan)
            ->where(function ($query) use ($akhirBulan) {
                $query->whereNull('tanggal_selesai')
                    ->orWhereDate('tanggal_selesai', '>=', $akhirBulan);
            })
            ->get();

        $hasil = [];

        foreach ($periodes as $periode) {
            $rekening = $periode->simpananBeasiswa;

            if (! $rekening) {
                continue;
            }

            // Bulan pertama periode tidak mendapatkan bunga.
            if (
                $periode->tanggal_mulai->format('Y-m') ===
                $awalBulan->format('Y-m')
            ) {
                continue;
            }

            // Saldo historis diambil dari transaksi terakhir
            // sampai tanggal kalender terakhir bulan tersebut.
            $transaksiTerakhir = TrxSimpananBeasiswa::query()
                ->where('periode_id', $periode->id)
                ->whereDate('tanggal_trx', '<=', $akhirBulan)
                ->orderByDesc('tanggal_trx')
                ->orderByDesc('id')
                ->first();

            $saldoAkhir = $transaksiTerakhir
                ? (float) $transaksiTerakhir->saldo_sesudah
                : (float) $periode->saldo_awal;

            // Periode kedua dan seterusnya wajib melewati saldo minimum.
            if (
                $periode->nomor_periode >= 2 &&
                $saldoAkhir <= (float) $periode->minimum_saldo_bunga
            ) {
                continue;
            }

            if ($saldoAkhir <= 0) {
                continue;
            }

            // Pastikan belum ada bunga untuk periode dan bulan ini.
            if (
                BungaSimpananBeasiswa::query()
                    ->where('periode_id', $periode->id)
                    ->whereDate('bulan', $awalBulan)
                    ->exists()
            ) {
                continue;
            }

            $bungaKotor = round(
                $saldoAkhir * ((float) $periode->bunga_persen / 100),
                2
            );

            $biayaAdmin = round(
                $bungaKotor * ((float) $periode->admin_persen / 100),
                2
            );

            $bungaBersih = round($bungaKotor - $biayaAdmin, 2);

            if ($bungaBersih <= 0) {
                continue;
            }

            $hasil[] = [
                'rekening_id' => $rekening->id,
                'no_rek' => $rekening->no_rek,
                'nama' => $rekening->nama_lengkap,
                'periode_id' => $periode->id,
                'nomor_periode' => $periode->nomor_periode,
                'saldo_akhir_bulan' => $saldoAkhir,
                'bunga_persen' => (float) $periode->bunga_persen,
                'admin_persen' => (float) $periode->admin_persen,
                'bunga_kotor' => $bungaKotor,
                'biaya_admin' => $biayaAdmin,
                'bunga_bersih' => $bungaBersih,
            ];
        }

        return $hasil;
    }

    /**
     * Melakukan posting bunga secara permanen.
     */
    public function post(string $bulan, ?int $userId = null): PostingBungaSimpananBeasiswa
    {
        $awalBulan = Carbon::parse($bulan)->startOfMonth();

        return DB::transaction(function () use ($awalBulan, $userId) {
            // Lock bulan posting agar tidak terjadi posting bersamaan.
            $sudahPosting = PostingBungaSimpananBeasiswa::query()
                ->whereDate('bulan', $awalBulan)
                ->lockForUpdate()
                ->exists();

            if ($sudahPosting) {
                throw ValidationException::withMessages([
                    'bulan' => 'Bulan tersebut sudah pernah diposting.',
                ]);
            }

            // Hitung ulang saat posting, jangan memakai hasil preview lama.
            $hasil = $this->preview($awalBulan->toDateString());

            $totalSaldo = 0;
            $totalBungaKotor = 0;
            $totalBiayaAdmin = 0;
            $totalBungaBersih = 0;

            foreach ($hasil as $item) {
                $totalSaldo += $item['saldo_akhir_bulan'];
                $totalBungaKotor += $item['bunga_kotor'];
                $totalBiayaAdmin += $item['biaya_admin'];
                $totalBungaBersih += $item['bunga_bersih'];
            }

            $posting = PostingBungaSimpananBeasiswa::create([
                'bulan' => $awalBulan->toDateString(),
                'tanggal_posting' => now('Asia/Makassar'),
                'jumlah_rekening' => count($hasil),
                'total_saldo' => round($totalSaldo, 2),
                'total_bunga_kotor' => round($totalBungaKotor, 2),
                'total_biaya_admin' => round($totalBiayaAdmin, 2),
                'total_bunga_bersih' => round($totalBungaBersih, 2),
                'created_by' => $userId,
                'status' => 'posted',
            ]);

            foreach ($hasil as $item) {
                $rekening = SimpananBeasiswa::query()
                    ->lockForUpdate()
                    ->findOrFail($item['rekening_id']);

                $periodeBunga = PeriodeSimpananBeasiswa::query()
                    ->lockForUpdate()
                    ->findOrFail($item['periode_id']);

                // Simpan detail bunga pada periode yang menghasilkan bunga.
                BungaSimpananBeasiswa::create([
                    'periode_id' => $periodeBunga->id,
                    'bulan' => $awalBulan->toDateString(),
                    'saldo_akhir_bulan' => $item['saldo_akhir_bulan'],
                    'bunga_persen' => $item['bunga_persen'],
                    'admin_persen' => $item['admin_persen'],
                    'bunga_kotor' => $item['bunga_kotor'],
                    'biaya_admin' => $item['biaya_admin'],
                    'bunga_bersih' => $item['bunga_bersih'],
                ]);

                // Akumulasi laporan pada periode yang menghasilkan bunga.
                $periodeBunga->increment(
                    'total_bunga_kotor',
                    $item['bunga_kotor']
                );

                $periodeBunga->increment(
                    'total_biaya_admin',
                    $item['biaya_admin']
                );

                $periodeBunga->increment(
                    'total_bunga_bersih',
                    $item['bunga_bersih']
                );

                // Bunga dikreditkan pada saldo rekening saat posting.
                // Jika rekening sudah berganti periode, transaksi bunga
                // masuk ke periode terbaru agar saldo berjalan tetap tercatat.
                $periodePencatatan = $rekening->periodes()
                    ->orderByDesc('tanggal_mulai')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if (! $periodePencatatan) {
                    $periodePencatatan = $periodeBunga;
                }

                $saldoSebelum = (float) $rekening->saldo;
                $saldoSesudah = round(
                    $saldoSebelum + $item['bunga_bersih'],
                    2
                );

                TrxSimpananBeasiswa::create([
                    'simpanan_beasiswa_id' => $rekening->id,
                    'periode_id' => $periodePencatatan->id,
                    'tanggal_trx' => now('Asia/Makassar')->toDateString(),
                    'jenis' => 'bunga',
                    'nominal' => $item['bunga_bersih'],
                    'saldo_sebelum' => $saldoSebelum,
                    'saldo_sesudah' => $saldoSesudah,
                    'bunga_kotor' => $item['bunga_kotor'],
                    'biaya_admin' => $item['biaya_admin'],
                    'denda' => 0,
                    'dana_diterima' => $item['bunga_bersih'],
                    'keterangan' => 'Posting bunga bulan ' .
                        $awalBulan->translatedFormat('F Y'),
                    'created_by' => $userId,
                ]);

                $rekening->update([
                    'saldo' => $saldoSesudah,
                ]);

                $periodePencatatan->increment(
                    'saldo_akhir',
                    $item['bunga_bersih']
                );
            }

            return $posting;
        }, 3);
    }
}
