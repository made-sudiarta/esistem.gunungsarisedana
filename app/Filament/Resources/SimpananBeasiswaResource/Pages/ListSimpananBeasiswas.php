<?php

namespace App\Filament\Resources\SimpananBeasiswaResource\Pages;

use App\Filament\Resources\SimpananBeasiswaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSimpananBeasiswas extends ListRecords
{
    protected static string $resource = SimpananBeasiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Buka Rekening')
                ->icon('heroicon-o-plus'),
        ];
    }
}
