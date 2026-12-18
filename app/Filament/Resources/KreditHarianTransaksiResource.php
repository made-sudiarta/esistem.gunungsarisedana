<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KreditHarianTransaksiResource\Pages;
use App\Models\KreditHarianTransaksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class KreditHarianTransaksiResource extends Resource
{
    protected static ?string $model = KreditHarianTransaksi::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationLabel = 'Transaksi Harian';
    protected static ?string $navigationGroup = 'Pinjaman Harian';

    protected static ?string $modelLabel = 'Transaksi Pinjaman Harian';
    protected static ?string $pluralModelLabel = 'Transaksi Pinjaman Harian';
    protected static ?string $title = 'Transaksi Pinjaman Harian';

    /*
    |--------------------------------------------------------------------------
    | FORM
    |--------------------------------------------------------------------------
    */

    public static function form(Form $form): Form
    {
        return $form->schema([

            Forms\Components\Repeater::make('items')
                ->label('Transaksi Kredit Harian')
                ->schema([

                    Forms\Components\Select::make('kredit_harian_id')
                        ->label('Nomor Kredit')
                        ->relationship(
                            name: 'kreditHarian',
                            titleAttribute: 'no_pokok',
                            modifyQueryUsing: fn ($query) =>
                                $query->where('sisa_pokok', '>', 0)
                        )
                        ->searchable(['no_pokok', 'nama_lengkap'])
                        ->getOptionLabelFromRecordUsing(
                            fn ($record) =>
                                $record->no_pokok . ' — ' . $record->nama_lengkap
                        )
                        ->required(),

                    Forms\Components\TextInput::make('jumlah')
                        ->label('Jumlah Pembayaran')
                        ->numeric()
                        ->required()
                        ->prefix('Rp'),

                    Forms\Components\DateTimePicker::make('tanggal_transaksi')
                        ->label('Tanggal Transaksi')
                        ->default(now())
                        ->required(),

                ])
                ->columns(3)
                ->defaultItems(1)
                ->addActionLabel('Tambah Transaksi')
                ->reorderable(false)
                ->required(),

        ])
        ->columns(1);
    }

    /*
    |--------------------------------------------------------------------------
    | TABLE
    |--------------------------------------------------------------------------
    */

    public static function table(Table $table): Table
    {
        return $table

            ->defaultSort('tanggal_transaksi', 'desc')

            ->columns([

                // TANGGAL TRANSAKSI
                Tables\Columns\TextColumn::make('tanggal_transaksi')
                    ->label('Tanggal')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                // NOMOR POKOK FORMAT ROMAWI
                Tables\Columns\TextColumn::make('no_pokok')
                    ->label('No Pokok')
                    ->getStateUsing(function ($record) {

                        $kredit = $record->kreditHarian;

                        if (! $kredit) {
                            return '-';
                        }

                        // Nomor urut 5 digit
                        $nomor = str_pad(
                            $kredit->no_pokok,
                            5,
                            '0',
                            STR_PAD_LEFT
                        );

                        // Kode koperasi
                        $kode = 'KGSH';

                        // Bulan Romawi berdasarkan tanggal pengajuan
                        $bulan = Carbon::parse(
                            $kredit->tanggal_pengajuan
                        )->month;

                        $bulanRomawi = [
                            1 => 'I',
                            2 => 'II',
                            3 => 'III',
                            4 => 'IV',
                            5 => 'V',
                            6 => 'VI',
                            7 => 'VII',
                            8 => 'VIII',
                            9 => 'IX',
                            10 => 'X',
                            11 => 'XI',
                            12 => 'XII',
                        ];

                        $romawi = $bulanRomawi[$bulan];

                        // Tahun pengajuan
                        $tahun = Carbon::parse(
                            $kredit->tanggal_pengajuan
                        )->format('Y');

                        return "{$nomor}/{$kode}/{$romawi}/{$tahun}";
                    }),

                // NAMA PEMINJAM
                Tables\Columns\TextColumn::make('kreditHarian.nama_lengkap')
                    ->label('Nama Peminjam')
                    ->searchable(),

                // TOTAL PEMBAYARAN
                Tables\Columns\TextColumn::make('jumlah')
                    ->label('Total Bayar')
                    ->money('IDR')
                    ->sortable(),

                // SISA POKOK
                Tables\Columns\TextColumn::make('sisa_pokok')
                    ->label('Sisa Pokok')
                    ->getStateUsing(function ($record) {

                        $kredit = $record->kreditHarian;

                        if (! $kredit) {
                            return 0;
                        }

                        // Hitung total kredit
                        $plafond = (float) $kredit->plafond;
                        $bunga = (float) $kredit->bunga_persen;
                        $admin = (float) $kredit->admin_persen;

                        $totalKredit = $plafond
                            + ($plafond * ($bunga + $admin) / 100);

                        // Total pembayaran sampai transaksi ini
                        $totalBayar = KreditHarianTransaksi::query()
                            ->where(
                                'kredit_harian_id',
                                $record->kredit_harian_id
                            )
                            ->where('id', '<=', $record->id)
                            ->sum('jumlah');

                        return max(0, $totalKredit - $totalBayar);
                    })
                    ->money('IDR')
                    ->sortable(),

            ])

            /*
            |--------------------------------------------------------------------------
            | ACTIONS
            |--------------------------------------------------------------------------
            */

            ->actions([

                Tables\Actions\Action::make('cetak')
                    ->label('Kuitansi')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn ($record) => route(
                        'kredit-harian.kuitansi',
                        ['id' => $record->id]
                    ))
                    ->openUrlInNewTab(),

            ])

            /*
            |--------------------------------------------------------------------------
            | FILTERS
            |--------------------------------------------------------------------------
            */

            ->filters([

                // FILTER HARI INI
                Tables\Filters\Filter::make('today')
                    ->label('Hari Ini')
                    ->default()
                    ->query(fn (Builder $query) =>
                        $query->whereDate(
                            'tanggal_transaksi',
                            now()
                        )
                    ),

                // FILTER RENTANG TANGGAL
                Tables\Filters\Filter::make('tanggal')
                    ->label('Filter Tanggal')
                    ->form([

                        Forms\Components\DatePicker::make('dari')
                            ->label('Dari Tanggal'),

                        Forms\Components\DatePicker::make('sampai')
                            ->label('Sampai Tanggal'),

                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {

                        $dari = $data['dari'] ?? null;
                        $sampai = $data['sampai'] ?? null;

                        return $query

                            ->when(
                                $dari,
                                fn (Builder $q) =>
                                    $q->whereDate(
                                        'tanggal_transaksi',
                                        '>=',
                                        $dari
                                    )
                            )

                            ->when(
                                $sampai,
                                fn (Builder $q) =>
                                    $q->whereDate(
                                        'tanggal_transaksi',
                                        '<=',
                                        $sampai
                                    )
                            );
                    }),

            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ELOQUENT QUERY
    |--------------------------------------------------------------------------
    */

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['kreditHarian']);
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PAGES
    |--------------------------------------------------------------------------
    */

    public static function getPages(): array
    {
        return [

            'index' => Pages\ListKreditHarianTransaksis::route('/'),

            'create' => Pages\CreateKreditHarianTransaksi::route('/create'),

            // 'edit' => Pages\EditKreditHarianTransaksi::route('/{record}/edit'),

        ];
    }
}
