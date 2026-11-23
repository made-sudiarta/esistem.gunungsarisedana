<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SimpananBeasiswaResource\Pages;
use App\Models\SimpananBeasiswa;
use App\Models\Member;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

use Filament\Tables\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use App\Models\TrxSimpananBeasiswa;
use App\Models\PeriodeSimpananBeasiswa;

use App\Filament\Resources\SimpananBeasiswaResource\RelationManagers;

class SimpananBeasiswaResource extends Resource
{
    protected static ?string $model = SimpananBeasiswa::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = 'Simpanan Beasiswa';

    protected static ?string $modelLabel = 'Simpanan Beasiswa';

    protected static ?string $pluralModelLabel = 'Simpanan Beasiswa';

    protected static ?string $navigationGroup = 'Simpanan Beasiswa';

    protected static ?int $navigationSort = 5;

    
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Rekening')
                    ->schema([
                        Forms\Components\TextInput::make('no_rek')
                            ->label('Nomor Rekening')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Dibuat otomatis'),

                        Forms\Components\Select::make('member_id')
                            ->label('Referensi Anggota')
                            ->relationship(
                                name: 'member',
                                titleAttribute: 'nama_lengkap'
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('Pilih anggota yang terkait dengan rekening ini.'),
                        
                        Forms\Components\DatePicker::make('tanggal_terdaftar')
                            ->label('Tanggal Pembukaan')
                            ->default(now())
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required(),

                        Forms\Components\TextInput::make('saldo')
                            ->label('Saldo')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->disabled()
                            ->dehydrated()
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Identitas Pemilik Rekening')
                    ->description('Data identitas disimpan sebagai salinan tersendiri pada rekening Simpanan Beasiswa.')
                    ->schema([
                        Forms\Components\TextInput::make('nik')
                            ->label('NIK')
                            ->numeric()
                            ->length(16)
                            ->maxLength(16)
                            ->required(),

                        Forms\Components\TextInput::make('nama_lengkap')
                            ->label('Nama Lengkap')
                            ->maxLength(255)
                            ->required(),

                        Forms\Components\TextInput::make('pekerjaan')
                            ->label('Pekerjaan')
                            ->maxLength(255)
                            ->required(),

                        Forms\Components\TextInput::make('tempat_lahir')
                            ->label('Tempat Lahir')
                            ->maxLength(255)
                            ->required(),

                        Forms\Components\DatePicker::make('tanggal_lahir')
                            ->label('Tanggal Lahir')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required(),

                        Forms\Components\Textarea::make('alamat')
                            ->label('Alamat')
                            ->rows(3)
                            ->columnSpanFull()
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }


    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('no_rek')
                    ->label('Nomor Rekening')
                    ->formatStateUsing(function ($state, $record) {
                        $bulanRomawi = [
                            1 => 'I', 2 => 'II', 3 => 'III',
                            4 => 'IV', 5 => 'V', 6 => 'VI',
                            7 => 'VII', 8 => 'VIII', 9 => 'IX',
                            10 => 'X', 11 => 'XI', 12 => 'XII',
                        ];

                        $tanggal = $record->tanggal_terdaftar;

                        return str_pad($state, 5, '0', STR_PAD_LEFT)
                            . '/TW/KGS/'
                            . $bulanRomawi[$tanggal->month]
                            . '/'
                            . $tanggal->format('Y');
                    })
                    ->searchable()
                    ->sortable()
                    ->copyable(),



                Tables\Columns\TextColumn::make('member.nia')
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

                Tables\Columns\TextColumn::make('nama_lengkap')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('tanggal_terdaftar')
                    ->label('Tanggal Pembukaan')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('saldo')
                    ->label('Saldo')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                Tables\Columns\TextColumn::make('periodeAktif.status')
                    ->label('Status Periode')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'berjalan' => 'success',
                        'jatuh_tempo' => 'warning',
                        'selesai' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'berjalan' => 'Berjalan',
                        'jatuh_tempo' => 'Jatuh Tempo',
                        'selesai' => 'Selesai',
                        default => '-',
                    }),

                Tables\Columns\TextColumn::make('periodeAktif.tanggal_jatuh_tempo')
                    ->label('Jatuh Tempo')
                    ->date('d/m/Y'),
            ])
            ->defaultSort('created_at', 'desc')
            
