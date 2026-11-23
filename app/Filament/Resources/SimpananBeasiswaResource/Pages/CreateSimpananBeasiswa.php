<?php

namespace App\Filament\Resources\SimpananBeasiswaResource\Pages;

use App\Filament\Resources\SimpananBeasiswaResource;
use App\Models\SimpananBeasiswa;
use App\Models\PeriodeSimpananBeasiswa;
use App\Services\PengaturanSimpananBeasiswaService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class CreateSimpananBeasiswa extends CreateRecord
{
    protected static string $resource = SimpananBeasiswaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {

            // Tanggal mulai periode pertama
            $tanggalMulai = Carbon::parse($data['tanggal_terdaftar']);

            // Ambil pengaturan berdasarkan tanggal efektif
            $pengaturan = app(
                PengaturanSimpananBeasiswaService::class
            )->getBerlakuPada($tanggalMulai);

            // Ambil nilai pengaturan
            $bunga = $pengaturan->bunga_persen;
            $admin = $pengaturan->admin_persen;
            $denda = $pengaturan->denda_persen;
            $minimumSaldo = $pengaturan->minimum_saldo_bunga;
            $jangkaWaktu = $pengaturan->jangka_waktu_bulan;

            // Nomor rekening otomatis lima digit
            $nomorTerakhir = SimpananBeasiswa::withTrashed()
                ->lockForUpdate()
                ->max('no_rek');

            $nomorBaru = str_pad(
                ((int) $nomorTerakhir) + 1,
                5,
                '0',
                STR_PAD_LEFT
            );

            // Buat rekening simpanan
            $simpanan = SimpananBeasiswa::create([
                'no_rek' => $nomorBaru,
                'member_id' => $data['member_id'],

                'nik' => $data['nik'],
                'nama_lengkap' => $data['nama_lengkap'],
                'pekerjaan' => $data['pekerjaan'],
                'tempat_lahir' => $data['tempat_lahir'],
                'tanggal_lahir' => $data['tanggal_lahir'],
                'alamat' => $data['alamat'],

                'tanggal_terdaftar' => $tanggalMulai,
                'saldo' => 0,
                'status' => 'aktif',
            ]);

            // Buat periode pertama dengan snapshot pengaturan
            PeriodeSimpananBeasiswa::create([
                'simpanan_beasiswa_id' => $simpanan->id,
                'nomor_periode' => 1,

                'tanggal_mulai' => $tanggalMulai,
                'tanggal_jatuh_tempo' => $tanggalMulai
                    ->copy()
                    ->addMonthsNoOverflow($jangkaWaktu),

                'status' => 'berjalan',

                // Snapshot pengaturan saat periode dibuat
                'bunga_persen' => $bunga,
                'admin_persen' => $admin,
                'denda_persen' => $denda,
                'minimum_saldo_bunga' => $minimumSaldo,
                'jangka_waktu_bulan' => $jangkaWaktu,

                'saldo_awal' => 0,
                'total_setoran' => 0,
                'total_pokok_ditarik' => 0,
                'total_bunga_kotor' => 0,
                'total_biaya_admin' => 0,
                'total_bunga_bersih' => 0,
                'total_denda' => 0,
                'saldo_akhir' => 0,
            ]);

            return $simpanan;
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
