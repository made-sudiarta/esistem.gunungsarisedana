<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TrxSukarelaResource\Pages;
use App\Filament\Resources\TrxSukarelaResource\RelationManagers;
use App\Models\TrxSukarela;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TrxSukarelaResource extends Resource
{
    // public static function shouldRegisterNavigation(): bool
    // {
    //     return false; // tidak muncul di menu
    // }
    protected static ?string $model = TrxSukarela::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Simpanan Sukarela';
    protected static ?string $modelLabel = 'Transaksi';
    protected static ?string $pluralModelLabel = 'Transaksi';
    protected static ?string $title = 'Transaksi';

    
    
    
    
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Input Transaksi Simpanan Sukarela')
                    ->description('Tentukan tanggal transaksi, kemudian masukkan beberapa transaksi untuk rekening yang berbeda.')
                    ->schema([

                        // TANGGAL TRANSAKSI
                        Forms\Components\DatePicker::make('tanggal_trx')
                            ->label('Tanggal Transaksi')
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->columnSpanFull(),

                        // MULTIPLE TRANSAKSI DALAM SATU REPEATER
                        Forms\Components\Repeater::make('transaksis')
                            ->label('Daftar Transaksi')
                            ->schema([

                                Forms\Components\Select::make('sukarela_id')
                                    ->label('Nomor Rekening')
                                    ->relationship('sukarela', 'no_rek')
                                    ->getOptionLabelFromRecordUsing(function ($record) {
                                        $noRek = str_pad($record->no_rek, 5, '0', STR_PAD_LEFT);
                                        $group = $record->groups?->group ?? 'Tanpa Group';
                                        $nama = $record->nama_lengkap
                                            ?? $record->members?->nama_lengkap
                                            ?? 'Tanpa Nama';

                                        return "{$noRek}/KGS/{$group} - {$nama}";
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                Forms\Components\TextInput::make('debit')
                                    ->label('Penarikan')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->required(),

                                Forms\Components\TextInput::make('kredit')
                                    ->label('Setoran')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->required(),

                                Forms\Components\Textarea::make('keterangan')
                                    ->label('Keterangan')
                                    ->rows(2)
                                    ->columnSpanFull(),

                            ])
                            ->columns(3)
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel('+ Tambah Transaksi')
                            ->reorderable()
                            ->cloneable()
                            ->collapsible()
                            ->columnSpanFull(),

                    ])
                    ->columns(1)
                    ->extraAttributes([
                        'x-on:keydown.enter.prevent' => "
                            if (
                                \$event.target.matches('input:not([type=submit])')
                                && !\$event.target.closest('[role=listbox]')
                            ) {
                                const fields = Array.from(
                                    \$el.querySelectorAll(
                                        'input:not([disabled]), textarea:not([disabled])'
                                    )
                                ).filter(el => el.offsetParent !== null);

                                const index = fields.indexOf(\$event.target);

                                if (index >= 0 && fields[index + 1]) {
                                    fields[index + 1].focus();
                                }
                            }
                        ",
                        'x-on:keydown.ctrl.enter.window' => "
                            \$event.preventDefault();
                            \$el.closest('form')?.requestSubmit();
                        ",
                    ]),
            ]);
    }




    
public static function table(Table $table): Table
{
    // Menghitung saldo pada posisi transaksi tertentu.
    $hitungSaldo = function ($record) {
        $sukarela = $record->sukarela;

        if (! $sukarela) {
            return [
                'sebelumnya' => 0,
                'saat_ini' => 0,
            ];
        }

        // Ambil transaksi setelah transaksi yang sedang ditampilkan.
        $transaksiBerikutnya = $sukarela->trx_sukarelas()
            ->where(function ($query) use ($record) {
                $query->whereDate('tanggal_trx', '>', $record->tanggal_trx)
                    ->orWhere(function ($query) use ($record) {
                        $query->whereDate('tanggal_trx', $record->tanggal_trx)
                            ->where('id', '>', $record->id);
                    });
            })
            ->get(['debit', 'kredit']);

        $saldoMasaDepan = $transaksiBerikutnya->sum('kredit')
            - $transaksiBerikutnya->sum('debit');

        // Saldo setelah transaksi ini.
        $saldoSaatIni = (float) $sukarela->saldo - $saldoMasaDepan;

        // Saldo sebelum transaksi ini.
        $saldoSebelumnya = $saldoSaatIni
            - ((float) $record->kredit - (float) $record->debit);

        return [
            'sebelumnya' => $saldoSebelumnya,
            'saat_ini' => $saldoSaatIni,
        ];
    };

    return $table
        ->columns([
            Tables\Columns\TextColumn::make('sukarela.no_rek_with_group')
                ->label('No.')
                ->sortable(),

            Tables\Columns\TextColumn::make('sukarela.nama_lengkap')
                ->label('Nama Lengkap')
                ->sortable(),

            Tables\Columns\TextColumn::make('tanggal_trx')
                ->label('Tanggal Transaksi')
                ->date('d/m/Y')
                ->sortable(),

            Tables\Columns\TextColumn::make('saldo_sebelumnya')
                ->label('Saldo Sebelumnya')
                ->state(fn ($record) =>
                    'Rp ' . number_format(
                        $hitungSaldo($record)['sebelumnya'],
                        0,
                        ',',
                        '.'
                    )
                ),

            Tables\Columns\TextColumn::make('debit')
                ->label('Penarikan')
                ->formatStateUsing(fn ($state) =>
                    'Rp ' . number_format($state ?? 0, 0, ',', '.')
                )
                ->sortable(),

            Tables\Columns\TextColumn::make('kredit')
                ->label('Setoran')
                ->formatStateUsing(fn ($state) =>
                    'Rp ' . number_format($state ?? 0, 0, ',', '.')
                )
                ->sortable(),

            

            Tables\Columns\TextColumn::make('saldo_saat_ini')
                ->label('Saldo Saat Ini')
                ->state(fn ($record) =>
                    'Rp ' . number_format(
                        $hitungSaldo($record)['saat_ini'],
                        0,
                        ',',
                        '.'
                    )
                ),

            Tables\Columns\TextColumn::make('deleted_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),

            Tables\Columns\TextColumn::make('created_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),

            Tables\Columns\TextColumn::make('updated_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ])
        ->filters([
            Tables\Filters\Filter::make('hari_ini')
                ->label('Hari Ini')
                ->query(fn (Builder $query): Builder =>
                    $query->whereDate('tanggal_trx', now()->toDateString())
                )
                ->default(),
        ])
        ->actions([
            Tables\Actions\EditAction::make(),
        ])
        ->bulkActions([
            Tables\Actions\BulkActionGroup::make([
                Tables\Actions\DeleteBulkAction::make(),
            ]),
        ]);
}


    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrxSukarelas::route('/'),
            'create' => Pages\CreateTrxSukarela::route('/create'),
            'edit' => Pages\EditTrxSukarela::route('/{record}/edit'),
        ];
    }
}
