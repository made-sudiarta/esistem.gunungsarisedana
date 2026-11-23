<?php

namespace App\Filament\Resources\SukarelaResource\Pages;

use App\Filament\Resources\SukarelaResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateSukarela extends CreateRecord
{
    protected static string $resource = SukarelaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreateFormAction(): \Filament\Actions\Action
    {
        return parent::getCreateFormAction()
            ->label('Simpan Data');
    }
    public static function canCreateAnother(): bool
    {
        return false;
    }
    protected function getCancelFormAction(): \Filament\Actions\Action
    {
        return parent::getCancelFormAction()
            ->label('Batalkan');
    }
}
