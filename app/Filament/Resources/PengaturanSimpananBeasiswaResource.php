<?php

namespace App\Filament\Resources;

use App\Models\PengaturanSimpananBeasiswa;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Filament\Resources\PengaturanSimpananBeasiswaResource\Pages;

class PengaturanSimpananBeasiswaResource extends Resource
{
    protected static ?string $model = PengaturanSimpananBeasiswa::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Pengaturan Beasiswa';

    protected static ?string $modelLabel = 'Pengaturan Simpanan Beasiswa';

    protected static ?string $pluralModelLabel = 'Pengaturan Simpanan Beasiswa';

    protected static ?string $navigationGroup = 'Simpanan Beasiswa';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('berlaku_mulai')
                ->label('Mulai Berlaku')
                ->required()
                ->native(false)
                ->displayFormat('d/m/Y')
                ->unique(ignoreRecord: true),

            Forms\Components\TextInput::make('bunga_persen')
                ->label('Bunga per Bulan (%)')
                ->numeric()
                ->required()
                ->minValue(0)
                ->maxValue(100)
                ->step(0.1)
                ->formatStateUsing(fn ($state) => $state !== null
                    ? number_format((float) $state, 1, '.', '')
                    : null)
                ->suffix('%'),

            Forms\Components\TextInput::make('admin_persen')
                ->label('Biaya Administrasi (%)')
                ->numeric()
                ->required()
                ->minValue(0)
                ->maxValue(100)
                ->step(0.1)
                ->formatStateUsing(fn ($state) => $state !== null
                    ? number_format((float) $state, 1, '.', '')
                    : null)
                ->suffix('%'),

            Forms\Components\TextInput::make('denda_persen')
                ->label('Denda Penarikan Sebelum Jatuh Tempo (%)')
                ->numeric()
                ->required()
                ->minValue(0)
                ->maxValue(100)
                ->step(0.1)
                ->formatStateUsing(fn ($state) => $state !== null
                    ? number_format((float) $state, 1, '.', '')
                    : null)
                ->suffix('%'),

            Forms\Components\TextInput::make('minimum_saldo_bunga')
                ->label('Saldo Minimum Mendapatkan Bunga')
                ->numeric()
                ->required()
                ->minValue(0)
                ->step(1)
                ->formatStateUsing(fn ($state) => $state !== null
                    ? number_format((float) $state, 0, '.', '')
                    : null)
                ->prefix('Rp'),

            Forms\Components\TextInput::make('jangka_waktu_bulan')
                ->label('Jangka Waktu Periode')
                ->numeric()
                ->required()
                ->minValue(1)
                ->suffix('Bulan'),

            Forms\Components\Toggle::make('aktif')
                ->label('Pengaturan Aktif')
                ->default(true)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('berlaku_mulai')
                    ->label('Mulai Berlaku')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('bunga_persen')
                    ->label('Bunga')
                    ->suffix('%'),

                Tables\Columns\TextColumn::make('admin_persen')
                    ->label('Biaya Admin')
                    ->suffix('%'),

                Tables\Columns\TextColumn::make('denda_persen')
                    ->label('Denda')
                    ->suffix('%'),

                Tables\Columns\TextColumn::make('minimum_saldo_bunga')
                    ->label('Saldo Minimum')
                    ->money('IDR', locale: 'id'),

                Tables\Columns\TextColumn::make('jangka_waktu_bulan')
                    ->label('Jangka Waktu')
                    ->suffix(' bulan'),

                Tables\Columns\IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('berlaku_mulai', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPengaturanSimpananBeasiswas::route('/'),
            'create' => Pages\CreatePengaturanSimpananBeasiswa::route('/create'),
            'edit' => Pages\EditPengaturanSimpananBeasiswa::route('/{record}/edit'),
        ];
    }
}
