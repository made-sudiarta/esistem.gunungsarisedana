<?php

namespace App\Filament\Resources\SimpananBeasiswaResource\Pages;

use App\Filament\Resources\SimpananBeasiswaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSimpananBeasiswa extends EditRecord
{
    protected static string $resource = SimpananBeasiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