            ->actions([
                Action::make('setoran')
                    ->label('Setoran')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->form([
                        DatePicker::make('tanggal_trx')
                            ->label('Tanggal Setoran')
                            ->default(now())
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required(),

                        TextInput::make('nominal')
                            ->label('Nominal Setoran')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(1)
                            ->required(),

                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(2),
                    ])
                    ->action(function (SimpananBeasiswa $record, array $data) {
                        DB::transaction(function () use ($record, $data) {

                            // Kunci rekening agar tidak terjadi transaksi bersamaan
                            $rekening = SimpananBeasiswa::query()
                                ->lockForUpdate()
                                ->findOrFail($record->id);

                            // Ambil periode yang masih aktif
                            $periode = $rekening->periodes()
                                ->whereIn('status', ['berjalan', 'jatuh_tempo'])
                                ->lockForUpdate()
                                ->orderByDesc('nomor_periode')
                                ->first();

                            if (! $periode) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'nominal' => 'Rekening tidak memiliki periode aktif.',
                                ]);
                            }

                            $tanggal = \Illuminate\Support\Carbon::parse(
                                $data['tanggal_trx']
                            );

                            if ($tanggal->lt($periode->tanggal_mulai)) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'tanggal_trx' => 'Tanggal setoran tidak boleh sebelum tanggal mulai periode.',
                                ]);
                            }

                            $nominal = (float) $data['nominal'];

                            $saldoSebelum = (float) $rekening->saldo;
                            $saldoSesudah = $saldoSebelum + $nominal;

                            // Update saldo rekening
                            $rekening->update([
                                'saldo' => $saldoSesudah,
                            ]);

                            // Update ringkasan periode
                            $periode->update([
                                'total_setoran' => (float) $periode->total_setoran + $nominal,
                                'saldo_akhir' => $saldoSesudah,
                            ]);

