<?php

namespace App\Filament\Resources\SimpananBeasiswaResource\RelationManagers;

use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TransaksisRelationManager extends RelationManager
{
    protected static string $relationship = 'trx_simpanan_beasiswas';

    protected static ?string $title = 'Riwayat Transaksi';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('jenis')
            ->columns([
                Tables\Columns\TextColumn::make('tanggal_trx')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('jenis')
                    ->label('Jenis Transaksi')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'setoran' => 'Setoran',
                        'penarikan' => 'Penarikan',
                        'bunga' => 'Bunga',
                        'biaya_admin' => 'Biaya Admin',
                        'denda' => 'Denda',
                        default => ucfirst($state),
                    })
                    ->color(fn ($state) => match ($state) {
                        'setoran', 'bunga' => 'success',
                        'penarikan', 'denda' => 'danger',
                        'biaya_admin' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('nominal')
                    ->label('Nominal')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('saldo_sebelum')
                    ->label('Saldo Sebelum')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('saldo_sesudah')
                    ->label('Saldo Sesudah')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(40),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Petugas'),
            ])
            ->defaultSort('tanggal_trx', 'desc')
            ->headerActions([
                // Transaksi dibuat melalui tombol Setoran/Penarikan,
                // bukan ditambahkan manual dari riwayat.
            ])
            ->actions([
                // Riwayat transaksi tidak diedit langsung.
            ]);
    }
}
