<?php

namespace App\Filament\Resources\TrxSukarelaResource\Pages;

use App\Filament\Resources\TrxSukarelaResource;
use App\Models\Sukarela;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTrxSukarela extends CreateRecord
{
    protected static string $resource = TrxSukarelaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {

            $tanggal = $data['tanggal_trx'];

            $transaksis = $data['transaksis'] ?? [];

            if (empty($transaksis)) {
                throw ValidationException::withMessages([
                    'data.transaksis' => 'Minimal harus ada satu transaksi.',
                ]);
            }

            $recordPertama = null;

            foreach ($transaksis as $transaksi) {

                $sukarela = Sukarela::findOrFail(
                    $transaksi['sukarela_id']
                );

                $debit = (float) ($transaksi['debit'] ?? 0);
                $kredit = (float) ($transaksi['kredit'] ?? 0);

                if ($debit > 0 && $kredit > 0) {
                    throw ValidationException::withMessages([
                        'data.transaksis' =>
                            'Setoran dan penarikan tidak boleh diisi bersamaan.',
                    ]);
                }

                if ($debit <= 0 && $kredit <= 0) {
                    throw ValidationException::withMessages([
                        'data.transaksis' =>
                            'Isi nominal setoran atau penarikan.',
                    ]);
                }

                $record = $sukarela->trx_sukarelas()->create([
                    'tanggal_trx' => $tanggal,
                    'debit' => $debit,
                    'kredit' => $kredit,
                    'keterangan' => $transaksi['keterangan'] ?? null,
                ]);

                if (! $recordPertama) {
                    $recordPertama = $record;
                }
            }

            return $recordPertama;
        });
    }
}
