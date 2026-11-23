<?php

namespace App\Filament\Resources\SukarelaResource\Widgets;

use App\Models\Group;
use App\Models\Sukarela;
use App\Filament\Resources\SukarelaResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SukarelaGroupStats extends StatsOverviewWidget
{
    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $stats = [];

        // CARD SEMUA REKENING
        $stats[] = Stat::make(
            'Semua Rekening',
            number_format(Sukarela::count(), 0, ',', '.') . ' Rekening'
        )
            ->description(
                'Total Saldo Rp ' .
                number_format(Sukarela::sum('saldo'), 0, ',', '.')
            )
            ->descriptionIcon('heroicon-m-wallet')
            ->color('primary')
            ->url(
                SukarelaResource::getUrl('index')
            );

        // CARD PER GROUP
        $groups = Group::withCount('sukarelas')
            ->withSum('sukarelas', 'saldo')
            ->get();

        foreach ($groups as $group) {

            $jumlahRekening = $group->sukarelas_count ?? 0;
            $totalSaldo = $group->sukarelas_sum_saldo ?? 0;

            $stats[] = Stat::make(
                'Group ' . $group->group,
                number_format($jumlahRekening, 0, ',', '.') . ' Rekening'
            )
                ->description(
                    'Total Saldo Rp ' .
                    number_format($totalSaldo, 0, ',', '.')
                )
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->url(
                    SukarelaResource::getUrl('index', [
                        'group_id' => $group->id,
                    ])
                );
        }

        return $stats;
    }
}
