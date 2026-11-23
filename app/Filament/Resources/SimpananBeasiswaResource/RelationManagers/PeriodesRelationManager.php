<?php

namespace App\Filament\Resources\SimpananBeasiswaResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PeriodesRelationManager extends RelationManager
{
    protected static string $relationship = 'periodes';

    protected static ?string $title = 'Riwayat Periode Simpanan';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nomor_periode')
            ->columns([
                Tables\Columns\TextColumn::make('nomor_periode')
                    ->label('Periode Ke')
                    ->sortable(),

                Tables\Columns\TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->date('d/m/Y'),

                Tables\Columns\TextColumn::make('tanggal_jatuh_tempo')
                    ->label('Jatuh Tempo')
                    ->date('d/m/Y'),

                Tables\Columns\TextColumn::make('tanggal_selesai')
                    ->label('Tanggal Selesai')
                    ->date('d/m/Y')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('saldo_awal')
                    ->label('Saldo Awal')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('total_setoran')
                    ->label('Total Setoran')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('total_bunga_kotor')
                    ->label('Bunga Kotor')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('total_biaya_admin')
                    ->label('Biaya Admin')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('total_bunga_bersih')
                    ->label('Bunga Bersih')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('saldo_akhir')
                    ->label('Saldo Akhir')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'berjalan' => 'Berjalan',
                        'jatuh_tempo' => 'Jatuh Tempo',
                        'selesai' => 'Selesai',
                        default => ucfirst($state),
                    })
                    ->color(fn ($state) => match ($state) {
                        'berjalan' => 'success',
                        'jatuh_tempo' => 'warning',
                        'selesai' => 'gray',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('nomor_periode', 'desc');
    }
}
