<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostingBungaSimpananBeasiswaResource\Pages;
use App\Models\PostingBungaSimpananBeasiswa;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PostingBungaSimpananBeasiswaResource extends Resource
{
    protected static ?string $model = PostingBungaSimpananBeasiswa::class;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationLabel = 'Posting Bunga';

    protected static ?string $modelLabel = 'Posting Bunga';

    protected static ?string $pluralModelLabel = 'Posting Bunga Simpanan Beasiswa';

    protected static ?string $navigationGroup = 'Simpanan Beasiswa';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('bulan')
                    ->label('Bulan Posting')
                    ->date('F Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('tanggal_posting')
                    ->label('Tanggal Posting')
                    ->dateTime('d/m/Y H:i')
                    ->timezone('Asia/Makassar'),

                Tables\Columns\TextColumn::make('jumlah_rekening')
                    ->label('Jumlah Rekening')
                    ->numeric(),

                Tables\Columns\TextColumn::make('total_saldo')
                    ->label('Total Saldo')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_bunga_kotor')
                    ->label('Bunga Kotor')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('total_biaya_admin')
                    ->label('Biaya Admin')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('total_bunga_bersih')
                    ->label('Bunga Bersih')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Diposting Oleh')
                    ->default('-'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string =>
                        $state === 'posted' ? 'success' : 'warning'
                    ),
            ])
            ->defaultSort('bulan', 'desc')
            ->actions([
                // Riwayat posting tidak diedit secara manual.
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPostingBungaSimpananBeasiswas::route('/'),
        ];
    }
}
