<?php

namespace App\Filament\Resources\PostingBungaSimpananBeasiswaResource\Pages;

use App\Filament\Resources\PostingBungaSimpananBeasiswaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPostingBungaSimpananBeasiswa extends EditRecord
{
    protected static string $resource = PostingBungaSimpananBeasiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
