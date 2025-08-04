<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CommunityServiceResource\Pages;
use App\Filament\Resources\CommunityServiceResource\RelationManagers;
use App\Models\CommunityService;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Notifications\Notification;

class CommunityServiceResource extends Resource
{
    protected static ?string $model = CommunityService::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $modelLabel = 'Pengabdian Masyarakat';

    protected static ?string $pluralModelLabel = 'Pengabdian Masyarakat';

    protected static ?string $navigationGroup = 'Pengabdian';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Dasar')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Judul Kegiatan')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull(),

                        Forms\Components\Select::make('ketua_id')
                            ->label('Ketua Pelaksana')
                            ->options(User::where('is_dosen_tetap', true)
                                ->where('status', 'aktif')
                                ->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->placeholder('Pilih Ketua Pelaksana')
                            ->helperText('Hanya dosen tetap yang dapat menjadi ketua pelaksana'),

                        Forms\Components\TextInput::make('location')
                            ->label('Lokasi Kegiatan')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('target_audience')
                            ->label('Sasaran/Target')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Masyarakat umum, pelajar, petani, dll'),

                        Forms\Components\TextInput::make('participant_count')
                            ->label('Jumlah Peserta')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->placeholder('Estimasi jumlah peserta'),

                        Forms\Components\TextInput::make('submission_year')
                            ->label('Tahun Pelaksanaan')
                            ->numeric()
                            ->default(date('Y'))
                            ->required()
                            ->minValue(2020)
                            ->maxValue(date('Y') + 1),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Detail Kegiatan')
                    ->schema([
                        Forms\Components\Textarea::make('implementation_method')
                            ->label('Metode Pelaksanaan')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull()
                            ->placeholder('Jelaskan metode dan pendekatan yang akan digunakan'),

                        Forms\Components\Textarea::make('expected_impact')
                            ->label('Dampak yang Diharapkan')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull()
                            ->placeholder('Jelaskan dampak positif yang diharapkan dari kegiatan ini'),
                    ]),

                Forms\Components\Section::make('Timeline & Anggaran')
                    ->schema([
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->required(),

                        Forms\Components\DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->required()
                            ->after('start_date'),

                        Forms\Components\TextInput::make('budget')
                            ->label('Anggaran (Rp)')
                            ->numeric()
                            ->required()
                            ->prefix('Rp')
                            ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, ',', '.') : '')
                            ->dehydrateStateUsing(fn ($state) => (float) str_replace(['.', ','], ['', '.'], $state ?? '0')),

                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'planned' => 'Direncanakan',
                                'ongoing' => 'Berlangsung',
                                'completed' => 'Selesai',
                                'cancelled' => 'Dibatalkan',
                            ])
                            ->default('planned')
                            ->required(),
                    ])
                    ->columns(2),

                // Alert untuk kuota
                Forms\Components\Placeholder::make('quota_alert')
                    ->label('')
                    ->content(function () {
                        $remainingQuota = CommunityService::getRemainingQuota();
                        if ($remainingQuota <= 0) {
                            return '⚠️ PERHATIAN: Kuota pengabdian masyarakat untuk tahun ini sudah habis (25 kegiatan)!';
                        }
                        return "✅ Sisa kuota pengabdian masyarakat: {$remainingQuota}/25";
                    })
                    ->columnSpanFull()
                    ->extraAttributes([
                        'class' => CommunityService::getRemainingQuota() <= 0 ? 'text-red-600 font-semibold' : 'text-green-600 font-semibold'
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul Kegiatan')
                    ->searchable()
                    ->sortable()
                    ->limit(60)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return mb_strlen($state) > 60 ? $state : null;
                    }),

                Tables\Columns\TextColumn::make('ketua.name')
                    ->label('Ketua Pelaksana')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('location')
                    ->label('Lokasi')
                    ->searchable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('target_audience')
                    ->label('Sasaran')
                    ->limit(30),

                Tables\Columns\TextColumn::make('participant_count')
                    ->label('Peserta')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('budget')
                    ->label('Anggaran')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'planned' => 'gray',
                        'ongoing' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'planned' => 'Direncanakan',
                        'ongoing' => 'Berlangsung',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('start_date')
                    ->label('Tanggal Mulai')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('end_date')
                    ->label('Tanggal Selesai')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('submission_year')
                    ->label('Tahun')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'planned' => 'Direncanakan',
                        'ongoing' => 'Berlangsung',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ]),

                Tables\Filters\SelectFilter::make('submission_year')
                    ->label('Tahun')
                    ->options(function () {
                        $currentYear = date('Y');
                        $years = [];
                        for ($i = $currentYear; $i >= 2020; $i--) {
                            $years[$i] = $i;
                        }
                        return $years;
                    }),

                Tables\Filters\Filter::make('current_year')
                    ->label('Tahun Ini')
                    ->query(fn (Builder $query): Builder => $query->byYear(date('Y')))
                    ->indicator('Tahun ' . date('Y')),

                Tables\Filters\Filter::make('completed_this_year')
                    ->label('Selesai Tahun Ini')
                    ->query(fn (Builder $query): Builder =>
                        $query->where('status', 'completed')->byYear(date('Y'))
                    )
                    ->indicator('Selesai Tahun Ini'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Buat Kegiatan Baru')
                    ->icon('heroicon-o-plus')
                    ->before(function () {
                        // Cek kuota tersisa
                        $remainingQuota = CommunityService::getRemainingQuota();
                        if ($remainingQuota <= 0) {
                            Notification::make()
                                ->title('Kuota Habis')
                                ->body('Kuota pengabdian masyarakat untuk tahun ini sudah habis (25 kegiatan).')
                                ->danger()
                                ->send();

                            return false; // Cancel action
                        }

                        return true;
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('start_activity')
                    ->label('Mulai Kegiatan')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (CommunityService $record): bool => $record->status === 'planned')
                    ->requiresConfirmation()
                    ->action(function (CommunityService $record) {
                        $record->update(['status' => 'ongoing']);

                        Notification::make()
                            ->title('Kegiatan Dimulai')
                            ->body('Status kegiatan berhasil diubah ke "Berlangsung".')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('complete_activity')
                    ->label('Selesaikan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (CommunityService $record): bool => $record->status === 'ongoing')
                    ->requiresConfirmation()
                    ->action(function (CommunityService $record) {
                        $record->update(['status' => 'completed']);

                        Notification::make()
                            ->title('Kegiatan Selesai')
                            ->body('Status kegiatan berhasil diubah ke "Selesai".')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn (CommunityService $record): bool =>
                        in_array($record->status, ['planned', 'cancelled'])
                    ),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s');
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
            'index' => Pages\ListCommunityServices::route('/'),
            'create' => Pages\CreateCommunityService::route('/create'),
            'edit' => Pages\EditCommunityService::route('/{record}/edit'),
        ];
    }
}
