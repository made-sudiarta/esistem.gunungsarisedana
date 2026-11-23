<?php

namespace App\Filament\Resources\PengaturanSimpananBeasiswaResource\Pages;

use App\Filament\Resources\PengaturanSimpananBeasiswaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPengaturanSimpananBeasiswas extends ListRecords
{
    protected static string $resource = PengaturanSimpananBeasiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}