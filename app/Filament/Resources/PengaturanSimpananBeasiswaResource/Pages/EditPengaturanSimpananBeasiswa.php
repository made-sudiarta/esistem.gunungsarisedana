<?php

namespace App\Filament\Resources\PengaturanSimpananBeasiswaResource\Pages;

use App\Filament\Resources\PengaturanSimpananBeasiswaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPengaturanSimpananBeasiswa extends EditRecord
{
    protected static string $resource = PengaturanSimpananBeasiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
