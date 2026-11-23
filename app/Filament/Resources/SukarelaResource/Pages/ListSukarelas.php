<?php

namespace App\Filament\Resources\SukarelaResource\Pages;

use App\Filament\Resources\SukarelaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListSukarelas extends ListRecords
{
    protected static string $resource = SukarelaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Rekening Baru')
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Resources\SukarelaResource\Widgets\SukarelaGroupStats::class,
        ];
    }

    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();

        $groupId = request()->query('group_id');

        if (filled($groupId)) {
            $query->where('group_id', $groupId);
        }

        return $query;
    }
}
