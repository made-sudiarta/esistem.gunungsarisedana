<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SukarelaResource\Pages;
use App\Models\Sukarela;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SukarelaResource extends Resource
{
    protected static ?string $model = Sukarela::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Simpanan Sukarela';

    protected static ?string $modelLabel = 'Simpanan Sukarela';

    protected static ?string $pluralModelLabel = 'Simpanan Sukarela';

    protected static ?string $title = 'Simpanan Sukarela';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Simpanan Sukarela')
                ->description('Lengkapi data simpanan sukarela')
                ->schema([
                    Forms\Components\Grid::make(2)
                        ->schema([
                            Forms\Components\TextInput::make('no_rek')
                                ->label('No. Rekening')
                                ->required()
                                ->numeric()
                                ->unique(ignoreRecord: true),

                            Forms\Components\DatePicker::make('tanggal_terdaftar')
                                ->label('Tanggal Terdaftar')
                                ->default(now())
                                ->required(),

                            Forms\Components\Select::make('group_id')
                                ->label('Kolektor')
                                ->relationship('groups', 'group')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->createOptionForm([
                                    Forms\Components\TextInput::make('group')
                                        ->label('Nama Group')
                                        ->required()
                                        ->maxLength(255),
                                ])
                                ->createOptionAction(fn ($action) => $action
                                    ->label('Tambah Group Kolektor')
                                    ->modalHeading('Form Group Kolektor Baru')
                                    ->modalButton('Simpan')
                                ),

                            Forms\Components\Select::make('member_id')
                                ->label('Anggota')
                                ->relationship('members', 'nama_lengkap')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->createOptionForm([
                                    Forms\Components\Grid::make(2)
                                        ->schema([
                                            Forms\Components\DatePicker::make('tanggal_bergabung')
                                                ->label('Tanggal Bergabung')
                                                ->default(now()),

                                            Forms\Components\TextInput::make('nia')
                                                ->label('NIA (No. Induk Anggota)')
                                                ->required()
                                                ->maxLength(20),

                                            Forms\Components\TextInput::make('nik')
                                                ->label('NIK')
                                                ->maxLength(16),

                                            Forms\Components\TextInput::make('nama_lengkap')
                                                ->label('Nama Lengkap')
                                                ->required()
                                                ->maxLength(255)
                                                ->columnSpanFull(),

                                            Forms\Components\TextInput::make('tempat_lahir')
                                                ->label('Tempat Lahir')
                                                ->maxLength(255),

                                            Forms\Components\DatePicker::make('tanggal_lahir')
                                                ->label('Tanggal Lahir'),

                                            Forms\Components\Textarea::make('alamat')
                                                ->label('Alamat')
                                                ->rows(3)
                                                ->columnSpanFull(),

                                            Forms\Components\TextInput::make('no_hp')
                                                ->label('No. Handphone')
                                                ->tel(),

                                            Forms\Components\Select::make('jenis_id')
                                                ->label('Jenis Anggota')
                                                ->relationship('jenis', 'jenis')
                                                ->searchable()
                                                ->preload()
                                                ->required()
                                                ->createOptionForm([
                                                    Forms\Components\TextInput::make('jenis')
                                                        ->label('Jenis')
                                                        ->required()
                                                        ->maxLength(255),

                                                    Forms\Components\TextInput::make('keterangan')
                                                        ->label('Keterangan')
                                                        ->maxLength(255),
                                                ])
                                                ->createOptionAction(fn ($action) => $action
                                                    ->label('Tambah Jenis Anggota')
                                                    ->modalHeading('Form Jenis Anggota Baru')
                                                    ->modalButton('Simpan')
                                                ),
                                        ]),
                                ])
                                ->createOptionAction(fn ($action) => $action
                                    ->label('Tambah Anggota Baru')
                                    ->modalHeading('Form Anggota Baru')
                                    ->modalButton('Simpan')
                                ),
                            Forms\Components\TextInput::make('nama_lengkap')
                                ->label('Nama Lengkap')
                                ->required()
                                ->maxLength(255),

                            
                            Forms\Components\Select::make('pekerjaan')
                                ->label('Pekerjaan')
                                ->options([
                                    'Karyawan Swasta' => 'Karyawan Swasta',
                                    'PNS' => 'PNS',
                                    'PPPK' => 'PPPK',
                                    'Wiraswasta' => 'Wiraswasta',
                                    'Mengurus Rumah Tangga' => 'Mengurus Rumah Tangga',
                                    'Pelajar/Mahasiswa' => 'Pelajar/Mahasiswa',
                                ])
                                ->searchable()
                                ->native(false)
                                ->required()
                                ->placeholder('Pilih Pekerjaan'),

                            
                            Forms\Components\Textarea::make('alamat')
                                ->label('Alamat')
                                ->columnSpanFull(),
                            
                            Forms\Components\Textarea::make('keterangan')
                                ->label('Keterangan')
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('members.nia')
                    ->label('NIA')
                    ->formatStateUsing(function ($state, $record) {
                        $nia = str_pad($state ?? '', 5, '0', STR_PAD_LEFT);
                        $keterangan = $record->members?->jenis?->keterangan ?? '-';

                        return $nia . ' / ' . $keterangan;
                    })
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereHas('members', function (Builder $query) use ($search) {
                            $query->where('nia', 'like', "%{$search}%")
                                ->orWhereHas('jenis', function (Builder $query) use ($search) {
                                    $query->where('keterangan', 'like', "%{$search}%");
                                });
                        });
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('no_rek')
                    ->label('No. Rekening')
                    ->formatStateUsing(function ($state, $record) {
                        $noRek = str_pad($state ?? '', 5, '0', STR_PAD_LEFT);
                        $kolektor = $record->groups?->group ?? '-';

                        $bulanRomawi = [
                            1 => 'I', 2 => 'II', 3 => 'III',
                            4 => 'IV', 5 => 'V', 6 => 'VI',
                            7 => 'VII', 8 => 'VIII',
                            9 => 'IX', 10 => 'X',
                            11 => 'XI', 12 => 'XII',
                        ];

                        $tanggal = $record->tanggal_terdaftar
                            ? \Carbon\Carbon::parse($record->tanggal_terdaftar)
                            : null;

                        $bulan = $tanggal
                            ? $bulanRomawi[(int) $tanggal->format('n')]
                            : '-';

                        $tahun = $tanggal?->format('Y') ?? '-';

                        return "{$noRek}/KGS/{$kolektor}/{$bulan}/{$tahun}";
                    })
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->where('no_rek', 'like', "%{$search}%")
                            ->orWhereHas('groups', function (Builder $query) use ($search) {
                                $query->where('group', 'like', "%{$search}%");
                            });
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('nama_lengkap')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('alamat')
                    ->label('Alamat')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('saldo')
                    ->label('Saldo')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(30)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('deleted_at')
                    ->label('Dihapus Pada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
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
            'index' => Pages\ListSukarelas::route('/'),
            'create' => Pages\CreateSukarela::route('/create'),
            'edit' => Pages\EditSukarela::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
