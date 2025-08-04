<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $modelLabel = 'User';

    protected static ?string $pluralModelLabel = 'Users';

    protected static ?string $navigationGroup = 'Manajemen User';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Dasar')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Forms\Components\TextInput::make('nidn')
                            ->label('NIDN')
                            ->unique(ignoreRecord: true)
                            ->maxLength(20)
                            ->placeholder('Nomor Induk Dosen Nasional'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Informasi Akademik')
                    ->schema([
                        Forms\Components\Select::make('jabatan_fungsional')
                            ->label('Jabatan Fungsional')
                            ->options([
                                'asisten_ahli' => 'Asisten Ahli',
                                'lektor' => 'Lektor',
                                'lektor_kepala' => 'Lektor Kepala',
                                'guru_besar' => 'Guru Besar',
                            ])
                            ->placeholder('Pilih Jabatan Fungsional'),

                        Forms\Components\Select::make('bidang_keilmuan')
                            ->label('Bidang Keilmuan')
                            ->options([
                                'pendidikan_islam' => 'Pendidikan Islam',
                                'studi_islam' => 'Studi Islam',
                                'mpi' => 'Manajemen Pendidikan Islam',
                                'hukum_ekonomi_syariah' => 'Hukum Ekonomi Syariah',
                                'alquran_tafsir' => 'Al-Quran dan Tafsir',
                            ])
                            ->placeholder('Pilih Bidang Keilmuan'),

                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'aktif' => 'Aktif',
                                'non_aktif' => 'Non Aktif',
                            ])
                            ->default('aktif')
                            ->required(),

                        Forms\Components\Toggle::make('is_dosen_tetap')
                            ->label('Dosen Tetap')
                            ->default(false),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Tracking Penelitian')
                    ->schema([
                        Forms\Components\Toggle::make('annual_research_completed')
                            ->label('Penelitian Tahunan Selesai')
                            ->default(false),

                        Forms\Components\TextInput::make('last_research_year')
                            ->label('Tahun Penelitian Terakhir')
                            ->numeric()
                            ->minValue(2020)
                            ->maxValue(date('Y') + 1),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Password')
                    ->schema([
                        Forms\Components\TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? bcrypt($state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create'),
                    ])
                    ->hiddenOn('view'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('nidn')
                    ->label('NIDN')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('jabatan_fungsional')
                    ->label('Jabatan Fungsional')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'asisten_ahli' => 'Asisten Ahli',
                        'lektor' => 'Lektor',
                        'lektor_kepala' => 'Lektor Kepala',
                        'guru_besar' => 'Guru Besar',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'guru_besar' => 'success',
                        'lektor_kepala' => 'info',
                        'lektor' => 'warning',
                        'asisten_ahli' => 'gray',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('bidang_keilmuan')
                    ->label('Bidang Keilmuan')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pendidikan_islam' => 'Pendidikan Islam',
                        'studi_islam' => 'Studi Islam',
                        'mpi' => 'MPI',
                        'hukuh_ekonomi_syariah' => 'Hukum Ekonomi Syariah',
                        'alquran_tafsir' => 'Al-Quran & Tafsir',
                        default => $state ?? '-',
                    })
                    ->wrap(),

                Tables\Columns\IconColumn::make('is_dosen_tetap')
                    ->label('Dosen Tetap')
                    ->boolean(),

                Tables\Columns\IconColumn::make('annual_research_completed')
                    ->label('Penelitian Tahunan')
                    ->boolean(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aktif' => 'success',
                        'non_aktif' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('jabatan_fungsional')
                    ->label('Jabatan Fungsional')
                    ->options([
                        'asisten_ahli' => 'Asisten Ahli',
                        'lektor' => 'Lektor',
                        'lektor_kepala' => 'Lektor Kepala',
                        'guru_besar' => 'Guru Besar',
                    ]),

                Tables\Filters\SelectFilter::make('bidang_keilmuan')
                    ->label('Bidang Keilmuan')
                    ->options([
                        'pendidikan_islam' => 'Pendidikan Islam',
                        'studi_islam' => 'Studi Islam',
                        'mpi' => 'Manajemen Pendidikan Islam',
                        'hukum_ekonomi_syariah' => 'Hukum Ekonomi Syariah',
                        'alquran_tafsir' => 'Al-Quran dan Tafsir',
                    ]),

                Tables\Filters\TernaryFilter::make('is_dosen_tetap')
                    ->label('Dosen Tetap'),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'aktif' => 'Aktif',
                        'non_aktif' => 'Non Aktif',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
