<?php

namespace App\Filament\Resources\PostingBungaSimpananBeasiswaResource\Pages;

use App\Filament\Resources\PostingBungaSimpananBeasiswaResource;
use App\Services\PostingBungaSimpananBeasiswaService;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class ListPostingBungaSimpananBeasiswas extends ListRecords
{
    protected static string $resource = PostingBungaSimpananBeasiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('previewBunga')
                ->label('Pratinjau Perhitungan')
                ->icon('heroicon-o-eye')
                ->color('info')
                ->form([
                    DatePicker::make('bulan')
                        ->label('Pilih Bulan')
                        ->displayFormat('F Y')
                        ->format('Y-m-d')
                        ->default(now('Asia/Makassar')->subMonth()->startOfMonth())
                        ->required(),
                ])
                ->action(function (array $data) {
                    $bulan = Carbon::parse($data['bulan'])
                        ->startOfMonth()
                        ->toDateString();

                    try {
                        $hasil = app(PostingBungaSimpananBeasiswaService::class)
                            ->preview($bulan);
                    } catch (ValidationException $e) {
                        Notification::make()
                            ->title('Tidak dapat membuat pratinjau')
                            ->body(collect($e->errors())->flatten()->implode(' '))
                            ->danger()
                            ->send();

                        return;
                    }

                    if (empty($hasil)) {
                        Notification::make()
                            ->title('Tidak ada bunga yang perlu diposting')
                            ->body('Tidak ditemukan rekening yang memenuhi ketentuan bunga untuk bulan tersebut.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $totalSaldo = collect($hasil)->sum('saldo_akhir_bulan');
                    $totalKotor = collect($hasil)->sum('bunga_kotor');
                    $totalAdmin = collect($hasil)->sum('biaya_admin');
                    $totalBersih = collect($hasil)->sum('bunga_bersih');

                    $rupiah = fn ($nominal) => 'Rp ' . number_format(
                        $nominal,
                        2,
                        ',',
                        '.'
                    );

                    $rows = '';

                    foreach ($hasil as $item) {
                        $rows .= '<tr>
                            <td>' . e($item['no_rek']) . '</td>
                            <td>' . e($item['nama']) . '</td>
                            <td style="text-align:right">' . $rupiah($item['saldo_akhir_bulan']) . '</td>
                            <td style="text-align:right">' . $rupiah($item['bunga_kotor']) . '</td>
                            <td style="text-align:right">' . $rupiah($item['biaya_admin']) . '</td>
                            <td style="text-align:right">' . $rupiah($item['bunga_bersih']) . '</td>
                        </tr>';
                    }

                    $html = '
                        <div style="overflow-x:auto">
                            <p><strong>Bulan:</strong> ' .
                                e(Carbon::parse($bulan)->translatedFormat('F Y')) .
                            '</p>
                            <p><strong>Jumlah rekening:</strong> ' . count($hasil) . '</p>
                            <table style="width:100%;border-collapse:collapse;font-size:12px">
                                <thead>
                                    <tr>
                                        <th style="text-align:left;padding:6px;border-bottom:1px solid #ddd">No. Rekening</th>
                                        <th style="text-align:left;padding:6px;border-bottom:1px solid #ddd">Nama</th>
                                        <th style="text-align:right;padding:6px;border-bottom:1px solid #ddd">Saldo</th>
                                        <th style="text-align:right;padding:6px;border-bottom:1px solid #ddd">Bunga Kotor</th>
                                        <th style="text-align:right;padding:6px;border-bottom:1px solid #ddd">Admin</th>
                                        <th style="text-align:right;padding:6px;border-bottom:1px solid #ddd">Bunga Bersih</th>
                                    </tr>
                                </thead>
                                <tbody>' . $rows . '</tbody>
                            </table>
                            <hr style="margin:12px 0">
                            <p>Total saldo: <strong>' . $rupiah($totalSaldo) . '</strong></p>
                            <p>Total bunga kotor: <strong>' . $rupiah($totalKotor) . '</strong></p>
                            <p>Total biaya admin: <strong>' . $rupiah($totalAdmin) . '</strong></p>
                            <p>Total bunga bersih: <strong>' . $rupiah($totalBersih) . '</strong></p>
                        </div>
                    ';

                    Notification::make()
                        ->title('Pratinjau Bunga ' . Carbon::parse($bulan)->translatedFormat('F Y'))
                        ->body(new HtmlString($html))
                        ->persistent()
                        ->info()
                        ->send();
                }),

            Actions\Action::make('postingBunga')
                ->label('Posting Bunga')
                ->icon('heroicon-o-calculator')
                ->color('success')
                ->form([
                    DatePicker::make('bulan')
                        ->label('Bulan yang Diposting')
                        ->displayFormat('F Y')
                        ->format('Y-m-d')
                        ->default(now('Asia/Makassar')->subMonth()->startOfMonth())
                        ->required(),
                ])
                ->requiresConfirmation()
                ->modalHeading('Konfirmasi Posting Bunga')
                ->modalDescription('Pastikan pratinjau sudah diperiksa. Posting akan menambahkan bunga bersih ke saldo rekening dan tidak dapat diulang untuk bulan yang sama.')
                ->action(function (array $data) {
                    $bulan = Carbon::parse($data['bulan'])
                        ->startOfMonth()
                        ->toDateString();

                    try {
                        $posting = app(PostingBungaSimpananBeasiswaService::class)
                            ->post($bulan, auth()->id());

                        Notification::make()
                            ->title('Posting bunga berhasil')
                            ->body(
                                'Bulan: ' .
                                Carbon::parse($posting->bulan)->translatedFormat('F Y') .
                                '. Jumlah rekening: ' . $posting->jumlah_rekening .
                                '. Total bunga bersih: Rp ' .
                                number_format($posting->total_bunga_bersih, 2, ',', '.')
                            )
                            ->success()
                            ->persistent()
                            ->send();
                    } catch (ValidationException $e) {
                        Notification::make()
                            ->title('Posting bunga gagal')
                            ->body(collect($e->errors())->flatten()->implode(' '))
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }
}
