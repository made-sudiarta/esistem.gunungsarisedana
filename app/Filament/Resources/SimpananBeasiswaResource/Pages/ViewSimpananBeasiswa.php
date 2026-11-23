<?php

namespace App\Filament\Resources\SimpananBeasiswaResource\Pages;

use App\Filament\Resources\SimpananBeasiswaResource;
use Filament\Actions;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewSimpananBeasiswa extends ViewRecord
{
    protected static string $resource = SimpananBeasiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->label('Edit Rekening'),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Informasi Rekening')
                    ->schema([
                        TextEntry::make('no_rek')
                            ->label('Nomor Rekening')
                            ->formatStateUsing(function ($state, $record) {
                                $bulanRomawi = [
                                    1 => 'I', 2 => 'II', 3 => 'III',
                                    4 => 'IV', 5 => 'V', 6 => 'VI',
                                    7 => 'VII', 8 => 'VIII',
                                    9 => 'IX', 10 => 'X',
                                    11 => 'XI', 12 => 'XII',
                                ];

                                $tanggal = $record->tanggal_terdaftar;

                                return str_pad($state, 5, '0', STR_PAD_LEFT)
                                    . '/TW/KGS/'
                                    . $bulanRomawi[$tanggal->month]
                                    . '/'
                                    . $tanggal->format('Y');
                            }),

                        TextEntry::make('tanggal_terdaftar')
                            ->label('Tanggal Pembukaan')
                            ->date('d/m/Y'),

                        TextEntry::make('saldo')
                            ->label('Saldo Saat Ini')
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('status')
                            ->label('Status Rekening')
                            ->badge()
                            ->color(fn ($state) => $state === 'aktif' ? 'success' : 'gray'),
                    ])
                    ->columns(2),

                Section::make('Identitas Pemilik Rekening')
                    ->schema([
                        TextEntry::make('nik')
                            ->label('NIK'),

                        TextEntry::make('nama_lengkap')
                            ->label('Nama Lengkap'),

                        TextEntry::make('pekerjaan')
                            ->label('Pekerjaan'),

                        TextEntry::make('tempat_lahir')
                            ->label('Tempat Lahir'),

                        TextEntry::make('tanggal_lahir')
                            ->label('Tanggal Lahir')
                            ->date('d/m/Y'),

                        TextEntry::make('alamat')
                            ->label('Alamat')
                            ->columnSpanFull(),

                        TextEntry::make('member.nia')
                            ->label('NIA Anggota'),

                        TextEntry::make('member.nama_lengkap')
                            ->label('Nama pada Data Anggota'),
                    ])
                    ->columns(2),

                Section::make('Periode Aktif')
                    ->schema([
                        TextEntry::make('periodeAktif.nomor_periode')
                            ->label('Periode Ke'),

                        TextEntry::make('periodeAktif.tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->date('d/m/Y'),

                        TextEntry::make('periodeAktif.tanggal_jatuh_tempo')
                            ->label('Tanggal Jatuh Tempo')
                            ->date('d/m/Y'),

                        TextEntry::make('periodeAktif.status')
                            ->label('Status Periode')
                            ->badge()
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'berjalan' => 'Berjalan',
                                'jatuh_tempo' => 'Jatuh Tempo',
                                'selesai' => 'Selesai',
                                default => '-',
                            })
                            ->color(fn ($state) => match ($state) {
                                'berjalan' => 'success',
                                'jatuh_tempo' => 'warning',
                                default => 'gray',
                            }),

                        TextEntry::make('periodeAktif.total_setoran')
                            ->label('Total Setoran Periode')
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('periodeAktif.total_bunga_bersih')
                            ->label('Total Bunga Bersih')
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columns(2),
            ]);
    }
}