                            // Simpan transaksi
                            TrxSimpananBeasiswa::create([
                                'simpanan_beasiswa_id' => $rekening->id,
                                'periode_id' => $periode->id,
                                'tanggal_trx' => $tanggal,
                                'jenis' => 'setoran',
                                'nominal' => $nominal,
                                'saldo_sebelum' => $saldoSebelum,
                                'saldo_sesudah' => $saldoSesudah,
                                'bunga_kotor' => 0,
                                'biaya_admin' => 0,
                                'denda' => 0,
                                'dana_diterima' => 0,
                                'keterangan' => $data['keterangan'] ?? null,
                                'created_by' => Auth::id(),
                            ]);
                        });

                        Notification::make()
                            ->title('Setoran berhasil disimpan')
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Setoran Simpanan Beasiswa')
                    ->modalSubmitActionLabel('Simpan Setoran'),
                
                Action::make('pencairan')
                    ->label('Pencairan')
                    ->icon('heroicon-o-banknotes')
                    ->color('danger')
                    ->form([
                        DatePicker::make('tanggal_trx')
                            ->label('Tanggal Pencairan')
                            ->default(now())
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required(),

                        TextInput::make('nominal')
                            ->label('Nominal Pokok yang Ditarik')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(1)
                            ->required(),

                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(2),
                    ])
                    ->action(function (SimpananBeasiswa $record, array $data) {

                        DB::transaction(function () use ($record, $data) {

                            $rekening = SimpananBeasiswa::query()
                                ->lockForUpdate()
                                ->findOrFail($record->id);

                            $periode = $rekening->periodes()
                                ->whereIn('status', ['berjalan', 'jatuh_tempo'])
                                ->lockForUpdate()
                                ->orderByDesc('nomor_periode')
                                ->first();

                            if (! $periode) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'nominal' => 'Rekening tidak memiliki periode aktif.',
                                ]);
                            }

                            $tanggal = \Illuminate\Support\Carbon::parse(
                                $data['tanggal_trx']
                            )->startOfDay();

                            $tanggalMulai = \Illuminate\Support\Carbon::parse(
                                $periode->tanggal_mulai
                            )->startOfDay();

                            $tanggalJatuhTempo = \Illuminate\Support\Carbon::parse(
                                $periode->tanggal_jatuh_tempo
                            )->startOfDay();

                            if ($tanggal->lt($tanggalMulai)) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'tanggal_trx' => 'Tanggal pencairan tidak boleh sebelum tanggal mulai periode.',
                                ]);
                            }

                            $nominal = round((float) $data['nominal'], 2);
                            $saldoSebelum = round((float) $rekening->saldo, 2);

                            if ($nominal <= 0 || $nominal > $saldoSebelum) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'nominal' => 'Nominal pencairan harus lebih dari nol dan tidak boleh melebihi saldo rekening.',
                                ]);
                            }

                            // Denda menggunakan pengaturan periode lama
                            $denda = 0;

                            if ($tanggal->lt($tanggalJatuhTempo)) {
                                $denda = round(
                                    (float) $periode->total_bunga_kotor
                                    * ((float) $periode->denda_persen / 100),
                                    2
                                );
                            }

                            if ($denda > $nominal) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'nominal' => 'Nominal pencairan tidak cukup untuk menutup denda.',
                                ]);
                            }

                            // Dana yang diterima anggota setelah potongan denda
                            $danaDiterima = round($nominal - $denda, 2);

                            // Saldo rekening berkurang sebesar pokok yang ditarik
                            $saldoSesudah = round($saldoSebelum - $nominal, 2);

                            // Ambil pengaturan berdasarkan tanggal efektif pencairan
                            $pengaturan = app(
                                \App\Services\PengaturanSimpananBeasiswaService::class
                            )->getBerlakuPada($tanggal);

                            // Catat transaksi pencairan pada periode lama
                            TrxSimpananBeasiswa::create([
                                'simpanan_beasiswa_id' => $rekening->id,
                                'periode_id' => $periode->id,
                                'tanggal_trx' => $tanggal,
                                'jenis' => 'penarikan',
                                'nominal' => $nominal,
                                'saldo_sebelum' => $saldoSebelum,
                                'saldo_sesudah' => $saldoSesudah,
                                'bunga_kotor' => 0,
                                'biaya_admin' => 0,
                                'denda' => $denda,
                                'dana_diterima' => $danaDiterima,
                                'keterangan' => $data['keterangan'] ?? null,
                                'created_by' => Auth::id(),
                            ]);

                            // Tutup periode lama
                            $periode->update([
                                'tanggal_selesai' => $tanggal,
                                'tanggal_pencairan' => $tanggal,
                                'status' => 'selesai',
                                'total_pokok_ditarik' =>
                                    (float) $periode->total_pokok_ditarik + $nominal,
                                'total_denda' =>
                                    (float) $periode->total_denda + $denda,
                                'saldo_akhir' => $saldoSesudah,
                            ]);

                            // Perbarui saldo rekening
                            $rekening->update([
                                'saldo' => $saldoSesudah,
                            ]);

                            // Buat periode baru
                            $nomorPeriodeBaru = (int) $periode->nomor_periode + 1;

                            $tanggalJatuhTempoBaru = $tanggal
                                ->copy()
                                ->addMonthsNoOverflow(
                                    (int) $pengaturan->jangka_waktu_bulan
                                );

                            PeriodeSimpananBeasiswa::create([
                                'simpanan_beasiswa_id' => $rekening->id,
                                'nomor_periode' => $nomorPeriodeBaru,
                                'tanggal_mulai' => $tanggal,
                                'tanggal_jatuh_tempo' => $tanggalJatuhTempoBaru,
                                'status' => 'berjalan',

                                // Snapshot pengaturan baru
                                'bunga_persen' => $pengaturan->bunga_persen,
                                'admin_persen' => $pengaturan->admin_persen,
                                'denda_persen' => $pengaturan->denda_persen,
                                'minimum_saldo_bunga' => $pengaturan->minimum_saldo_bunga,
                                'jangka_waktu_bulan' => $pengaturan->jangka_waktu_bulan,

                                // Saldo sisa menjadi saldo awal periode baru
                                'saldo_awal' => $saldoSesudah,
                                'total_setoran' => 0,
                                'total_pokok_ditarik' => 0,
                                'total_bunga_kotor' => 0,
                                'total_biaya_admin' => 0,
                                'total_bunga_bersih' => 0,
                                'total_denda' => 0,
                                'saldo_akhir' => $saldoSesudah,
                            ]);
                        });

                        Notification::make()
                            ->title('Pencairan berhasil')
                            ->body('Periode lama ditutup dan periode baru telah dibuat.')
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Pencairan Simpanan Beasiswa')
                    ->modalSubmitActionLabel('Proses Pencairan'),


                Tables\Actions\EditAction::make()
                    ->label('Detail')
                    ->icon('heroicon-o-eye'),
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
            RelationManagers\TransaksisRelationManager::class,
            RelationManagers\PeriodesRelationManager::class,
        ];
    }


    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSimpananBeasiswas::route('/'),
            'create' => Pages\CreateSimpananBeasiswa::route('/create'),
            'view' => Pages\ViewSimpananBeasiswa::route('/{record}'),
            'edit' => Pages\EditSimpananBeasiswa::route('/{record}/edit'),
        ];
    }


    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['member', 'periodeAktif']);
    }
}
